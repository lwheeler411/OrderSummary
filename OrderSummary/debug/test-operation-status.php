<?php
// Test script to verify operation status update functionality
// Usage: Run this from browser: http://yourserver/OrderSummary/debug/test-operation-status.php

require_once __DIR__ . '/../models/JobModel.php';

echo "<h1>Operation Status Update Test</h1>";

// Test parameters - CHANGE THESE to match a real job operation in your system
$testJobId = 'J001234'; // Change this to a real job ID
$testOperationId = 10; // Change this to a real operation ID
$testStatus = 'Test operation status update at ' . date('Y-m-d H:i:s');

echo "<h2>Test Parameters:</h2>";
echo "<ul>";
echo "<li>Job ID: " . htmlspecialchars($testJobId) . "</li>";
echo "<li>Operation ID: " . htmlspecialchars($testOperationId) . "</li>";
echo "<li>Status: " . htmlspecialchars($testStatus) . "</li>";
echo "</ul>";

try {
    $jobModel = new JobModel();
    
    echo "<h2>Testing Update...</h2>";
    $result = $jobModel->updateJobOperationStatus($testJobId, $testOperationId, $testStatus);
    
    if ($result) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; color: #155724;'>";
        echo "✅ <strong>SUCCESS!</strong> Operation status updated successfully.";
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
echo "<li>Edit this file and change the test parameters at the top to match a real job and operation in your system</li>";
echo "<li>Refresh this page to run the test</li>";
echo "<li>Check your M1 database to verify the jmoProcessLongDescriptionText field was updated</li>";
echo "</ol>";

echo "<h2>SQL Verification Query:</h2>";
echo "<pre>SELECT jmoJobID, jmoJobOperationID, jmoProcessID, jmoProcessLongDescriptionText
FROM JobOperations
WHERE jmoJobID = '" . htmlspecialchars($testJobId) . "' 
  AND jmoJobOperationID = " . htmlspecialchars($testOperationId) . "</pre>";
?>
