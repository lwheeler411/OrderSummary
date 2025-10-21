<?php
// Debug test script
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/OrderModel.php';

echo "<h1>OrderSummary Debug Test</h1>";
echo "<hr>";

// Test 1: Check if database connection works
echo "<h2>Test 1: Database Connection</h2>";
try {
    $conn = Database::getConnection('primary');
    echo "✅ Database connection successful<br>";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
}

// Test 2: Check if a specific order exists
echo "<hr><h2>Test 2: Check Specific Order</h2>";
echo "Enter order number to test: ";
$testOrder = isset($_GET['order']) ? $_GET['order'] : 'xyz';
echo "<strong>{$testOrder}</strong><br>";

$orderModel = new OrderModel();
$order = $orderModel->getOrderByNumber($testOrder);

if ($order) {
    echo "✅ Order found in database<br>";
    echo "<pre>";
    echo "Order Number: " . htmlspecialchars($order['ordernumber']) . "\n";
    echo "M1 Sales Order ID: " . htmlspecialchars($order['ompSalesOrderID'] ?? 'NULL') . "\n";
    echo "Has M1 Data: " . (empty($order['ompSalesOrderID']) ? 'NO' : 'YES') . "\n";
    echo "M1 Status (uompSalesOrderStatus): " . htmlspecialchars($order['uompSalesOrderStatus'] ?? 'NULL') . "\n";
    echo "Internal Status (overallorderstatus): " . htmlspecialchars($order['overallorderstatus'] ?? 'NULL') . "\n";
    echo "</pre>";
} else {
    echo "❌ Order NOT found<br>";
}

// Test 3: Check adjacent orders
echo "<hr><h2>Test 3: Adjacent Orders Navigation</h2>";
if ($order) {
    $adjacent = $orderModel->getAdjacentOrders($testOrder, $order['earliest_contract_date'] ?? null);
    echo "<pre>";
    echo "Previous Order: " . ($adjacent['prev'] ?? 'NULL') . "\n";
    echo "Next Order: " . ($adjacent['next'] ?? 'NULL') . "\n";
    echo "</pre>";
    
    if ($adjacent['prev'] === null && $adjacent['next'] === null) {
        echo "⚠️ No adjacent orders found - check error log<br>";
    } else {
        echo "✅ Adjacent orders found<br>";
    }
}

// Test 4: Check all orders list
echo "<hr><h2>Test 4: All Orders List (First 5)</h2>";
$ordersList = $orderModel->getOpenOrdersPaginated(1, 5);
echo "Total orders: " . $ordersList['total'] . "<br>";
echo "Orders on this page: " . count($ordersList['orders']) . "<br><br>";

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Order#</th><th>Has M1?</th><th>M1 Status</th><th>Internal Status</th></tr>";
foreach ($ordersList['orders'] as $o) {
    $hasM1 = empty($o['ompSalesOrderID']) ? 'NO' : 'YES';
    $m1Status = htmlspecialchars($o['uompSalesOrderStatus'] ?? '-');
    $internalStatus = htmlspecialchars($o['overallorderstatus'] ?? '-');
    echo "<tr>";
    echo "<td>" . htmlspecialchars($o['ordernumber']) . "</td>";
    echo "<td>" . $hasM1 . "</td>";
    echo "<td>" . $m1Status . "</td>";
    echo "<td>" . $internalStatus . "</td>";
    echo "</tr>";
}
echo "</table>";

// Test 5: Check error log
echo "<hr><h2>Test 5: Recent Error Log Entries</h2>";
$logFiles = glob(__DIR__ . '/../logs/error_*.log');
if ($logFiles) {
    $latestLog = end($logFiles);
    echo "Latest log file: " . basename($latestLog) . "<br>";
    $logContent = file_get_contents($latestLog);
    $lines = explode("\n", $logContent);
    $recentLines = array_slice($lines, -20);
    echo "<pre>";
    echo htmlspecialchars(implode("\n", $recentLines));
    echo "</pre>";
} else {
    echo "No log files found<br>";
}

echo "<hr>";
echo "<p><a href='?order={$testOrder}'>Refresh</a> | ";
echo "<a href='?order=xyz'>Test order 'xyz'</a></p>";
?>
