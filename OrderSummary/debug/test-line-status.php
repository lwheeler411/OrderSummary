<?php
// Test script to verify line status update functionality
// Usage: Run this from browser: http://yourserver/OrderSummary/debug/test-line-status.php

require_once __DIR__ . '/../models/JobModel.php';

echo "<h1>Line Status Update Test</h1>";

// Test parameters - CHANGE THESE to match a real sales order in your system
$testSalesOrderId = 'SO-12345'; // Change this
$testLineId = 1; // Change this
$testStatus = 'Test status update at ' . date('Y-m-d H:i:s');

echo "<h2>Test Parameters:</h2>";
echo "<ul>";
echo "<li>Sales Order ID: " . htmlspecialchars($testSalesOrderId) . "</li>";
echo "<li>Line ID: " . htmlspecialchars($testLineId) . "</li>";
echo "<li>Status: " . htmlspecialchars($testStatus) . "</li>";
echo "</ul>";

try {
    $jobModel = new JobModel();
    
    echo "<h2>Testing Update...</h2>";
    $result = $jobModel->updateSalesOrderLineStatus($testSalesOrderId, $testLineId, $testStatus);
    
    if ($result) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; color: #155724;'>";
        echo "✅ <strong>SUCCESS!</strong> Line status updated successfully.";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; color: #721c24;'>";
        echo "❌ <strong>FAILED!</strong> Update returned false.";
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; color: #721c24;'>";
    echo "❌ <strong>ERROR:</strong> " . htmlspecialchars($e->getMessage());
    echo "</div>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<hr>";
echo "<h2>Instructions:</h2>";
echo "<ol>";
echo "<li>Edit this file and change the test parameters at the top to match a real sales order in your system</li>";
echo "<li>Refresh this page to run the test</li>";
echo "<li>Check your M1 database to verify the uomlSalesOrderLineStatus field was updated</li>";
echo "</ol>";
?>
