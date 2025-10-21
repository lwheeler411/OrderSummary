<?php
// /models/JobModel.php

require_once __DIR__ . '/../config/database.php';

class JobModel {
    private $conn;
    
    public function __construct() {
        $this->conn = Database::getConnection('secondary');
    }
    
    public function getPartsAwaitingPurchaseCount($salesOrderId) {
        $tsql = "SELECT count(*) as cnt FROM PartsNeedingPO WHERE ompSalesOrderID = ?";
        $stmt = sqlsrv_query($this->conn, $tsql, [$salesOrderId]);
        
        if ($stmt === false) {
            return 0;
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        return $row ? $row['cnt'] : 0;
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
        $tsql = "SELECT * FROM JobOperations 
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
        $tsql = "WITH MakeShortages AS (
                    SELECT jma.jmaPartID, j.jmpScheduledDueDate, j.jmpJobID
                    FROM JobAssemblies jma
                    LEFT JOIN PartRevisions imr ON imr.imrPartID = jma.jmaPartID
                    INNER JOIN Jobs j ON j.jmpPartID = jma.jmaPartID 
                        AND j.jmpProductionComplete = 0
                    WHERE jma.jmaJobID = ?
                        AND jma.jmaPullAllFromStock = 1
                        AND jma.jmaQuantityToPull > ISNULL(imr.imrQuantityOnHand, 0)
                )
                SELECT TOP 1 jmaPartID, jmpScheduledDueDate, jmpJobID
                FROM MakeShortages
                ORDER BY jmpScheduledDueDate DESC";
        
        $stmt = sqlsrv_query($this->conn, $tsql, [$jobId]);
        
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
        $tsql = "SELECT DISTINCT jma.jmaPartID,
                        jma.jmaQuantityToPull as quantityNeeded,
                        ISNULL(imr.imrQuantityOnHand, 0) as onHand,
                        (jma.jmaQuantityToPull - ISNULL(imr.imrQuantityOnHand, 0)) as shortage
                 FROM JobAssemblies jma
                 LEFT JOIN PartRevisions imr ON imr.imrPartID = jma.jmaPartID
                 WHERE jma.jmaJobID = ?
                     AND jma.jmaPullAllFromStock = 1
                     AND jma.jmaQuantityToPull > ISNULL(imr.imrQuantityOnHand, 0)
                     AND NOT EXISTS (
                         SELECT 1 FROM Jobs j 
                         WHERE j.jmpPartID = jma.jmaPartID 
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
                SELECT j.jmpJobID, j.jmpPartID, j.jmpProductionComplete, j.jmpScheduledDueDate, 
                       j.jmpCompletedDate, p.impPartShortDescription
                FROM jobs AS j
                JOIN top_job tj ON j.jmpProjectID = tj.jmpProjectID
                JOIN parts AS p ON p.impPartID = j.jmpPartID
                WHERE j.jmpProductionComplete = 0
                  AND p.uimpMajorAssy = 1         
                  AND j.jmpPartID IN (SELECT jmaPartID FROM pulled_parts)
                  AND j.jmpJobID != ?";
        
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
}