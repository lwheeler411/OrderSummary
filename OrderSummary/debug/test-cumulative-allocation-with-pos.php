<?php
// /debug/test-cumulative-allocation-with-pos.php
// Enhanced debug script to test cumulative allocation logic WITH Purchase Orders
// Shows PO due dates alongside job material required dates to show what's on order

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/JobModel.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if we have required parameters
if (!isset($_GET['part']) && !isset($_GET['so'])) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Test Cumulative Allocation with POs</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .form-group { margin: 15px 0; }
            label { display: inline-block; width: 150px; font-weight: bold; }
            input { padding: 5px; width: 300px; }
            button { padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; }
            button:hover { background: #0056b3; }
            .container { max-width: 800px; margin: 0 auto; }
            h1 { color: #333; }
            .info { background: #e7f3ff; padding: 15px; border-left: 4px solid #007bff; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>🔍 Test Cumulative Allocation with POs</h1>
            
            <div class="info">
                <strong>Purpose:</strong> Test the cumulative allocation logic including Purchase Orders.
                This shows how inventory is allocated chronologically AND which POs are awaiting delivery
                to fulfill those requirements.
            </div>
            
            <form method="GET">
                <div class="form-group">
                    <label>Part ID:</label>
                    <input type="text" name="part" placeholder="e.g., MS51957-13" required />
                </div>
                
                <div class="form-group">
                    <label>Sales Order ID:</label>
                    <input type="text" name="so" placeholder="e.g., SO-12345" />
                    <small style="display:block; margin-left: 155px; color: #666;">
                        Optional - if provided, will filter to project scope
                    </small>
                </div>
                
                <button type="submit">Run Test</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$partId = $_GET['part'];
$targetSalesOrderId = isset($_GET['so']) ? $_GET['so'] : null;

?>
<!DOCTYPE html>
<html>
<head>
    <title>Cumulative Allocation with PO Test Results</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            background: #f5f5f5;
        }
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
            background: white; 
            padding: 30px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; }
        .info-box {
            background: #e7f3ff;
            padding: 15px;
            border-left: 4px solid #007bff;
            margin: 20px 0;
            border-radius: 4px;
        }
        .warning-box {
            background: #fff3cd;
            padding: 15px;
            border-left: 4px solid #ffc107;
            margin: 20px 0;
            border-radius: 4px;
        }
        .success-box {
            background: #d4edda;
            padding: 15px;
            border-left: 4px solid #28a745;
            margin: 20px 0;
            border-radius: 4px;
        }
        .danger-box {
            background: #f8d7da;
            padding: 15px;
            border-left: 4px solid #dc3545;
            margin: 20px 0;
            border-radius: 4px;
        }
        .po-box {
            background: #d1ecf1;
            padding: 15px;
            border-left: 4px solid #17a2b8;
            margin: 20px 0;
            border-radius: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th {
            background: #343a40;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .highlight-target {
            background: #fff3cd !important;
            font-weight: bold;
        }
        .highlight-shortage {
            background: #f8d7da !important;
            font-weight: bold;
        }
        .highlight-po {
            background: #d1ecf1 !important;
            border-left: 3px solid #17a2b8;
        }
        .positive { color: #28a745; font-weight: bold; }
        .negative { color: #dc3545; font-weight: bold; }
        .po-qty { color: #17a2b8; font-weight: bold; }
        .metric {
            display: inline-block;
            margin: 10px 20px 10px 0;
            padding: 10px 20px;
            background: #f8f9fa;
            border-radius: 4px;
            border-left: 4px solid #007bff;
        }
        .metric-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .metric-value {
            font-size: 24px;
            font-weight: bold;
            color: #333;
        }
        .back-link {
            display: inline-block;
            margin: 20px 0;
            padding: 10px 20px;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .back-link:hover {
            background: #5a6268;
        }
        .po-indicator {
            display: inline-block;
            padding: 2px 8px;
            background: #17a2b8;
            color: white;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 5px;
        }
        .overdue-badge {
            display: inline-block;
            padding: 2px 8px;
            background: #dc3545;
            color: white;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 5px;
        }
        .po-table {
            margin: 15px 0;
            font-size: 13px;
        }
        .po-table th {
            background: #17a2b8;
        }
        .section-divider {
            margin: 30px 0;
            border-top: 2px dashed #ccc;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Cumulative Allocation Analysis with Purchase Orders</h1>
        
        <a href="test-cumulative-allocation-with-pos.php" class="back-link">← Test Another Part</a>
        
        <div class="info-box">
            <strong>Part ID:</strong> <?php echo htmlspecialchars($partId); ?><br/>
            <?php if ($targetSalesOrderId): ?>
                <strong>Target Sales Order:</strong> <?php echo htmlspecialchars($targetSalesOrderId); ?><br/>
            <?php else: ?>
                <strong style="color: #856404;">⚠️ No Sales Order specified - showing all allocations</strong><br/>
            <?php endif; ?>
        </div>

<?php

try {
    $jobModel = new JobModel();
    $conn = Database::getConnection('secondary');
    
    // Get project ID if target SO provided
    $projectId = null;
    if ($targetSalesOrderId) {
        $projectSql = "SELECT ompProjectID FROM SalesOrders WHERE ompSalesOrderID = ?";
        $projectStmt = sqlsrv_query($conn, $projectSql, [$targetSalesOrderId]);
        if ($projectStmt !== false) {
            $projectRow = sqlsrv_fetch_array($projectStmt, SQLSRV_FETCH_ASSOC);
            if ($projectRow) {
                $projectId = $projectRow['ompProjectID'];
                echo '<div class="info-box">';
                echo '<strong>Project ID:</strong> ' . htmlspecialchars($projectId) . '<br/>';
                echo '<span style="color: #28a745;">✓ Filtering to project scope only</span>';
                echo '</div>';
            }
        }
    }
    
    // Get Purchase Orders for this part
    $poLines = [];
    $poSql = "SELECT 
                pml.pmlPurchaseOrderID,
                pml.pmlPurchaseOrderLineID,
                pml.pmlPartID,
                pml.pmlPurchaseQuantity as QtyOrdered,
                pml.pmlPurchaseQuantityReceived as QtyReceived,
                pml.pmlDueDate,
                pml.pmlProjectID,
                pm.pmpClosed
            FROM PurchaseOrderLines pml
            INNER JOIN PurchaseOrders pm ON pml.pmlPurchaseOrderID = pm.pmpPurchaseOrderID
            WHERE pml.pmlPartID = ?
                AND pml.pmlReceivedComplete = 0
                AND pm.pmpClosed = 0
                AND pml.pmlPartID != 'OUTPLANT'";
    
    $poParams = [$partId];
    if ($projectId) {
        $poSql .= " AND pml.pmlProjectID = ?";
        $poParams[] = $projectId;
    }
    
    $poSql .= " ORDER BY pml.pmlDueDate ASC";
    
    $poStmt = sqlsrv_query($conn, $poSql, $poParams);
    if ($poStmt !== false) {
        while ($row = sqlsrv_fetch_array($poStmt, SQLSRV_FETCH_ASSOC)) {
            // Format the date
            if ($row['pmlDueDate'] instanceof DateTime) {
                $row['pmlDueDate_formatted'] = $row['pmlDueDate']->format('Y-m-d');
            } else {
                $row['pmlDueDate_formatted'] = 'N/A';
            }
            $row['QtyRemaining'] = floatval($row['QtyOrdered']) - floatval($row['QtyReceived']);
            $poLines[] = $row;
        }
    }
    
    // Query to get all allocations for this part
    if ($projectId) {
        $tsql = "SELECT 
                    jmm.jmmJobID,
                    jmm.jmmPartID,
                    jmm.jmmRequiredDate,
                    jmm.jmmEstimatedQuantity as JobAllocation,
                    jmp.jmpProjectID,
                    imr.imrQuantityOnHand,
                    imr.imrQuantityOnOrderPurchases,
                    imr.imrQuantityToInspect,
                    ? as TargetSalesOrderID
                FROM JobMaterials jmm
                INNER JOIN Jobs jmp ON jmm.jmmJobID = jmp.jmpJobID
                LEFT JOIN PartRevisions imr ON jmm.jmmPartID = imr.imrPartID
                WHERE jmm.jmmPartID = ?
                    AND jmp.jmpProjectID = ?
                    AND jmm.jmmReceivedComplete = 0
                    AND jmm.jmmPartID NOT LIKE 'MISC%'
                    AND jmm.jmmEstimatedQuantity > 0
                ORDER BY jmm.jmmRequiredDate ASC, jmm.jmmJobID ASC";
        
        $stmt = sqlsrv_query($conn, $tsql, [$targetSalesOrderId, $partId, $projectId]);
    } else {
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
                    AND jmm.jmmPartRevisionID = imr.imrPartRevisionID
                WHERE jmm.jmmPartID = ?
                    AND jmm.jmmReceivedComplete = 0
                    AND jmm.jmmPartID NOT LIKE 'MISC%'
                    AND jmm.jmmEstimatedQuantity > 0
                ORDER BY jmm.jmmRequiredDate ASC, jmm.jmmJobID ASC";
        
        $stmt = sqlsrv_query($conn, $tsql, [$partId]);
    }
    
    if ($stmt === false) {
        throw new Exception('Query failed: ' . print_r(sqlsrv_errors(), true));
    }
    
    $allocations = [];
    $onHandQty = 0;
    $onOrderQty = 0;
    $toInspectQty = 0;
    
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        // Format the date
        if ($row['jmmRequiredDate'] instanceof DateTime) {
            $row['jmmRequiredDate_formatted'] = $row['jmmRequiredDate']->format('Y-m-d');
        } else {
            $row['jmmRequiredDate_formatted'] = 'N/A';
        }
        
        $allocations[] = $row;
        
        if ($onHandQty == 0) {
            $onHandQty = floatval($row['imrQuantityOnHand'] ?? 0);
            $onOrderQty = floatval($row['imrQuantityOnOrderPurchases'] ?? 0);
            $toInspectQty = floatval($row['imrQuantityToInspect'] ?? 0);
        }
    }
    
    // Display Purchase Orders Summary
    if (!empty($poLines)) {
        echo '<div class="section-divider"></div>';
        echo '<h2>🚚 Purchase Orders Awaiting Delivery</h2>';
        
        $totalPoQty = 0;
        $overduePoCount = 0;
        $today = date('Y-m-d');
        
        foreach ($poLines as $po) {
            $totalPoQty += $po['QtyRemaining'];
            if ($po['pmlDueDate_formatted'] !== 'N/A' && $po['pmlDueDate_formatted'] < $today) {
                $overduePoCount++;
            }
        }
        
        echo '<div class="po-box">';
        echo '<strong>Total PO Lines:</strong> ' . count($poLines) . '<br/>';
        echo '<strong>Total Qty on POs:</strong> ' . number_format($totalPoQty, 2);
        if ($overduePoCount > 0) {
            echo ' <span class="overdue-badge">⚠️ ' . $overduePoCount . ' OVERDUE</span>';
        }
        echo '</div>';
        
        echo '<div class="table-responsive">';
        echo '<table class="po-table">';
        echo '<thead><tr>';
        echo '<th>PO ID</th>';
        echo '<th>Line #</th>';
        echo '<th>Part ID</th>';
        echo '<th class="text-end">Qty Ordered</th>';
        echo '<th class="text-end">Qty Received</th>';
        echo '<th class="text-end">Remaining</th>';
        echo '<th>Due Date</th>';
        echo '<th>Status</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        foreach ($poLines as $po) {
            $isOverdue = ($po['pmlDueDate_formatted'] !== 'N/A' && $po['pmlDueDate_formatted'] < $today);
            
            echo '<tr class="' . ($isOverdue ? 'highlight-shortage' : '') . '">';
            echo '<td><strong>' . htmlspecialchars($po['pmlPurchaseOrderID']) . '</strong></td>';
            echo '<td>' . htmlspecialchars($po['pmlPurchaseOrderLineID']) . '</td>';
            echo '<td><strong>' . htmlspecialchars($po['pmlPartID']) . '</strong></td>';
            echo '<td class="text-end">' . number_format($po['QtyOrdered'], 2) . '</td>';
            echo '<td class="text-end">' . number_format($po['QtyReceived'], 2) . '</td>';
            echo '<td class="text-end po-qty">' . number_format($po['QtyRemaining'], 2) . '</td>';
            echo '<td>';
            if ($isOverdue) {
                echo '<span style="color: #dc3545; font-weight: bold;">⚠️ ' . htmlspecialchars($po['pmlDueDate_formatted']) . '</span>';
            } else {
                echo htmlspecialchars($po['pmlDueDate_formatted']);
            }
            echo '</td>';
            echo '<td>';
            if ($isOverdue) {
                echo '<span class="overdue-badge">OVERDUE</span>';
            } else {
                echo '<span style="color: #28a745;">✓ On Track</span>';
            }
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    } else {
        echo '<div class="section-divider"></div>';
        echo '<h2>🚚 Purchase Orders Awaiting Delivery</h2>';
        echo '<div class="warning-box">';
        echo '<strong>⚠️ No Open Purchase Orders</strong><br/>';
        echo 'There are currently no open POs awaiting delivery for this part.';
        echo '</div>';
    }
    
    if (empty($allocations)) {
        echo '<div class="section-divider"></div>';
        echo '<h2>📅 Job Material Requirements</h2>';
        echo '<div class="warning-box">';
        echo '<strong>⚠️ No Allocations Found</strong><br/>';
        echo 'This part either has no active allocations, all materials are received complete, or it is a MISC part.';
        echo '</div>';
    } else {
        echo '<div class="section-divider"></div>';
        
        // Display inventory summary
        $availableInventory = $onHandQty + $onOrderQty + $toInspectQty;
        
        echo '<h2>📊 Inventory Status</h2>';
        echo '<div class="metric">';
        echo '<div class="metric-label">On Hand</div>';
        echo '<div class="metric-value">' . number_format($onHandQty, 2) . '</div>';
        echo '</div>';
        
        echo '<div class="metric">';
        echo '<div class="metric-label">On Order (M1 Total)</div>';
        echo '<div class="metric-value">' . number_format($onOrderQty, 2) . '</div>';
        echo '</div>';
        
        if (!empty($poLines)) {
            echo '<div class="metric" style="border-left-color: #17a2b8;">';
            echo '<div class="metric-label">On POs (Our View)</div>';
            echo '<div class="metric-value po-qty">' . number_format($totalPoQty, 2) . '</div>';
            echo '</div>';
        }
        
        echo '<div class="metric">';
        echo '<div class="metric-label">To Inspect</div>';
        echo '<div class="metric-value">' . number_format($toInspectQty, 2) . '</div>';
        echo '</div>';
        
        echo '<div class="metric" style="border-left-color: #28a745;">';
        echo '<div class="metric-label">Total Available</div>';
        echo '<div class="metric-value">' . number_format($availableInventory, 2) . '</div>';
        echo '</div>';
        
        // Calculate cumulative allocation
        $runningBalance = $availableInventory;
        $shortageIndex = -1;
        $totalAllocated = 0;
        
        foreach ($allocations as $index => $allocation) {
            $allocations[$index]['index'] = $index;
            $allocations[$index]['balance_before'] = $runningBalance;
            
            $allocationQty = floatval($allocation['JobAllocation']);
            $totalAllocated += $allocationQty;
            $runningBalance -= $allocationQty;
            
            $allocations[$index]['balance_after'] = $runningBalance;
            $allocations[$index]['is_shortage'] = ($runningBalance < 0);
            
            if ($runningBalance < 0 && $shortageIndex == -1) {
                $shortageIndex = $index;
            }
        }
        
        echo '<div class="metric">';
        echo '<div class="metric-label">Total Allocated</div>';
        echo '<div class="metric-value">' . number_format($totalAllocated, 2) . '</div>';
        echo '</div>';
        
        echo '<div class="metric" style="border-left-color: ' . ($availableInventory >= $totalAllocated ? '#28a745' : '#dc3545') . ';">';
        echo '<div class="metric-label">Final Balance</div>';
        echo '<div class="metric-value ' . ($runningBalance >= 0 ? 'positive' : 'negative') . '">' . number_format($runningBalance, 2) . '</div>';
        echo '</div>';
        
        // Display allocation table with PO integration
        echo '<h2>📅 Chronological Allocation with PO Fulfillment View</h2>';
        
        if ($shortageIndex !== -1) {
            echo '<div class="danger-box">';
            echo '<strong>⚠️ Inventory Shortage Detected</strong><br/>';
            echo 'Inventory runs out at position ' . $shortageIndex . '. ';
            if (!empty($poLines)) {
                echo 'Review the POs above to see what quantities are expected and when.';
            } else {
                echo 'Consider placing purchase orders to fulfill these requirements.';
            }
            echo '</div>';
        } else {
            echo '<div class="success-box">';
            echo '<strong>✅ Sufficient Inventory</strong><br/>';
            echo 'Current inventory and orders on hand are sufficient for all allocations.';
            echo '</div>';
        }
        
        echo '<table>';
        echo '<thead><tr>';
        echo '<th>Pos</th>';
        echo '<th>Job ID</th>';
        echo '<th>Required Date</th>';
        echo '<th>Allocation</th>';
        echo '<th>Balance Before</th>';
        echo '<th>Balance After</th>';
        echo '<th>PO Coverage</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        foreach ($allocations as $allocation) {
            $rowClass = '';
            if (isset($allocation['is_shortage']) && $allocation['is_shortage'] && $allocation['index'] == $shortageIndex) {
                $rowClass = 'highlight-shortage';
            }
            
            // Find POs that could cover this requirement based on due date
            $coveringPOs = [];
            foreach ($poLines as $po) {
                if ($po['pmlDueDate_formatted'] !== 'N/A' && 
                    $allocation['jmmRequiredDate_formatted'] !== 'N/A' &&
                    $po['pmlDueDate_formatted'] <= $allocation['jmmRequiredDate_formatted']) {
                    $coveringPOs[] = $po;
                }
            }
            
            echo '<tr class="' . $rowClass . '">';
            echo '<td>' . $allocation['index'] . '</td>';
            echo '<td>' . htmlspecialchars($allocation['jmmJobID']) . '</td>';
            echo '<td>' . htmlspecialchars($allocation['jmmRequiredDate_formatted']) . '</td>';
            echo '<td>' . number_format(floatval($allocation['JobAllocation']), 2) . '</td>';
            echo '<td class="' . ($allocation['balance_before'] >= 0 ? 'positive' : 'negative') . '">' . number_format($allocation['balance_before'], 2) . '</td>';
            echo '<td class="' . ($allocation['balance_after'] >= 0 ? 'positive' : 'negative') . '">' . number_format($allocation['balance_after'], 2) . '</td>';
            
            // Show PO coverage info
            echo '<td>';
            if (!empty($coveringPOs)) {
                echo '<span class="po-indicator">' . count($coveringPOs) . ' PO' . (count($coveringPOs) > 1 ? 's' : '') . '</span><br/>';
                echo '<small>';
                foreach ($coveringPOs as $po) {
                    echo htmlspecialchars($po['pmlPurchaseOrderID']) . ': ' . number_format($po['QtyRemaining'], 2) . ' due ' . htmlspecialchars($po['pmlDueDate_formatted']) . '<br/>';
                }
                echo '</small>';
            } else {
                if (!empty($poLines)) {
                    echo '<small style="color: #856404;">⚠️ No PO due before required date</small>';
                } else {
                    echo '<small style="color: #666;">No POs</small>';
                }
            }
            echo '</td>';
            
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        
        // Legend
        echo '<div class="info-box">';
        echo '<strong>Legend:</strong><br/>';
        echo '🟥 <strong>Red highlight:</strong> Inventory shortage at this position<br/>';
        echo '🔵 <strong>PO Indicator:</strong> Shows POs with due dates before or on the required date<br/>';
        echo '<strong>PO Coverage:</strong> Shows which purchase orders should deliver before this requirement<br/>';
        echo '<strong>Balance Before/After:</strong> Shows cumulative inventory position after each allocation';
        echo '</div>';
        
        // Key Insights Section
        echo '<div class="section-divider"></div>';
        echo '<h2>💡 Key Insights</h2>';
        
        if ($shortageIndex !== -1 && !empty($poLines)) {
            echo '<div class="po-box">';
            echo '<strong>PO Delivery Analysis:</strong><br/>';
            echo 'Shortage begins at position ' . $shortageIndex . ' (Required: ' . $allocations[$shortageIndex]['jmmRequiredDate_formatted'] . ').<br/>';
            
            // Check if any POs will arrive before the shortage
            $helpfulPOs = array_filter($poLines, function($po) use ($allocations, $shortageIndex) {
                return $po['pmlDueDate_formatted'] !== 'N/A' && 
                       $allocations[$shortageIndex]['jmmRequiredDate_formatted'] !== 'N/A' &&
                       $po['pmlDueDate_formatted'] <= $allocations[$shortageIndex]['jmmRequiredDate_formatted'];
            });
            
            if (!empty($helpfulPOs)) {
                echo '<br/>✅ Good news! The following PO(s) should arrive before the shortage:<br/>';
                foreach ($helpfulPOs as $po) {
                    echo '&nbsp;&nbsp;• <strong>' . htmlspecialchars($po['pmlPurchaseOrderID']) . '</strong>: ' . 
                         number_format($po['QtyRemaining'], 2) . ' units due ' . 
                         htmlspecialchars($po['pmlDueDate_formatted']) . '<br/>';
                }
            } else {
                echo '<br/>⚠️ Warning: No POs are scheduled to arrive before the shortage date!<br/>';
                echo 'Consider expediting existing POs or placing new orders.';
            }
            echo '</div>';
        } elseif ($shortageIndex !== -1 && empty($poLines)) {
            echo '<div class="warning-box">';
            echo '<strong>Action Required:</strong><br/>';
            echo 'Inventory shortage at position ' . $shortageIndex . ' with no open purchase orders.<br/>';
            echo 'You should place a purchase order to cover the shortage of ' . number_format(abs($runningBalance), 2) . ' units.';
            echo '</div>';
        } else {
            echo '<div class="success-box">';
            echo '<strong>Status:</strong> All good! Current inventory and scheduled PO deliveries should cover all requirements.';
            echo '</div>';
        }
    }
    
} catch (Exception $e) {
    echo '<div class="danger-box">';
    echo '<strong>❌ Error:</strong> ' . htmlspecialchars($e->getMessage());
    echo '</div>';
}

?>
    </div>
</body>
</html>
