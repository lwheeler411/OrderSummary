<?php
// /debug/check-sales-order-mapping.php
// Check the relationship between Order Number, Customer PO, and Sales Order ID

require_once __DIR__ . '/../config/database.php';

$orderNumber = $_GET['ordernumber'] ?? null;

if (!$orderNumber) {
    die('Usage: check-sales-order-mapping.php?ordernumber=ORDER_NUMBER');
}

$conn = Database::getConnection('secondary');

// Get all the different IDs associated with this order
$tsql = "SELECT 
            ompCustomerPO,
            ompSalesOrderID,
            ompProjectID,
            ompCustomerOrganizationID,
            prpShortDescription as ProjectName
         FROM SalesOrders
         LEFT JOIN Projects ON ompProjectID = prpProjectID
         WHERE ompCustomerPO = ?";

$stmt = sqlsrv_query($conn, $tsql, [$orderNumber]);

if ($stmt === false) {
    die('Query failed: ' . print_r(sqlsrv_errors(), true));
}

$salesOrder = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$salesOrder) {
    die('No sales order found for order number: ' . htmlspecialchars($orderNumber));
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Sales Order ID Mapping</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        .info-box { background: #e7f3ff; border-left: 4px solid #007bff; padding: 15px; margin: 20px 0; }
        .warning-box { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #343a40; color: white; padding: 12px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #dee2e6; }
        .label { font-weight: bold; color: #555; width: 250px; }
        .value { font-family: 'Courier New', monospace; font-size: 16px; color: #007bff; }
        .highlight { background: #ffeb3b; font-weight: bold; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Sales Order ID Mapping</h1>
        
        <div class="info-box">
            <strong>Understanding the IDs:</strong> M1 ERP has different identifiers for orders. The <code>ompCustomerPO</code> is what you see in the Order Summary app, but the database uses <code>ompSalesOrderID</code> internally for linking to jobs.
        </div>
        
        <table>
            <tr>
                <td class="label">Order Number (Customer PO):</td>
                <td class="value"><?php echo htmlspecialchars($salesOrder['ompCustomerPO']); ?></td>
            </tr>
            <tr class="highlight">
                <td class="label">⚠️ Actual Sales Order ID:</td>
                <td class="value"><?php echo htmlspecialchars($salesOrder['ompSalesOrderID']); ?></td>
            </tr>
            <tr>
                <td class="label">Project ID:</td>
                <td class="value"><?php echo htmlspecialchars($salesOrder['ompProjectID']); ?></td>
            </tr>
            <tr>
                <td class="label">Project Name:</td>
                <td class="value"><?php echo htmlspecialchars($salesOrder['ProjectName']); ?></td>
            </tr>
            <tr>
                <td class="label">Customer Organization ID:</td>
                <td class="value"><?php echo htmlspecialchars($salesOrder['ompCustomerOrganizationID']); ?></td>
            </tr>
        </table>
        
        <div class="warning-box">
            <strong>⚠️ Important:</strong> When using the cumulative allocation debug tool, you should use the <strong>Sales Order ID</strong> (<?php echo htmlspecialchars($salesOrder['ompSalesOrderID']); ?>), NOT the Customer PO (<?php echo htmlspecialchars($salesOrder['ompCustomerPO']); ?>).
        </div>
        
        <h2>Jobs for This Sales Order</h2>
        <?php
        $tsql = "SELECT 
                    omjJobID,
                    jmpPartID,
                    jmpShortDescription,
                    jmpScheduledDueDate
                FROM SalesOrderJobLinks
                LEFT JOIN Jobs ON omjJobID = jmpJobID
                WHERE omjSalesOrderID = ?
                ORDER BY omjJobID";
        
        $stmt = sqlsrv_query($conn, $tsql, [$salesOrder['ompSalesOrderID']]);
        
        if ($stmt !== false) {
            echo '<table>';
            echo '<thead><tr><th>Job ID</th><th>Part ID</th><th>Description</th><th>Due Date</th></tr></thead>';
            echo '<tbody>';
            
            $jobCount = 0;
            while ($job = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                $jobCount++;
                $dueDate = 'N/A';
                if ($job['jmpScheduledDueDate']) {
                    if (is_object($job['jmpScheduledDueDate'])) {
                        $dueDate = $job['jmpScheduledDueDate']->format('Y-m-d');
                    } else {
                        $dueDate = $job['jmpScheduledDueDate'];
                    }
                }
                
                echo '<tr>';
                echo '<td>' . htmlspecialchars($job['omjJobID']) . '</td>';
                echo '<td>' . htmlspecialchars($job['jmpPartID']) . '</td>';
                echo '<td>' . htmlspecialchars($job['jmpShortDescription']) . '</td>';
                echo '<td>' . htmlspecialchars($dueDate) . '</td>';
                echo '</tr>';
            }
            
            echo '</tbody>';
            echo '</table>';
            
            echo '<p>Total jobs: ' . $jobCount . '</p>';
        }
        ?>
        
        <h2>Correct Debug URLs</h2>
        <div class="info-box">
            <p><strong>Cumulative Allocation Test:</strong></p>
            <code>test-cumulative-allocation.php?part=MS51957-13&so=<?php echo htmlspecialchars($salesOrder['ompSalesOrderID']); ?></code>
            
            <p style="margin-top: 15px;"><strong>Full URL:</strong></p>
            <a href="test-cumulative-allocation.php?part=MS51957-13&so=<?php echo htmlspecialchars($salesOrder['ompSalesOrderID']); ?>">
                Click here to test MS51957-13 for this sales order
            </a>
        </div>
        
        <hr style="margin: 30px 0;">
        
        <a href="check-po-status.php?ordernumber=<?php echo htmlspecialchars($orderNumber); ?>" style="display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;">
            Back to PO Status
        </a>
        
        <a href="../viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($orderNumber); ?>" style="display: inline-block; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px; margin-left: 10px;">
            Back to Order Summary
        </a>
    </div>
</body>
</html>
