<?php
// /debug/check-part-allocations.php
// Show all sales orders that have allocations for a specific part

require_once __DIR__ . '/../config/database.php';

$partId = $_GET['part'] ?? null;

if (!$partId) {
    die('Usage: check-part-allocations.php?part=PART_ID');
}

$conn = Database::getConnection('secondary');

// Get all allocations for this part across ALL sales orders
$tsql = "SELECT 
            jmm.jmmJobID,
            jmm.jmmPartID,
            jmm.jmmRequiredDate,
            jmm.jmmEstimatedQuantity,
            jmm.jmmReceivedComplete,
            omp.ompSalesOrderID,
            omp.ompCustomerPO,
            omp.ompProjectID,
            imr.imrQuantityOnHand,
            imr.imrQuantityOnOrderPurchases,
            imr.imrQuantityToInspect
        FROM JobMaterials jmm
        INNER JOIN Jobs jmp ON jmm.jmmJobID = jmp.jmpJobID
        INNER JOIN SalesOrders omp ON jmp.jmpProjectID = omp.ompProjectID
        LEFT JOIN PartRevisions imr ON jmm.jmmPartID = imr.imrPartID 
            AND jmm.jmmPartRevisionID = imr.imrPartRevisionID
        WHERE jmm.jmmPartID = ?
            AND jmm.jmmReceivedComplete = 0
            AND jmm.jmmPartID NOT LIKE 'MISC%'
            AND jmm.jmmEstimatedQuantity > 0
        ORDER BY jmm.jmmRequiredDate ASC, jmm.jmmJobID ASC";

$stmt = sqlsrv_query($conn, $tsql, [$partId]);

if ($stmt === false) {
    die('Query failed: ' . print_r(sqlsrv_errors(), true));
}

$allocations = [];
$salesOrders = [];
$onHandQty = 0;
$onOrderQty = 0;
$toInspectQty = 0;

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    // Format date
    if ($row['jmmRequiredDate'] instanceof DateTime) {
        $row['jmmRequiredDate_formatted'] = $row['jmmRequiredDate']->format('Y-m-d');
    } else {
        $row['jmmRequiredDate_formatted'] = 'N/A';
    }
    
    $allocations[] = $row;
    
    // Track unique sales orders
    if (!isset($salesOrders[$row['ompSalesOrderID']])) {
        $salesOrders[$row['ompSalesOrderID']] = [
            'ompSalesOrderID' => $row['ompSalesOrderID'],
            'ompCustomerPO' => $row['ompCustomerPO'],
            'ompProjectID' => $row['ompProjectID'],
            'totalAllocation' => 0,
            'jobCount' => 0
        ];
    }
    
    $salesOrders[$row['ompSalesOrderID']]['totalAllocation'] += floatval($row['jmmEstimatedQuantity']);
    $salesOrders[$row['ompSalesOrderID']]['jobCount']++;
    
    // Get inventory (same for all rows)
    if ($onHandQty == 0) {
        $onHandQty = floatval($row['imrQuantityOnHand'] ?? 0);
        $onOrderQty = floatval($row['imrQuantityOnOrderPurchases'] ?? 0);
        $toInspectQty = floatval($row['imrQuantityToInspect'] ?? 0);
    }
}

$availableInventory = $onHandQty + $onOrderQty + $toInspectQty;
$totalAllocated = array_sum(array_column($allocations, 'jmmEstimatedQuantity'));

