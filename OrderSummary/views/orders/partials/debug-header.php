<?php
/**
 * Comprehensive Debug Page for On Track Status
 * Add this to the top of single-enhanced.php temporarily or access directly
 */

// Show what order we're looking at
echo "<!-- DEBUG MODE ACTIVE -->\n";
echo "<div style='position:fixed; top:10px; right:10px; background:yellow; padding:10px; z-index:9999; max-width:400px; font-size:11px; border:2px solid red;'>";
echo "<strong>DEBUG MODE</strong><br>";
echo "Order Number: " . htmlspecialchars($_GET['ordernumber'] ?? 'NOT SET') . "<br>";
echo "Debug Parameter: " . (isset($_GET['debug']) ? 'YES' : 'NO') . "<br>";
echo "<hr>";

if (isset($salesOrderInfo)) {
    echo "<strong>Sales Order Info:</strong><br>";
    echo "Project ID: " . htmlspecialchars($salesOrderInfo['ompProjectID'] ?? 'NULL') . "<br>";
    echo "Sales Order ID: " . htmlspecialchars($salesOrderInfo['ompSalesOrderID'] ?? 'NULL') . "<br>";
} else {
    echo "salesOrderInfo: NOT SET<br>";
}

echo "<hr>";

if (isset($automatedOnTrackStatus)) {
    echo "<strong>Automated Status:</strong> " . $automatedOnTrackStatus . "<br>";
} else {
    echo "<strong>automatedOnTrackStatus:</strong> NOT SET<br>";
}

if (isset($onTrackRiskDetails)) {
    echo "<strong>Risk Details:</strong><br>";
    echo "Status: " . ($onTrackRiskDetails['status'] ?? 'NULL') . "<br>";
    echo "Late PO Lines: " . ($onTrackRiskDetails['latePOLines'] ?? 'NULL') . "<br>";
    echo "Overdue Ops: " . ($onTrackRiskDetails['overdueOps'] ?? 'NULL') . "<br>";
    echo "Has Risks: " . (($onTrackRiskDetails['hasRisks'] ?? false) ? 'YES' : 'NO') . "<br>";
} else {
    echo "<strong>onTrackRiskDetails:</strong> NOT SET<br>";
}

echo "<hr>";

if (isset($order)) {
    echo "<strong>Order Data:</strong><br>";
    echo "Saved ontrack: " . htmlspecialchars($order['ontrack'] ?? 'NULL') . "<br>";
} else {
    echo "order: NOT SET<br>";
}

echo "</div>";
?>
