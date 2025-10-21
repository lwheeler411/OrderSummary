<?php
// /services/OrderService.php

require_once __DIR__ . '/../config/database.php';

class OrderService {
    private $conn;
    private $secondaryConn;
    
    public function __construct() {
        $this->conn = Database::getConnection('primary');
        $this->secondaryConn = Database::getConnection('secondary');
    }
    
    /**
     * Calculate all metrics for an order
     */
    public function calculateOrderMetrics($order) {
        $projectId = $order['ompProjectID'];
        $salesOrderId = $order['ompSalesOrderID'];
        
        return [
            'partsAwaitingPurchase' => $this->getPartsAwaitingPurchaseCount($salesOrderId),
            'purchasedPartsAwaiting' => $this->getPurchasedPartsAwaitingCount($projectId),
            'jobsMachineKitting' => $this->getJobsInProcessCount($projectId, 'MSKIT'),
            'jobsMachiningWIP' => $this->getJobsInProcessCount($projectId, 'MACH'),
            'jobsOPQueue' => $this->getJobsInProcessCount($projectId, 'OS%'),
            'jobsAssemblyKitting' => $this->getJobsInProcessCount($projectId, 'ASKIT'),
            'jobsAssemblyWIP' => $this->getJobsInProcessCount($projectId, 'ASSY'),
            'jobsQAInspection' => $this->getJobsInProcessCount($projectId, 'QA'),
            'shippingProgress' => $this->calculateShippingProgress($salesOrderId)
        ];
    }
    
    /**
     * Get parts awaiting purchase count
     */
    private function getPartsAwaitingPurchaseCount($salesOrderId) {
        $tsql = "SELECT count(*) as cnt FROM PartsNeedingPO WHERE ompSalesOrderID = ?";
        $stmt = sqlsrv_query($this->secondaryConn, $tsql, [$salesOrderId]);
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        return $row ? $row['cnt'] : 0;
    }
    
    /**
     * Get purchased parts awaiting delivery count
     */
    private function getPurchasedPartsAwaitingCount($projectId) {
        $apiService = new M1ApiService();
        $po = $apiService->getPurchaseOrder($projectId);
        return count($po);
    }
    
    /**
     * Get jobs in specific process count
     */
    private function getJobsInProcessCount($projectId, $processId) {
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
        $stmt = sqlsrv_query($this->secondaryConn, $tsql, $params);
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        return $row ? $row['cnt'] : 0;
    }
    
    /**
     * Calculate shipping progress for an order
     */
    public function calculateShippingProgress($salesOrderId) {
        $apiService = new M1ApiService();
        $deliveries = $apiService->getSalesOrderDeliveries($salesOrderId);
        $lines = $apiService->getSalesOrderLines($salesOrderId);
        
        $totalDeliveries = 0;
        $shippedDeliveries = 0;
        $activeDeliveries = 0;
        $activeLines = [];
        
        foreach ($deliveries as $delivery) {
            foreach ($lines as $line) {
                if ($delivery['omdSalesOrderLineID'] == $line['omlSalesOrderLineID']) {
                    $totalDeliveries++;
                    
                    if ($this->isLineShippedComplete($delivery, $line)) {
                        $shippedDeliveries++;
                    } else {
                        $activeDeliveries++;
                        $activeLines[] = [
                            'delivery' => $delivery,
                            'line' => $line
                        ];
                    }
                }
            }
        }
        
        return [
            'total' => $totalDeliveries,
            'shipped' => $shippedDeliveries,
            'active' => $activeDeliveries,
            'percentage' => $totalDeliveries > 0 ? round(($shippedDeliveries / $totalDeliveries) * 100) : 0,
            'activeLines' => $activeLines
        ];
    }
    
