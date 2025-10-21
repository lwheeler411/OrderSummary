<?php
// /models/JobModel.php

require_once __DIR__ . '/../config/database.php';

class JobModel {
    private $conn;
    
    public function __construct() {
        $this->conn = Database::getConnection('secondary');
    }
    
    public function getPartsAwaitingPurchaseCount($salesOrderId) {
        // Use the same cumulative allocation logic as getPartsAwaitingPurchaseDetails
        $parts = $this->getPartsAwaitingPurchaseDetails($salesOrderId);
        return count($parts);
    }
    
    /**
     * Get detailed list of parts awaiting purchase with cumulative allocation logic
     * Only shows parts for this sales order if demand exceeds inventory when considering chronological order
     * @param string $salesOrderId - Sales Order ID
     * @return array - Array of parts needing PO with details
     */
    public function getPartsAwaitingPurchaseDetails($salesOrderId) {
        // First, get all parts that have any shortage in the system (not filtered by SO)
        $tsql = "SELECT DISTINCT jmmPartID FROM PartsNeedingPO";
        $stmt = sqlsrv_query($this->conn, $tsql);
        
        if ($stmt === false) {
            return [];
        }
        
        $partsWithShortage = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $partsWithShortage[] = $row['jmmPartID'];
        }
        
        if (empty($partsWithShortage)) {
            return [];
        }
        
        // For each part with a shortage, determine which sales orders should show it
        $partsForThisSO = [];
        
        foreach ($partsWithShortage as $partId) {
            $shouldShowForThisSO = $this->shouldShowPartForSalesOrder($partId, $salesOrderId);
            
            if ($shouldShowForThisSO) {
                // Get the full details for this part/SO combination
                $detailSql = "SELECT * FROM PartsNeedingPO WHERE ompSalesOrderID = ? AND jmmPartID = ?";
                $detailStmt = sqlsrv_query($this->conn, $detailSql, [$salesOrderId, $partId]);
                
                if ($detailStmt !== false) {
                    while ($row = sqlsrv_fetch_array($detailStmt, SQLSRV_FETCH_ASSOC)) {
                        $partsForThisSO[] = $row;
                    }
                }
            }
        }
        
