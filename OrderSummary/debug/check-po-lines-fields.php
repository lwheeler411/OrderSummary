<?php
// /debug/check-po-lines-fields.php
// Debug script to check what fields are actually returned from PurchaseOrderLines API

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/M1ApiService.php';

// Check if we have a project ID
if (!isset($_GET['project'])) {
    die("Usage: check-po-lines-fields.php?project=PROJECT_ID");
}

$projectId = $_GET['project'];

echo "<h1>Purchase Order Lines API Field Check</h1>";
echo "<p>Project ID: " . htmlspecialchars($projectId) . "</p>";

try {
    $apiService = new M1ApiService();
    
    // Get raw PO lines data
    $poLines = $apiService->getPurchaseOrder($projectId);
    
    if (empty($poLines)) {
        echo "<p style='color: red;'>No purchase order lines found for this project.</p>";
        exit;
    }
    
    echo "<h2>Found " . count($poLines) . " purchase order line(s)</h2>";
    
    // Show the first record's fields
    echo "<h3>Fields in First Record:</h3>";
    echo "<pre>";
    print_r(array_keys($poLines[0]));
    echo "</pre>";
    
    // Show full first record
    echo "<h3>Full First Record Data:</h3>";
    echo "<pre>";
    print_r($poLines[0]);
    echo "</pre>";
    
    // Check for expected fields
    $expectedFields = [
        'pmlPurchaseOrderID',
        'pmlPurchaseOrderLineNumber',
        'pmlPartID',
        'pmlQuantityOrdered',
        'pmlQuantityReceived',
        'pmlDueDate',
        'pmlReceivedComplete'
    ];
    
    echo "<h3>Expected Field Check:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field Name</th><th>Exists?</th><th>Sample Value</th></tr>";
    
    foreach ($expectedFields as $field) {
        $exists = isset($poLines[0][$field]);
        $value = $exists ? $poLines[0][$field] : 'N/A';
        $color = $exists ? 'green' : 'red';
        
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($field) . "</strong></td>";
        echo "<td style='color: $color; font-weight: bold;'>" . ($exists ? 'YES' : 'NO') . "</td>";
        echo "<td>" . htmlspecialchars(var_export($value, true)) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Show all available fields
    echo "<h3>All Available Fields:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Field Name</th><th>Sample Value</th></tr>";
    
    foreach ($poLines[0] as $key => $value) {
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars($key) . "</strong></td>";
        echo "<td>" . htmlspecialchars(substr(var_export($value, true), 0, 100)) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    // Also check open PO lines
    echo "<hr><h2>Open PO Lines (Filtered)</h2>";
    $openLines = $apiService->getOpenPurchaseOrderLines($projectId);
    echo "<p>Found " . count($openLines) . " open PO line(s) after filtering</p>";
    
    if (!empty($openLines)) {
        echo "<h3>Sample Open Line:</h3>";
        echo "<pre>";
        print_r($openLines[0]);
        echo "</pre>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>
