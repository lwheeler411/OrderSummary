<?php
// /debug/test-cumulative-allocation.php
// Debug script to test cumulative allocation logic for Parts Awaiting Purchase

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
        <title>Test Cumulative Allocation Logic</title>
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
            <h1>🔍 Test Cumulative Allocation Logic</h1>
            
            <div class="info">
                <strong>Purpose:</strong> Test the cumulative allocation logic for Parts Awaiting Purchase.
                This will show you detailed information about how inventory is allocated chronologically.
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
                        Optional - if provided, will highlight this SO in results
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
    <title>Cumulative Allocation Test Results</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 20px; 
            background: #f5f5f5;
        }
        .container { 
            max-width: 1200px; 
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
        .positive { color: #28a745; font-weight: bold; }
        .negative { color: #dc3545; font-weight: bold; }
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
        .decision {
            font-size: 18px;
            font-weight: bold;
            padding: 15px;
            border-radius: 4px;
            text-align: center;
            margin: 20px 0;
        }
        .decision.show {
            background: #d4edda;
            color: #155724;
            border: 2px solid #28a745;
        }
        .decision.hide {
            background: #cce5ff;
            color: #004085;
            border: 2px solid #007bff;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Cumulative Allocation Analysis</h1>
        
        <a href="?test-cumulative-allocation.php" class="back-link">← Test Another Part</a>
        
        <div class="info-box">
            <strong>Part ID:</strong> <?php echo htmlspecialchars($partId); ?><br/>
            <?php if ($targetSalesOrderId): ?>
                <strong>Target Sales Order:</strong> <?php echo htmlspecialchars($targetSalesOrderId); ?><br/>
                <?php if ($projectId): ?>
                    <strong>Project ID:</strong> <?php echo htmlspecialchars($projectId); ?><br/>
                    <span style="color: #28a745;">✓ Filtering to project scope only (prevents memory issues)</span>
                <?php endif; ?>
            <?php else: ?>
                <strong style="color: #856404;">⚠️ No Sales Order specified - showing all allocations across all projects</strong><br/>
                <small>For large parts, specify a sales order to avoid memory issues: ?part=XXX&so=SALES_ORDER_ID</small>
            <?php endif; ?>
        </div>

<?php

try {
    $jobModel = new JobModel();
    $conn = Database::getConnection('secondary');
    
    // If a target sales order is specified, get its project ID to filter results
    $projectId = null;
    if ($targetSalesOrderId) {
        $projectSql = "SELECT ompProjectID FROM SalesOrders WHERE ompSalesOrderID = ?";
        $projectStmt = sqlsrv_query($conn, $projectSql, [$targetSalesOrderId]);
        if ($projectStmt !== false) {
            $projectRow = sqlsrv_fetch_array($projectStmt, SQLSRV_FETCH_ASSOC);
            if ($projectRow) {
                $projectId = $projectRow['ompProjectID'];
            }
        }
    }
    
    // Query to get all allocations for this part
    // If we have a project ID, filter to only that project to avoid memory issues
    if ($projectId) {
        // When filtering by project, don't join to SalesOrders to avoid duplicates if multiple SOs share a project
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
                    AND jmm.jmmPartRevisionID = imr.imrPartRevisionID
                WHERE jmm.jmmPartID = ?
                    AND jmp.jmpProjectID = ?
                    AND jmm.jmmReceivedComplete = 0
                    AND jmm.jmmPartID NOT LIKE 'MISC%'
                    AND jmm.jmmEstimatedQuantity > 0
                ORDER BY jmm.jmmRequiredDate ASC, jmm.jmmJobID ASC";
        
        $stmt = sqlsrv_query($conn, $tsql, [$targetSalesOrderId, $partId, $projectId]);
    } else {
        // No project filter - get ALL allocations (may be large)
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
    
    if (empty($allocations)) {
        echo '<div class="warning-box">';
        echo '<strong>⚠️ No Allocations Found</strong><br/>';
        echo 'This part either has no active allocations, all materials are received complete, or it is a MISC part.';
        echo '</div>';
    } else {
        // Display inventory summary
        $availableInventory = $onHandQty + $onOrderQty + $toInspectQty;
        
        echo '<h2>📊 Inventory Status</h2>';
        echo '<div class="metric">';
        echo '<div class="metric-label">On Hand</div>';
        echo '<div class="metric-value">' . number_format($onHandQty, 2) . '</div>';
        echo '</div>';
        
        echo '<div class="metric">';
        echo '<div class="metric-label">On Order</div>';
        echo '<div class="metric-value">' . number_format($onOrderQty, 2) . '</div>';
        echo '</div>';
        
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
        $targetSOIndexFirst = -1;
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
            
            // Track positions - only mark shortage position since all jobs belong to target SO
            if (isset($allocation['TargetSalesOrderID']) && $runningBalance >= 0) {
                // First allocation is implicitly the target SO's first position (index 0)
                if ($index == 0) {
                    $allocations[$index]['is_target_first'] = true;
                }
            }
            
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
        
        // Display decision for target SO if provided
        if ($targetSalesOrderId) {
            echo '<h2>🎯 Decision for Target Sales Order</h2>';
            
            if ($targetSOIndexFirst == -1) {
                echo '<div class="warning-box">';
                echo '<strong>Sales Order Not Found</strong><br/>';
                echo 'The target sales order (' . htmlspecialchars($targetSalesOrderId) . ') does not have any allocations for this part.';
                echo '</div>';
            } elseif ($shortageIndex == -1) {
                echo '<div class="success-box">';
                echo '<strong>✅ No Shortage Exists</strong><br/>';
                echo 'Total available inventory (' . number_format($availableInventory, 2) . ') exceeds total allocations (' . number_format($totalAllocated, 2) . ').';
                echo '</div>';
                echo '<div class="decision hide">';
                echo '❌ DO NOT SHOW - No inventory shortage for any sales order';
                echo '</div>';
            } else {
                $shouldShow = ($shortageIndex <= $targetSOIndexFirst);
                
                if ($shouldShow) {
                    echo '<div class="danger-box">';
                    echo '<strong>⚠️ Shortage Before Target SO</strong><br/>';
                    echo 'Inventory runs out at position ' . $shortageIndex . ' (highlighted in red below).<br/>';
                    echo 'Target SO first appears at position ' . $targetSOIndexFirst . ' (highlighted in yellow below).<br/>';
                    echo 'Since shortage occurs at or before target SO, this part should be shown.';
                    echo '</div>';
                    echo '<div class="decision show">';
                    echo '✅ SHOW PART - Inventory insufficient for this sales order';
                    echo '</div>';
                } else {
                    echo '<div class="success-box">';
                    echo '<strong>✅ Inventory Available for Target SO</strong><br/>';
                    echo 'Target SO first appears at position ' . $targetSOIndexFirst . ' (highlighted in yellow below).<br/>';
                    echo 'Inventory runs out at position ' . $shortageIndex . ' (after target SO).<br/>';
                    echo 'Since shortage occurs after target SO, this part should NOT be shown.';
                    echo '</div>';
                    echo '<div class="decision hide">';
                    echo '❌ DO NOT SHOW - Sufficient inventory for this sales order';
                    echo '</div>';
                }
            }
        }
        
        // Display allocation table
        echo '<h2>📅 Chronological Allocation Details</h2>';
        echo '<table>';
        echo '<thead><tr>';
        echo '<th>Pos</th>';
        echo '<th>Job ID</th>';
        echo '<th>Sales Order</th>';
        echo '<th>Required Date</th>';
        echo '<th>Allocation</th>';
        echo '<th>Balance Before</th>';
        echo '<th>Balance After</th>';
        echo '<th>Status</th>';
        echo '</tr></thead>';
        echo '<tbody>';
        
        foreach ($allocations as $allocation) {
            $rowClass = '';
            if (isset($allocation['is_target_first']) && $allocation['is_target_first']) {
                $rowClass = 'highlight-target';
            } elseif (isset($allocation['is_shortage']) && $allocation['is_shortage'] && $allocation['index'] == $shortageIndex) {
                $rowClass = 'highlight-shortage';
            }
            
            echo '<tr class="' . $rowClass . '">';
            echo '<td>' . $allocation['index'] . '</td>';
            echo '<td>' . htmlspecialchars($allocation['jmmJobID']) . '</td>';
            
            // Sales Order / Project column
            if (isset($allocation['TargetSalesOrderID'])) {
                echo '<td><strong>SO: ' . htmlspecialchars($allocation['TargetSalesOrderID']) . '</strong><br/>';
                echo '<small>Project: ' . htmlspecialchars($allocation['jmpProjectID']) . '</small></td>';
            } elseif (isset($allocation['jmpProjectID'])) {
                echo '<td><em>Project: ' . htmlspecialchars($allocation['jmpProjectID']) . '</em></td>';
            } else {
                echo '<td>N/A</td>';
            }
            
            echo '<td>' . htmlspecialchars($allocation['jmmRequiredDate_formatted']) . '</td>';
            echo '<td>' . number_format(floatval($allocation['JobAllocation']), 2) . '</td>';
            echo '<td class="' . ($allocation['balance_before'] >= 0 ? 'positive' : 'negative') . '">' . number_format($allocation['balance_before'], 2) . '</td>';
            echo '<td class="' . ($allocation['balance_after'] >= 0 ? 'positive' : 'negative') . '">' . number_format($allocation['balance_after'], 2) . '</td>';
            
            echo '<td>';
            if (isset($allocation['is_target_first']) && $allocation['is_target_first']) {
                echo '🎯 <strong>Target SO First</strong>';
            }
            if ($allocation['index'] == $shortageIndex) {
                echo ' ⚠️ <strong>Shortage Begins</strong>';
            }
            if ($allocation['is_shortage'] && $allocation['index'] != $shortageIndex) {
                echo ' ❌ Shortage';
            }
            if (!$allocation['is_shortage']) {
                echo ' ✓ Covered';
            }
            echo '</td>';
            
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        
        // Legend
        echo '<div class="info-box">';
        echo '<strong>Legend:</strong><br/>';
        echo '🟨 <strong>Yellow highlight:</strong> First allocation for target sales order<br/>';
        echo '🟥 <strong>Red highlight:</strong> First allocation where shortage occurs<br/>';
        echo '✓ <strong>Covered:</strong> Inventory sufficient for this allocation<br/>';
        echo '❌ <strong>Shortage:</strong> Inventory insufficient (negative balance)<br/>';
        echo '</div>';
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
