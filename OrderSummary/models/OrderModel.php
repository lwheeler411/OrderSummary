<?php
// /models/OrderModel.php
// Updated with insert functionality

require_once __DIR__ . '/../config/database.php';

class OrderModel {
    private $conn;
    
    public function __construct() {
        $this->conn = Database::getConnection('primary');
    }
    
    public function getOrderByNumber($orderNumber) {
        $tsql = "SELECT os.*, so.ompClosed, so.ompSalesOrderID, so.ompProjectID, 
                        so.ompCustomerOrganizationID, so.uompCustSourceInspReq, 
                        so.uompGovSourceInspReq, so.uompSalesOrderStatus,
                        (SELECT MIN(sod.uomdContractDate) 
                         FROM SalesOrderDeliveries sod
                         WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                         AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                         AND sod.uomdContractDate IS NOT NULL
                         AND sod.uomdContractDate != '') as earliest_contract_date,
                        so.uompSalesOrderStatusRTF,
                        prpShortDescription
                 FROM OrderSummary os
                 LEFT JOIN SalesOrders so ON os.ordernumber = so.ompCustomerPo
                 LEFT JOIN projects ON so.ompProjectID = prpProjectID
                 WHERE os.ordernumber = ?";
        
        $params = array($orderNumber);
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            throw new Exception('Query failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        return sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    }
    
    public function insertOrder($data) {
        // Check if order already exists
        $checkSql = "SELECT ordernumber FROM OrderSummary WHERE ordernumber = ?";
        $checkStmt = sqlsrv_query($this->conn, $checkSql, array($data['ordernumber']));
        
        if ($checkStmt && sqlsrv_fetch_array($checkStmt)) {
            throw new Exception('Order number already exists: ' . $data['ordernumber']);
        }
        
        // Insert new order
        $tsql = "INSERT INTO OrderSummary 
                 ([ordernumber], [poreview], [bomentry], [clearforplanning], 
                  [planningcomplete], [overallorderstatus], [notes], [expedite], [earlydelivery], [ontrack], [wistatus])
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = array(
            $data['ordernumber'],
            isset($data['poreview']) ? $data['poreview'] : 0,
            isset($data['bomentry']) ? $data['bomentry'] : 0,
            isset($data['clearforplanning']) ? $data['clearforplanning'] : 0,
            isset($data['planningcomplete']) ? $data['planningcomplete'] : 0,
            isset($data['overallorderstatus']) ? $data['overallorderstatus'] : '',
            isset($data['notes']) ? $data['notes'] : '',
            isset($data['expedite']) ? $data['expedite'] : 0,
            isset($data['earlydelivery']) ? $data['earlydelivery'] : 0,
            isset($data['ontrack']) ? $data['ontrack'] : 'green',
            isset($data['wistatus']) ? $data['wistatus'] : ''
        );
        
        $stmt = sqlsrv_prepare($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            throw new Exception('Prepare failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        if (!sqlsrv_execute($stmt)) {
            throw new Exception('Execute failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        sqlsrv_free_stmt($stmt);
        return true;
    }
    
    public function updateOrderStatus($orderNumber, $data) {
        $tsql = "UPDATE OrderSummary SET 
                 overallorderstatus = ?,
                 poreview = ?,
                 bomentry = ?,
                 expedite = ?,
                 clearforplanning = ?,
                 planningcomplete = ?,
                 earlydelivery = ?,
                 notes = ?,
                 ontrack = ?,
                 wistatus = ?
                 WHERE ordernumber = ?";
        
        $params = [
            $data['overallorderstatus'],
            $data['poreview'],
            $data['bomentry'] ?? '',
            $data['expedite'],
            $data['clearforplanning'],
            $data['planningcomplete'],
            isset($data['earlydelivery']) ? $data['earlydelivery'] : '0',
            $data['notes'],
            isset($data['ontrack']) ? $data['ontrack'] : 'green',
            isset($data['wistatus']) ? $data['wistatus'] : '',
            $orderNumber
        ];
        
        $stmt = sqlsrv_prepare($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            throw new Exception('Prepare failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        if (!sqlsrv_execute($stmt)) {
            throw new Exception('Execute failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        sqlsrv_free_stmt($stmt);
        return true;
    }
    
    public function getOpenOrdersPaginated($page = 1, $perPage = 10) {
        $offset = ($page - 1) * $perPage;
        
        // Get total count - include orders not in M1
        $countSql = "SELECT COUNT(*) as total 
                     FROM OrderSummary os
                     LEFT JOIN SalesOrders so ON os.ordernumber = so.ompCustomerPo
                     WHERE (
                         -- Include orders not in M1 at all
                         so.ompSalesOrderID IS NULL
                         OR
                         -- Include orders in M1 that are not closed and have active deliveries
                         ((so.ompClosed IS NULL OR so.ompClosed = 0)
                          AND EXISTS (
                              SELECT 1 FROM SalesOrderDeliveries sod
                              WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                              AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                          ))
                     )";
        
        $countStmt = sqlsrv_query($this->conn, $countSql);
        
        if ($countStmt === false) {
            throw new Exception('Count query failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        $countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
        $totalRecords = $countRow['total'];
        
        // Get paginated data - non-M1 orders first, then M1 orders
        $dataSql = "WITH OrdersWithContractDate AS (
                        SELECT os.*, so.ompClosed, so.ompSalesOrderID, 
                               so.ompCustomerOrganizationID, so.ompProjectID,
                               so.uompSalesOrderStatus,
                               so.uompSalesOrderStatusRTF,
                               (SELECT MIN(sod.uomdContractDate) 
                                FROM SalesOrderDeliveries sod
                                WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                                AND ISNULL(sod.omdShippedComplete, 0) = 0
                                AND sod.uomdContractDate IS NOT NULL
                                AND sod.uomdContractDate != '') as earliest_contract_date,
                               CASE 
                                   WHEN so.ompSalesOrderID IS NULL THEN 0
                                   ELSE 1
                               END as has_m1_data
                        FROM OrderSummary os
                        LEFT JOIN SalesOrders so ON os.ordernumber = so.ompCustomerPo
                        WHERE (
                            -- Include orders not in M1 at all
                            so.ompSalesOrderID IS NULL
                            OR
                            -- Include orders in M1 that are not closed and have active deliveries
                            ((so.ompClosed IS NULL OR so.ompClosed = 0)
                             AND EXISTS (
                                 SELECT 1 FROM SalesOrderDeliveries sod
                                 WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                                 AND ISNULL(sod.omdShippedComplete, 0) = 0
                             ))
                        )
                    )
                    SELECT * FROM OrdersWithContractDate
                    ORDER BY 
                        has_m1_data ASC,  -- Non-M1 orders (0) first, M1 orders (1) second
                        CASE WHEN has_m1_data = 0 THEN ordernumber END DESC,  -- Non-M1: sort by order number DESC
                        CASE WHEN has_m1_data = 1 THEN earliest_contract_date END ASC,  -- M1: sort by date ASC
                        CASE WHEN has_m1_data = 1 THEN ordernumber END DESC  -- M1: secondary sort by order number
                    OFFSET ? ROWS 
                    FETCH NEXT ? ROWS ONLY";
        
        $params = array($offset, $perPage);
        $stmt = sqlsrv_query($this->conn, $dataSql, $params);
        
        if ($stmt === false) {
            throw new Exception('Data query failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        $orders = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $orders[] = $row;
        }
        
        return [
            'orders' => $orders,
            'total' => $totalRecords,
            'pages' => ceil($totalRecords / $perPage),
            'current_page' => $page
        ];
    }
    
    public function getAdjacentOrders($currentOrder, $currentContractDate) {
        // Get complete order list in the same sort order as the main list
        $allOrdersSql = "WITH OrdersWithContractDate AS (
                            SELECT os.ordernumber,
                                   (SELECT MIN(sod.uomdContractDate) 
                                    FROM SalesOrderDeliveries sod
                                    WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                                    AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                                    AND sod.uomdContractDate IS NOT NULL
                                    AND sod.uomdContractDate != '') as earliest_contract_date,
                                   CASE 
                                       WHEN so.ompSalesOrderID IS NULL THEN 0
                                       ELSE 1
                                   END as has_m1_data,
                                   ROW_NUMBER() OVER (
                                       ORDER BY 
                                           CASE WHEN so.ompSalesOrderID IS NULL THEN 0 ELSE 1 END ASC,
                                           CASE WHEN so.ompSalesOrderID IS NULL THEN os.ordernumber END DESC,
                                           CASE WHEN so.ompSalesOrderID IS NOT NULL THEN (SELECT MIN(sod.uomdContractDate) 
                                                FROM SalesOrderDeliveries sod
                                                WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                                                AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                                                AND sod.uomdContractDate IS NOT NULL
                                                AND sod.uomdContractDate != '') END ASC,
                                           CASE WHEN so.ompSalesOrderID IS NOT NULL THEN os.ordernumber END DESC
                                   ) as rn
                            FROM OrderSummary os
                            LEFT JOIN SalesOrders so ON os.ordernumber = so.ompCustomerPo
                            WHERE (
                                -- Include orders not in M1 at all
                                so.ompSalesOrderID IS NULL
                                OR
                                -- Include orders in M1 that are not closed and have active deliveries
                                ((so.ompClosed IS NULL OR so.ompClosed = 0)
                                 AND EXISTS (
                                     SELECT 1 
                                     FROM SalesOrderDeliveries sod
                                     WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                                     AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                                 ))
                            )
                        )
                        SELECT 
                            curr.ordernumber as current_order,
                            curr.rn as current_rn,
                            prev.ordernumber as prev_order,
                            next.ordernumber as next_order
                        FROM OrdersWithContractDate curr
                        LEFT JOIN OrdersWithContractDate prev ON prev.rn = curr.rn - 1
                        LEFT JOIN OrdersWithContractDate next ON next.rn = curr.rn + 1
                        WHERE curr.ordernumber = ?";
        
        $params = array($currentOrder);
        $stmt = sqlsrv_query($this->conn, $allOrdersSql, $params);
        
        if ($stmt === false) {
            error_log('getAdjacentOrders query failed: ' . print_r(sqlsrv_errors(), true));
            return ['prev' => null, 'next' => null];
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        
        if (!$row) {
            error_log('No row found for order: ' . $currentOrder);
            return ['prev' => null, 'next' => null];
        }
        
        return [
            'prev' => $row['prev_order'],
            'next' => $row['next_order']
        ];
    }
    
    // ===== OrderSummaryDetails Methods =====
    
    /**
     * Get WI Status for a specific sales order line
     */
    public function getLineWIStatus($orderNumber, $lineId) {
        $tsql = "SELECT osdWIStatus, osdLastUpdated, osdUpdatedBy 
                 FROM OrderSummaryDetails 
                 WHERE osdOrderNumber = ? AND osdSalesOrderLineID = ?";
        
        $params = array($orderNumber, $lineId);
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            error_log('getLineWIStatus query failed: ' . print_r(sqlsrv_errors(), true));
            return null;
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        return $row ? $row : ['osdWIStatus' => '', 'osdLastUpdated' => null, 'osdUpdatedBy' => null];
    }
    
    /**
     * Update or insert WI Status for a sales order line
     */
    public function updateLineWIStatus($orderNumber, $lineId, $wiStatus, $updatedBy = 'System') {
        // Check if record exists
        $checkSql = "SELECT osdID FROM OrderSummaryDetails 
                     WHERE osdOrderNumber = ? AND osdSalesOrderLineID = ?";
        
        $checkStmt = sqlsrv_query($this->conn, $checkSql, array($orderNumber, $lineId));
        
        if ($checkStmt === false) {
            throw new Exception('Check query failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        $exists = sqlsrv_fetch_array($checkStmt);
        
        if ($exists) {
            // Update existing record
            $tsql = "UPDATE OrderSummaryDetails 
                     SET osdWIStatus = ?, 
                         osdLastUpdated = GETDATE(), 
                         osdUpdatedBy = ? 
                     WHERE osdOrderNumber = ? AND osdSalesOrderLineID = ?";
            
            $params = array($wiStatus, $updatedBy, $orderNumber, $lineId);
        } else {
            // Insert new record
            $tsql = "INSERT INTO OrderSummaryDetails 
                     (osdOrderNumber, osdSalesOrderLineID, osdWIStatus, osdLastUpdated, osdUpdatedBy) 
                     VALUES (?, ?, ?, GETDATE(), ?)";
            
            $params = array($orderNumber, $lineId, $wiStatus, $updatedBy);
        }
        
        $stmt = sqlsrv_prepare($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            throw new Exception('Prepare failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        if (!sqlsrv_execute($stmt)) {
            throw new Exception('Execute failed: ' . print_r(sqlsrv_errors(), true));
        }
        
        sqlsrv_free_stmt($stmt);
        return true;
    }
    
    /**
     * Get all line details for an order
     */
    public function getAllLineDetails($orderNumber) {
        $tsql = "SELECT osdSalesOrderLineID, osdWIStatus, osdLastUpdated, osdUpdatedBy 
                 FROM OrderSummaryDetails 
                 WHERE osdOrderNumber = ? 
                 ORDER BY osdSalesOrderLineID";
        
        $params = array($orderNumber);
        $stmt = sqlsrv_query($this->conn, $tsql, $params);
        
        if ($stmt === false) {
            error_log('getAllLineDetails query failed: ' . print_r(sqlsrv_errors(), true));
            return [];
        }
        
        $details = [];
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $details[$row['osdSalesOrderLineID']] = $row;
        }
        
        return $details;
    }
    
    // ===== On Track Status Automation Methods =====
    
    /**
     * Check for late PO lines - materials that won't arrive on time
     * Returns count of PO lines where delivery date is after required date
     */
    public function getLatePOLinesCount($projectId) {
        if (empty($projectId)) {
            return 0;
        }
        
        // Use secondary connection for M1 tables
        $m1Conn = Database::getConnection('secondary');
        
        $tsql = "SELECT COUNT(*) as LatePOLinesCount
                 FROM JobMaterials
                 LEFT OUTER JOIN PurchaseOrderLines
                     ON jmmPartID = pmlPartID
                 LEFT OUTER JOIN PartRevisions on jmmPartID = imrPartID and jmmPartRevisionID = imrPartRevisionID
                 LEFT OUTER JOIN JOBS on jmmJobID = jmpJobID
                 WHERE jmmQuantityAllocated > 0
                   AND jmmReceivedComplete = 0
                   AND pmlReceivedComplete = 0
                   AND pmlDueDate > jmmRequiredDate
                   AND imrQuantityOnHand < jmmQuantityAllocated
                   AND jmpProjectID = ?";
        
        $params = array($projectId);
        $stmt = sqlsrv_query($m1Conn, $tsql, $params);
        
        if ($stmt === false) {
            error_log('getLatePOLinesCount query failed: ' . print_r(sqlsrv_errors(), true));
            return 0;
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        return $row ? (int)$row['LatePOLinesCount'] : 0;
    }
    
    /**
     * Check for overdue job operations - production tasks past their due date
     * Returns count of operations that are overdue
     */
    public function getOverdueJobOpsCount($projectId) {
        if (empty($projectId)) {
            return 0;
        }
        
        // Use secondary connection for M1 tables
        $m1Conn = Database::getConnection('secondary');
        
        $tsql = "SELECT COUNT(*) AS OverdueJobOpsCount
                 FROM JobOperations
                 LEFT OUTER JOIN jobs on jmoJobID = jmpJobID
                 WHERE jmoProductionComplete = 0 
                   AND jmoDueDate < CAST(GETDATE() AS DATE) 
                   AND jmpClosed = 0 
                   AND jmpProductionComplete = 0 
                   AND jmoJobAssemblyID = 0 
                   AND jmpProjectID = ?";
        
        $params = array($projectId);
        $stmt = sqlsrv_query($m1Conn, $tsql, $params);
        
        if ($stmt === false) {
            error_log('getOverdueJobOpsCount query failed: ' . print_r(sqlsrv_errors(), true));
            return 0;
        }
        
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        return $row ? (int)$row['OverdueJobOpsCount'] : 0;
    }
    
    /**
     * Calculate automated On Track Status based on project risks
     * Returns 'green' (ON TRACK) or 'yellow' (AT RISK)
     */
    public function calculateOnTrackStatus($projectId) {
        if (empty($projectId)) {
            return 'green'; // Default to ON TRACK if no project
        }
        
        // Check both risk indicators
        $latePOLines = $this->getLatePOLinesCount($projectId);
        $overdueOps = $this->getOverdueJobOpsCount($projectId);
        
        // If either count is greater than 0, the order is AT RISK
        if ($latePOLines > 0 || $overdueOps > 0) {
            return 'yellow'; // AT RISK
        }
        
        return 'green'; // ON TRACK
    }
    
    /**
     * Get detailed risk information for an order
     * Returns array with risk counts and status
     */
    public function getOnTrackRiskDetails($projectId) {
        if (empty($projectId)) {
            return [
                'status' => 'green',
                'latePOLines' => 0,
                'overdueOps' => 0,
                'hasRisks' => false
            ];
        }
        
        $latePOLines = $this->getLatePOLinesCount($projectId);
        $overdueOps = $this->getOverdueJobOpsCount($projectId);
        $hasRisks = ($latePOLines > 0 || $overdueOps > 0);
        
        return [
            'status' => $hasRisks ? 'yellow' : 'green',
            'latePOLines' => $latePOLines,
            'overdueOps' => $overdueOps,
            'hasRisks' => $hasRisks
        ];
    }
}