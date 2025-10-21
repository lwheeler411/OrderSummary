<?php
// /models/OrderModel.php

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
    
    public function updateOrderStatus($orderNumber, $data) {
        $tsql = "UPDATE OrderSummary SET 
                 overallorderstatus = ?,
                 poreview = ?,
                 bomentry = ?,
                 expedite = ?,
                 clearforplanning = ?,
                 planningcomplete = ?,
                 earlydelivery = ?,
                 notes = ?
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
        // Get current order data for comparison
        $currentOrderSql = "SELECT os.ordernumber,
                            (SELECT MIN(sod.uomdContractDate) 
                             FROM SalesOrderDeliveries sod
                             WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                             AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                             AND sod.uomdContractDate IS NOT NULL
                             AND sod.uomdContractDate != '') as earliest_contract_date
                            FROM OrderSummary os
                            LEFT JOIN SalesOrders so ON os.ordernumber = so.ompCustomerPo                    
                            WHERE os.ordernumber = ?";
        $currentParams = array($currentOrder);
        $currentStmt = sqlsrv_query($this->conn, $currentOrderSql, $currentParams);
        $currentOrderData = sqlsrv_fetch_array($currentStmt, SQLSRV_FETCH_ASSOC);
        $currentContractDate = $currentOrderData['earliest_contract_date'];
        
        // Get previous order
        $prevSql = "WITH OrdersWithContractDate AS (
                        SELECT os.ordernumber,
                               (SELECT MIN(sod.uomdContractDate) 
                                FROM SalesOrderDeliveries sod
                                WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                                AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                                AND sod.uomdContractDate IS NOT NULL
                                AND sod.uomdContractDate != '') as earliest_contract_date
                        FROM OrderSummary os
                        LEFT JOIN SalesOrders so ON os.ordernumber = so.ompCustomerPo
                        WHERE (so.ompClosed IS NULL OR so.ompClosed = 0)
                        AND EXISTS (
                            SELECT 1 
                            FROM SalesOrderDeliveries sod
                            WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                            AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                        )
                    )
                    SELECT TOP 1 ordernumber 
                    FROM OrdersWithContractDate
                    WHERE 
                        ((? IS NULL AND earliest_contract_date IS NULL AND ordernumber > ?)
                        OR (? IS NOT NULL AND earliest_contract_date IS NULL)
                        OR (? IS NOT NULL AND earliest_contract_date IS NOT NULL AND earliest_contract_date < ?)
                        OR (? IS NOT NULL AND earliest_contract_date = ? AND ordernumber > ?))
                    ORDER BY 
                        CASE WHEN earliest_contract_date IS NULL THEN 0 ELSE 1 END,
                        earliest_contract_date ASC,
                        ordernumber DESC";
        
        $prevParams = array(
            $currentContractDate, $currentOrder,
            $currentContractDate,
            $currentContractDate, $currentContractDate,
            $currentContractDate, $currentContractDate, $currentOrder
        );
        $prevStmt = sqlsrv_query($this->conn, $prevSql, $prevParams);
        $prevOrder = null;
        if ($prevRow = sqlsrv_fetch_array($prevStmt, SQLSRV_FETCH_ASSOC)) {
            $prevOrder = $prevRow['ordernumber'];
        }
        
        // Get next order
        $nextSql = "WITH OrdersWithContractDate AS (
                        SELECT os.ordernumber,
                               (SELECT MIN(sod.uomdContractDate) 
                                FROM SalesOrderDeliveries sod
                                WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                                AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                                AND sod.uomdContractDate IS NOT NULL
                                AND sod.uomdContractDate != '') as earliest_contract_date
                        FROM OrderSummary os
                        LEFT JOIN SalesOrders so ON os.ordernumber = so.ompCustomerPo
                        WHERE (so.ompClosed IS NULL OR so.ompClosed = 0)
                        AND EXISTS (
                            SELECT 1 
                            FROM SalesOrderDeliveries sod
                            WHERE sod.omdSalesOrderID = so.ompSalesOrderID
                            AND (sod.omdShippedComplete = 0 OR sod.omdShippedComplete IS NULL)
                        )
                    )
                    SELECT TOP 1 ordernumber 
                    FROM OrdersWithContractDate
                    WHERE 
                        ((? IS NULL AND earliest_contract_date IS NULL AND ordernumber < ?)
                        OR (? IS NULL AND earliest_contract_date IS NOT NULL)
                        OR (? IS NOT NULL AND earliest_contract_date IS NOT NULL AND earliest_contract_date > ?)
                        OR (? IS NOT NULL AND earliest_contract_date = ? AND ordernumber < ?))
                    ORDER BY 
                        CASE WHEN earliest_contract_date IS NULL THEN 0 ELSE 1 END,
                        earliest_contract_date ASC,
                        ordernumber DESC";
        
        $nextParams = array(
            $currentContractDate, $currentOrder,
            $currentContractDate,
            $currentContractDate, $currentContractDate,
            $currentContractDate, $currentContractDate, $currentOrder
        );
        $nextStmt = sqlsrv_query($this->conn, $nextSql, $nextParams);
        $nextOrder = null;
        if ($nextRow = sqlsrv_fetch_array($nextStmt, SQLSRV_FETCH_ASSOC)) {
            $nextOrder = $nextRow['ordernumber'];
        }
        
        return [
            'prev' => $prevOrder,
            'next' => $nextOrder
        ];
    }
}