?>
<!DOCTYPE html>
<html>
<head>
    <title>Part Allocations - <?php echo htmlspecialchars($partId); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1400px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; border-bottom: 2px solid #dee2e6; padding-bottom: 8px; }
        .info-box { background: #e7f3ff; border-left: 4px solid #007bff; padding: 15px; margin: 20px 0; }
        .warning-box { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
        .success-box { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        th { background: #343a40; color: white; padding: 12px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #dee2e6; }
        tr:hover { background: #f8f9fa; }
        .metric { display: inline-block; margin: 10px 20px 10px 0; padding: 15px 25px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #007bff; }
        .metric-label { font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px; }
        .metric-value { font-size: 28px; font-weight: bold; color: #333; }
        .positive { color: #28a745; }
        .negative { color: #dc3545; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: 'Courier New', monospace; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📦 Part Allocation Analysis</h1>
        
        <div class="info-box">
            <strong>Part ID:</strong> <?php echo htmlspecialchars($partId); ?>
        </div>
        
        <?php if (empty($allocations)): ?>
            <div class="warning-box">
                <strong>⚠️ No Allocations Found</strong><br>
                This part has no active allocations across any sales orders, or all materials have been received complete.
            </div>
        <?php else: ?>
            
            <h2>📊 Inventory Summary</h2>
            
            <div class="metric">
                <div class="metric-label">On Hand</div>
                <div class="metric-value"><?php echo number_format($onHandQty, 2); ?></div>
            </div>
            
            <div class="metric">
                <div class="metric-label">On Order</div>
                <div class="metric-value"><?php echo number_format($onOrderQty, 2); ?></div>
            </div>
            
            <div class="metric">
                <div class="metric-label">To Inspect</div>
                <div class="metric-value"><?php echo number_format($toInspectQty, 2); ?></div>
            </div>
            
            <div class="metric" style="border-left-color: #28a745;">
                <div class="metric-label">Total Available</div>
                <div class="metric-value"><?php echo number_format($availableInventory, 2); ?></div>
            </div>
            
            <div class="metric" style="border-left-color: <?php echo ($availableInventory >= $totalAllocated) ? '#28a745' : '#dc3545'; ?>;">
                <div class="metric-label">Total Allocated</div>
                <div class="metric-value"><?php echo number_format($totalAllocated, 2); ?></div>
            </div>
            
            <div class="metric" style="border-left-color: <?php echo ($availableInventory >= $totalAllocated) ? '#28a745' : '#dc3545'; ?>;">
                <div class="metric-label">Final Balance</div>
                <div class="metric-value <?php echo ($availableInventory - $totalAllocated >= 0) ? 'positive' : 'negative'; ?>">
                    <?php echo number_format($availableInventory - $totalAllocated, 2); ?>
                </div>
            </div>
            
            <?php if ($availableInventory >= $totalAllocated): ?>
                <div class="success-box">
                    ✅ <strong>Sufficient Inventory:</strong> All allocations can be covered with current/incoming inventory. No sales orders should show this part as "awaiting purchase."
                </div>
            <?php else: ?>
                <div class="warning-box">
                    ⚠️ <strong>Inventory Shortage:</strong> Total allocations (<?php echo number_format($totalAllocated, 2); ?>) exceed available inventory (<?php echo number_format($availableInventory, 2); ?>). Some sales orders will need to purchase this part.
                </div>
            <?php endif; ?>
            
            <h2>🎯 Sales Orders with Allocations</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Sales Order ID</th>
                        <th>Customer PO</th>
                        <th>Project ID</th>
                        <th>Jobs</th>
                        <th class="text-end">Total Allocation</th>
                        <th>View Order</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($salesOrders as $so): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($so['ompSalesOrderID']); ?></strong></td>
                            <td><?php echo htmlspecialchars($so['ompCustomerPO']); ?></td>
                            <td><?php echo htmlspecialchars($so['ompProjectID']); ?></td>
                            <td><?php echo $so['jobCount']; ?></td>
                            <td style="text-align: right;"><strong><?php echo number_format($so['totalAllocation'], 2); ?></strong></td>
                            <td>
                                <a href="../viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($so['ompCustomerPO']); ?>">
                                    View Order
                                </a>
                                |
                                <a href="test-cumulative-allocation.php?part=<?php echo htmlspecialchars($partId); ?>&so=<?php echo htmlspecialchars($so['ompSalesOrderID']); ?>">
                                    Test Logic
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <h2>📅 All Allocations (Chronological Order)</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Job ID</th>
                        <th>Sales Order ID</th>
                        <th>Customer PO</th>
                        <th>Required Date</th>
                        <th class="text-end">Quantity</th>
                        <th>Received Complete</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allocations as $alloc): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($alloc['jmmJobID']); ?></td>
                            <td><strong><?php echo htmlspecialchars($alloc['ompSalesOrderID']); ?></strong></td>
                            <td><?php echo htmlspecialchars($alloc['ompCustomerPO']); ?></td>
                            <td><?php echo htmlspecialchars($alloc['jmmRequiredDate_formatted']); ?></td>
                            <td style="text-align: right;"><?php echo number_format(floatval($alloc['jmmEstimatedQuantity']), 2); ?></td>
                            <td><?php echo $alloc['jmmReceivedComplete'] ? 'Yes' : 'No'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="info-box">
                <strong>💡 How to Use This Information:</strong>
                <ul>
                    <li>The <strong>Sales Orders with Allocations</strong> table shows which orders need this part</li>
                    <li>Click <strong>"View Order"</strong> to see the order in the main app (uses Customer PO)</li>
                    <li>Click <strong>"Test Logic"</strong> to see the cumulative allocation logic for that specific order</li>
                    <li>The <strong>All Allocations</strong> table shows the chronological order that will be used to determine which SOs show "parts awaiting purchase"</li>
                </ul>
            </div>
            
        <?php endif; ?>
        
        <hr style="margin: 30px 0;">
        
        <a href="test-cumulative-allocation.php?part=<?php echo htmlspecialchars($partId); ?>" style="display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;">
            Test Cumulative Logic (No SO Filter)
        </a>
    </div>
</body>
</html>