    /**
     * Check if a line is shipped complete
     */
    private function isLineShippedComplete($delivery, $line) {
        // Check if delivery is marked as complete
        if (isset($delivery['omdShippedComplete']) && $delivery['omdShippedComplete'] == 1) {
            return true;
        }
        
        // Check if all jobs are complete and quantity shipped
        $allJobsComplete = $this->areAllJobsComplete($line['omlSalesOrderID'], $delivery['omdSalesOrderLineID']);
        
        if ($allJobsComplete && 
            !$delivery['uomdShippingHold'] && 
            isset($delivery['omdShippedQuantity']) && 
            $delivery['omdShippedQuantity'] >= $delivery['omdOrderQuantity']) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if all jobs for a line are complete
     */
    private function areAllJobsComplete($salesOrderId, $salesOrderLineId) {
        $tsql = "SELECT jmpProductionComplete 
                 FROM salesorderJoblinks 
                 LEFT JOIN jobs ON omjJobID = jmpJobID 
                 WHERE omjSalesOrderID = ? AND omjSalesOrderLineID = ?";
        
        $params = [$salesOrderId, $salesOrderLineId];
        $stmt = sqlsrv_query($this->secondaryConn, $tsql, $params);
        
        $hasJobs = false;
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $hasJobs = true;
            if ($row['jmpProductionComplete'] != 1) {
                return false;
            }
        }
        
        return $hasJobs;
    }
    
    /**
     * Get shortage analysis for a job
     */
    public function getJobShortageAnalysis($jobId) {
        $analysis = [
            'latestPurchaseShortage' => $this->getLatestPurchaseShortage($jobId),
            'latestMakeShortage' => $this->getLatestMakeShortage($jobId),
            'purchaseShortagesNoPO' => $this->getPurchaseShortagesWithoutPO($jobId),
            'makeShortagesNoJob' => $this->getMakeShortagesWithoutJob($jobId)
        ];
        
        return $analysis;
    }
    
    /**
     * Get latest purchase shortage
     */
    private function getLatestPurchaseShortage($jobId) {
        $tsql = "SELECT TOP 1 jmm.jmmPartID, pml.pmlPurchaseOrderID, pml.pmlDueDate
                 FROM JobMaterials jmm
                 LEFT JOIN PartRevisions imr ON imr.imrPartID = jmm.jmmPartID
                 INNER JOIN PurchaseOrderLines pml ON pml.pmlPartID = jmm.jmmPartID 
                     AND pml.pmlReceivedComplete = 0
                 WHERE jmm.jmmJobID = ?
                     AND jmm.jmmReceivedComplete = 0
                     AND jmm.jmmEstimatedQuantity > ISNULL(imr.imrQuantityOnHand, 0)
                 ORDER BY pml.pmlDueDate DESC";
        
        $stmt = sqlsrv_query($this->secondaryConn, $tsql, [$jobId]);
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        
        if ($row) {
            return [
                'partId' => $row['jmmPartID'],
                'purchaseOrderId' => $row['pmlPurchaseOrderID'],
                'dueDate' => $row['pmlDueDate'] ? date_format($row['pmlDueDate'], 'Y-m-d') : null
            ];
        }
        
        return null;
    }
    
    /**
     * Get latest make shortage
     */
    private function getLatestMakeShortage($jobId) {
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
        
        $stmt = sqlsrv_query($this->secondaryConn, $tsql, [$jobId]);
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        
        if ($row) {
            $dueDate = $row['jmpScheduledDueDate'] ? date_format($row['jmpScheduledDueDate'], 'Y-m-d') : null;
            $isOverdue = $dueDate && $dueDate < date('Y-m-d');
            
            return [
                'partId' => $row['jmaPartID'],
                'jobId' => $row['jmpJobID'],
                'dueDate' => $dueDate,
                'isOverdue' => $isOverdue
            ];
        }
        
        return null;
    }
    
    /**
     * Get purchase shortages without PO
     */
    private function getPurchaseShortagesWithoutPO($jobId) {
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
        
        $stmt = sqlsrv_query($this->secondaryConn, $tsql, [$jobId]);
        $shortages = [];
        
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $shortages[] = [
                'partId' => $row['jmmPartID'],
                'shortage' => $row['shortage']
            ];
        }
        
        return $shortages;
    }
    
    /**
     * Get make shortages without job
     */
    private function getMakeShortagesWithoutJob($jobId) {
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
        
        $stmt = sqlsrv_query($this->secondaryConn, $tsql, [$jobId]);
        $shortages = [];
        
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $shortages[] = [
                'partId' => $row['jmaPartID'],
                'shortage' => $row['shortage']
            ];
        }
        
        return $shortages;
    }
}