        return $partsForThisSO;
    }
    
    /**
     * Determine if a part should be shown in "Parts Awaiting Purchase" for a given sales order
     * Uses cumulative allocation logic by required date
     * @param string $partId - Part ID
     * @param string $salesOrderId - Sales Order ID to check
     * @return bool - True if part should be shown for this sales order
     */
    private function shouldShowPartForSalesOrder($partId, $salesOrderId) {
        // First get the project ID for this sales order
        $projectSql = "SELECT ompProjectID FROM SalesOrders WHERE ompSalesOrderID = ?";
        $projectStmt = sqlsrv_query($this->conn, $projectSql, [$salesOrderId]);
        
        if ($projectStmt === false) {
            return true; // Err on side of showing
        }
        
        $projectRow = sqlsrv_fetch_array($projectStmt, SQLSRV_FETCH_ASSOC);
        if (!$projectRow || empty($projectRow['ompProjectID'])) {
            return true; // No project, show the part
        }
        
        $projectId = $projectRow['ompProjectID'];
        
        // Get all allocations for this part WITHIN THIS PROJECT ONLY
        // Don't join to SalesOrders to avoid duplicates if multiple SOs share the same project
        $tsql = "SELECT 
                    jmm.jmmJobID,
                    jmm.jmmPartID,
                    jmm.jmmRequiredDate,
                    jmm.jmmEstimatedQuantity as JobAllocation,
                    jmp.jmpProjectID,
                    imr.imrQuantityOnHand,
                    imr.imrQuantityOnOrderPurchases,
                    imr.imrQuantityToInspect
                FROM JobMaterials jmm
                INNER JOIN Jobs jmp ON jmm.jmmJobID = jmp.jmpJobID
                LEFT JOIN PartRevisions imr ON jmm.jmmPartID = imr.imrPartID
                WHERE jmm.jmmPartID = ?
                    AND jmp.jmpProjectID = ?
                    AND jmm.jmmReceivedComplete = 0
                    AND jmm.jmmPartID NOT LIKE 'MISC%'
                    AND jmm.jmmEstimatedQuantity > 0
                ORDER BY jmm.jmmRequiredDate ASC, jmm.jmmJobID ASC";
        
        $stmt = sqlsrv_query($this->conn, $tsql, [$partId, $projectId]);
        
        if ($stmt === false) {
            // If we can't determine, err on the side of showing it
            return true;
        }
        
        // Get initial inventory (from first row)
        $allocations = [];
        $onHandQty = 0;
        $onOrderQty = 0;
        $toInspectQty = 0;
        
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $allocations[] = $row;
            // Capture inventory values (should be same for all rows)
            if ($onHandQty == 0) {
                $onHandQty = floatval($row['imrQuantityOnHand'] ?? 0);
                $onOrderQty = floatval($row['imrQuantityOnOrderPurchases'] ?? 0);
                $toInspectQty = floatval($row['imrQuantityToInspect'] ?? 0);
            }
        }
        
        if (empty($allocations)) {
            return false;
        }
        
        // Calculate available inventory (on hand + on order + to inspect)
        $availableInventory = $onHandQty + $onOrderQty + $toInspectQty;
        $runningBalance = $availableInventory;
        
        // Since we're only looking at jobs within this project (which belongs to this sales order),
        // we simply need to check if inventory covers ALL allocations in the project
        $hasShortage = false;
        
        foreach ($allocations as $allocation) {
            $allocationQty = floatval($allocation['JobAllocation']);
            $runningBalance -= $allocationQty;
            
            if ($runningBalance < 0) {
                $hasShortage = true;
                break;
            }
        }
        
        // Show part if there's any shortage within the project
        return $hasShortage;
    }
    
    public function getJobsInProcessCount($projectId, $processId) {
        // Handle array of process IDs (for IN clause) or single process ID
        if (is_array($processId)) {
            $placeholders = implode(',', array_fill(0, count($processId), '?'));
            $tsql = "SELECT count(*) as cnt
                     FROM Jobs AS jmp
                     CROSS APPLY (
                         SELECT TOP (1) jmo.jmoJobOperationID, jmo.jmoProcessID
                         FROM JobOperations AS jmo
                         WHERE jmo.jmoJobID = jmp.jmpJobID
                           AND jmo.jmoJobAssemblyID = 0
                           AND jmo.jmoProductionComplete = 0
                         ORDER BY jmo.jmoJobOperationID ASC          
                     ) AS fi
                     WHERE jmp.jmpProjectID = ?
                       AND jmp.jmpCompletedDate IS NULL
                       AND fi.jmoProcessID IN ($placeholders)";
            
            $params = array_merge([$projectId], $processId);
        } else {
            // Single process ID - use LIKE for wildcard support (e.g., 'OS%')
            $tsql = "SELECT count(*) as cnt
                     FROM Jobs AS jmp
                     CROSS APPLY (
                         SELECT TOP (1) jmo.jmoJobOperationID, jmo.jmoProcessID
                         FROM JobOperations AS jmo
                         WHERE jmo.jmoJobID = jmp.jmpJobID
                           AND jmo.jmoJobAssemblyID = 0
                           AND jmo.jmoProductionComplete = 0
                         ORDER BY jmo.jmoJobOperationID ASC          
                     ) AS fi
                     WHERE jmp.jmpProjectID = ?
                       AND jmp.jmpCompletedDate IS NULL
                       AND fi.jmoProcessID LIKE ?";
            
            $params = [$projectId, $processId];
        }
        
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            return 0;
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        return $row ? $row['cnt'] : 0;
    }
    
    public function getJobsByLineId($salesOrderId, $salesOrderLineId) {
        $tsql = "SELECT *, ROW_NUMBER() OVER (PARTITION BY omjJobID order by omjJobID) as RowNum, 
                        COUNT(*) OVER (PARTITION BY omjJobID) as TotalCount
                 FROM salesorderJoblinks 
                 LEFT OUTER JOIN jobs ON omjJobID = jmpJobID 
                 WHERE omjSalesOrderID = ? 
                 ORDER BY omjJobID, omjSalesOrderLineID ASC";
        
        $params = [$salesOrderId];
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            return [];
        }
        
        $jobs = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            if ($row['omjSalesOrderLineID'] == $salesOrderLineId) {
                $jobs[] = $row;
            }
        }
        
        return $jobs;
    }
    
    public function getJobOperations($jobId) {
        $tsql = "SELECT *, ujmoOpForecastDate as jmoOpForecastDate FROM JobOperations 
                 WHERE jmoJobID = ? 
                 AND jmoJobAssemblyID = 0 
                 AND jmoProductionComplete = 0 
                 ORDER BY jmoJobOperationID";
        
        $params = [$jobId];
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            return [];
        }
        
        $operations = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $operations[] = $row;
        }
        
        return $operations;
    }
    
    public function checkJobsComplete($salesOrderId, $salesOrderLineId) {
        $tsql = "SELECT jmpProductionComplete 
                 FROM salesorderJoblinks 
                 LEFT JOIN jobs ON omjJobID = jmpJobID 
                 WHERE omjSalesOrderID = ? AND omjSalesOrderLineID = ?";
        
        $params = [$salesOrderId, $salesOrderLineId];
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            return false;
        }
        
        $hasJobs = false;
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $hasJobs = true;
            if ($row['jmpProductionComplete'] != 1) {
                return false;
            }
        }
        
        return $hasJobs;
    }
    
    public function getStockInfo($partId, $salesOrderId, $salesOrderLineId) {
        $tsql = "SELECT imrQuantityOnHand, imrQuantityAllocated, omdQuantityAllocated 
                 FROM PartRevisions 
                 JOIN SalesOrderDeliveries ON omdPartID = imrPartID AND omdPartRevisionID = imrPartRevisionID
                 WHERE imrPartID = ? AND omdSalesOrderID = ? AND omdSalesOrderLineID = ?
                 ORDER BY imrPartRevisionID DESC";
        
        $params = [$partId, $salesOrderId, $salesOrderLineId];
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false || !($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))) {
            return [
                'imrQuantityOnHand' => 0,
                'omdQuantityAllocated' => 0,
                'imrQuantityAllocated' => 0
            ];
        }
        
        return $row;
    }
    
    public function getMaterialShortages($jobId) {
        $tsql = "SELECT jmm.jmmPartID, jmm.jmmEstimatedQuantity, jmm.jmmReceivedComplete,
                        ISNULL(imr.imrQuantityOnHand, 0) as imrQuantityOnHand,
                        pml.pmlPurchaseOrderID, pml.pmlDueDate
                 FROM JobMaterials jmm
                 LEFT JOIN PartRevisions imr ON imr.imrPartID = jmm.jmmPartID 
                 LEFT JOIN PurchaseOrderLines pml ON pml.pmlPartID = jmm.jmmPartID 
                     AND pml.pmlReceivedComplete = 0
                 WHERE jmm.jmmJobID = ? 
                     AND jmm.jmmReceivedComplete = 0 
                     AND jmm.jmmPartID NOT LIKE 'MISC%'
                     AND jmm.jmmEstimatedQuantity > ISNULL(imr.imrQuantityOnHand, 0)";
        
        $stmt = sqlsrv_query($this->conn, $tsql, [$jobId]);
        
        if ($stmt === false) {
            return [];
        }
        
        $shortages = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $shortages[] = $row;
        }
        
        return $shortages;
    }
    
    public function getLatestPurchaseShortage($jobId) {
        $tsql = "SELECT TOP 1 jmm.jmmPartID, pml.pmlPurchaseOrderID, pml.pmlDueDate
                 FROM JobMaterials jmm
                 LEFT JOIN PartRevisions imr ON imr.imrPartID = jmm.jmmPartID
                 INNER JOIN PurchaseOrderLines pml ON pml.pmlPartID = jmm.jmmPartID 
                     AND pml.pmlReceivedComplete = 0
                 WHERE jmm.jmmJobID = ?
                     AND jmm.jmmReceivedComplete = 0
                     AND jmm.jmmEstimatedQuantity > ISNULL(imr.imrQuantityOnHand, 0)
                 ORDER BY pml.pmlDueDate DESC";
        
        $stmt = sqlsrv_query($this->conn, $tsql, [$jobId]);
        
        if ($stmt === false) {
            return null;
        }
        
        return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    }
    
    public function getLatestMakeShortage($jobId) {
        $tsql = "WITH top_job AS (
                    SELECT jmpProjectID
                    FROM jobs
                    WHERE jmpJobID = ?
                ),
                assemblies_needing_supply AS (
                    SELECT
                        ja.jmaPartID,
                        ja.jmaPartRevisionID,
                        SUM(ja.jmaQuantityToPull) AS qty_to_pull,
                        COALESCE(SUM(inv.imrQuantityOnHand), 0) AS qty_on_hand
                    FROM jobassemblies AS ja
                    LEFT JOIN PartRevisions AS inv        
                        ON inv.imrPartID = ja.jmaPartID
                       AND inv.imrPartRevisionID = ja.jmaPartRevisionID
                    WHERE
                        ja.jmaJobID = ?
                        AND ja.jmaPullAllFromStock = 1
                        AND ja.jmaIssuedComplete = 0
                    GROUP BY
                        ja.jmaPartID,
                        ja.jmaPartRevisionID
                    HAVING
                        SUM(ja.jmaQuantityToPull) > COALESCE(SUM(inv.imrQuantityOnHand), 0)
                )
                SELECT TOP 1
                    j.jmpJobID,
                    j.jmpPartID,
                    j.jmpPartRevisionID,
                    j.jmpScheduledDueDate
                FROM jobs AS j
                JOIN top_job tj
                  ON tj.jmpProjectID = j.jmpProjectID          
                JOIN assemblies_needing_supply AS a
                  ON a.jmaPartID = j.jmpPartID
                 AND a.jmaPartRevisionID = j.jmpPartRevisionID
                WHERE j.jmpClosed = 0
                ORDER BY
                    j.jmpScheduledDueDate DESC";
        
        $stmt = sqlsrv_query($this->conn, $tsql, [$jobId, $jobId]);
        
        if ($stmt === false) {
            return null;
        }
        
        return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    }
    
    public function getPurchaseShortagesWithoutPO($jobId) {
        $tsql = "SELECT DISTINCT jmm.jmmPartID, 
                        jmm.jmmEstimatedQuantity,
                        ISNULL(imr.imrQuantityOnHand, 0) as onHand,
                        (jmm.jmmEstimatedQuantity - ISNULL(imr.imrQuantityOnHand, 0)) as shortage
                 FROM JobMaterials jmm
                 LEFT JOIN PartRevisions imr ON imr.imrPartID = jmm.jmmPartID
                 WHERE jmm.jmmJobID = ?
                     AND jmm.jmmPartID NOT LIKE 'MISC%'
                     AND jmm.jmmEstimatedQuantity > ISNULL(imr.imrQuantityOnHand, 0)
					 and jmm.jmmReceivedComplete =0
                     AND NOT EXISTS (
                         SELECT 1 FROM PurchaseOrderLines pml 
                         WHERE pml.pmlPartID = jmm.jmmPartID 
                         AND pml.pmlReceivedComplete = 0
                     )";
        
        $stmt = sqlsrv_query($this->conn, $tsql, [$jobId]);
        
        if ($stmt === false) {
            return [];
        }
        
        $shortages = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $shortages[] = $row;
        }
        
        return $shortages;
    }
    
    public function getMakeShortagesWithoutJob($jobId) {
        $tsql = "SELECT DISTINCT
                        jma.jmaPartID,
                        jma.jmaQuantityToPull as quantityNeeded,
                        ISNULL(imr.imrQuantityOnHand, 0) as onHand,
                        (jma.jmaQuantityToPull - ISNULL(imr.imrQuantityOnHand, 0)) as shortage
                 FROM JobAssemblies jma
                 LEFT JOIN PartRevisions imr
                   ON imr.imrPartID = jma.jmaPartID and imr.imrPartRevisionID = jma.jmaPartRevisionID
                 WHERE jma.jmaJobID = ?
                   AND jma.jmaPullAllFromStock = 1
                   AND jma.jmaQuantityToPull > ISNULL(imr.imrQuantityOnHand, 0)
                   AND jma.jmaIssuedComplete=0
                   AND NOT EXISTS (
                       SELECT 1
                       FROM Jobs j
                       WHERE j.jmpPartID = jma.jmaPartID and j.jmpPartRevisionID = jma.jmaPartRevisionID
                         AND j.jmpProductionComplete = 0
                   )";
        
        $stmt = sqlsrv_query($this->conn, $tsql, [$jobId]);
        
        if ($stmt === false) {
            return [];
        }
        
        $shortages = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $shortages[] = $row;
        }
        
        return $shortages;
    }
    
    public function getSubAssemblyJobs($jobId, $projectId) {
        $tsql = "WITH top_job AS (
                    SELECT jmpProjectID
                    FROM jobs
                    WHERE jmpJobID = ?
                ),
                pulled_parts AS (
                    SELECT jmaPartID
                    FROM jobassemblies
                    WHERE jmaJobID = ?
                      AND jmaPullAllFromStock = 1
                )
                SELECT j.jmpJobID,
                       j.jmpPartID,
                       j.jmpProductionComplete,
                       j.jmpScheduledDueDate,
                       j.jmpCompletedDate,
                       p.impShortDescription
                FROM jobs AS j
                JOIN top_job tj
                  ON j.jmpProjectID = tj.jmpProjectID
                JOIN parts AS p
                  ON p.impPartID = j.jmpPartID
                WHERE j.jmpProductionComplete = 0
                  AND p.uimpMajorAssy = 1        
                  AND j.jmpPartID IN (SELECT jmaPartID FROM pulled_parts)
                  AND j.jmpJobID != ?
                     AND tj.jmpProjectID = j.jmpProjectID";
        
        $params = [$jobId, $jobId, $jobId];
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            return [];
        }
        
        $subAssemblies = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $subAssemblies[] = $row;
        }
        
        return $subAssemblies;
    }
    
    public function getCurrentOperationForJob($jobId) {
        $tsql = "SELECT TOP 1 jmoProcessID, jmoWorkCenterID 
                 FROM JobOperations 
                 WHERE jmoJobID = ? 
                 AND jmoJobAssemblyID = 0 
                 AND jmoProductionComplete = 0 
                 ORDER BY jmoJobOperationID";
        
        $stmt = sqlsrv_query($this->conn, $tsql, [$jobId]);
        
        if ($stmt === false) {
            return null;
        }
        
        return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    }
    
    public function getPart($partId) {
        $tsql = "SELECT * FROM Parts WHERE impPartID = ?";
        $stmt = sqlsrv_query($this->conn, $tsql, [$partId]);
        
        if ($stmt === false) {
            return null;
        }
        
        return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    }
    
    /**
     * Update sales order line status in M1 database
     * @param string $salesOrderId - Sales Order ID
     * @param int $lineId - Sales Order Line ID
     * @param string $status - Line status text
     * @return bool - Success status
     */
    public function updateSalesOrderLineStatus($salesOrderId, $lineId, $status) {
        $tsql = "UPDATE SalesOrderLines 
                 SET uomlSalesOrderLineStatus = ? 
                 WHERE omlSalesOrderID = ? AND omlSalesOrderLineID = ?";
        
        $params = [$status, $salesOrderId, $lineId];
        $stmt = sqlsrv_prepare($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            error_log('updateSalesOrderLineStatus prepare failed: ' . print_r(sqlsrv_errors(), true));
            throw new Exception('Failed to prepare update statement: ' . print_r(sqlsrv_errors(), true));
        }
        
        if (!sqlsrv_execute($stmt)) {
            error_log('updateSalesOrderLineStatus execute failed: ' . print_r(sqlsrv_errors(), true));
            throw new Exception('Failed to execute update: ' . print_r(sqlsrv_errors(), true));
        }
        
        sqlsrv_free_stmt($stmt);
        return true;
    }
    
    /**
     * Update job operation status/description in M1 database
     * @param string $jobId - Job ID
     * @param int $operationId - Job Operation ID
     * @param string $status - Operation status/description text
     * @return bool - Success status
     */
    public function updateJobOperationStatus($jobId, $operationId, $status) {
        $tsql = "UPDATE JobOperations 
                 SET jmoProcessLongDescriptionText = ? 
                 WHERE jmoJobID = ? AND jmoJobOperationID = ?";
        
        $params = [$status, $jobId, $operationId];
        $stmt = sqlsrv_prepare($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            error_log('updateJobOperationStatus prepare failed: ' . print_r(sqlsrv_errors(), true));
            throw new Exception('Failed to prepare update statement: ' . print_r(sqlsrv_errors(), true));
        }
        
        if (!sqlsrv_execute($stmt)) {
            error_log('updateJobOperationStatus execute failed: ' . print_r(sqlsrv_errors(), true));
            throw new Exception('Failed to execute update: ' . print_r(sqlsrv_errors(), true));
        }
        
        sqlsrv_free_stmt($stmt);
        return true;
    }
    
    /**
     * Update operation forecast date in M1 database
     * @param string $jobId - Job ID
     * @param int $operationId - Job Operation ID
     * @param string $forecastDate - Date in YYYY-MM-DD format
     * @return bool - Success status
     */
    public function updateOperationForecastDate($jobId, $operationId, $forecastDate) {
        // Convert date string to proper format for SQL Server
        if (empty($forecastDate)) {
            // Set to NULL if empty
            $tsql = "UPDATE JobOperations 
                     SET ujmoOpForecastDate = NULL 
                     WHERE jmoJobID = ? AND jmoJobOperationID = ?";
            $params = [$jobId, $operationId];
        } else {
            $tsql = "UPDATE JobOperations 
                     SET ujmoOpForecastDate = ? 
                     WHERE jmoJobID = ? AND jmoJobOperationID = ?";
            $params = [$forecastDate, $jobId, $operationId];
        }
        
        $stmt = sqlsrv_prepare($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            error_log('updateOperationForecastDate prepare failed: ' . print_r(sqlsrv_errors(), true));
            throw new Exception('Failed to prepare update statement: ' . print_r(sqlsrv_errors(), true));
        }
        
        if (!sqlsrv_execute($stmt)) {
            error_log('updateOperationForecastDate execute failed: ' . print_r(sqlsrv_errors(), true));
            throw new Exception('Failed to execute update: ' . print_r(sqlsrv_errors(), true));
        }
        
        sqlsrv_free_stmt($stmt);
        return true;
    }
}