<?php
// Debug script to check PO status
// Usage: check-po-status.php?ordernumber=YOUR_ORDER_NUMBER

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/M1ApiService.php';

// Get order number from URL
$orderNumber = $_GET['ordernumber'] ?? null;

if (!$orderNumber) {
    die('Please provide an order number: check-po-status.php?ordernumber=YOUR_ORDER_NUMBER');
}

// Get sales order info
$conn = Database::getConnection('secondary');
$tsql = "SELECT ompSalesOrderID, ompProjectID, ompCustomerOrganizationID 
         FROM SalesOrders 
         WHERE ompCustomerPO = ?";
$stmt = sqlsrv_query($conn, $tsql, [$orderNumber]);

if ($stmt === false) {
    die('Error fetching sales order: ' . print_r(sqlsrv_errors(), true));
}

$salesOrder = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$salesOrder) {
    die('No sales order found for order number: ' . htmlspecialchars($orderNumber));
}

$projectId = $salesOrder['ompProjectID'];
$salesOrderId = $salesOrder['ompSalesOrderID'];

// Initialize API service
$apiService = new M1ApiService();

// Get data
$allPOs = $apiService->getPO($projectId);
$allPOLines = $apiService->getPurchaseOrder($projectId);
$openPOLines = $apiService->getOpenPurchaseOrderLines($projectId);

// Get Parts Awaiting Purchase (from PartsNeedingPO view)
$partsNeedingPO = [];
try {
    $tsql = "SELECT * FROM PartsNeedingPO WHERE ompSalesOrderID = ?";
    $stmt = sqlsrv_query($conn, $tsql, [$salesOrderId]);
    if ($stmt !== false) {
        while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $partsNeedingPO[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Error getting PartsNeedingPO: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PO Status Debug - <?php echo htmlspecialchars($orderNumber); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .debug-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #f8f9fa;
        }
        .json-output {
            background: #fff;
            padding: 1rem;
            border-radius: 4px;
            max-height: 400px;
            overflow-y: auto;
            font-family: monospace;
            font-size: 0.85rem;
        }
        table {
            font-size: 0.9rem;
        }
        .badge-open {
            background-color: #28a745;
        }
        .badge-closed {
            background-color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container mt-4 mb-5">
        <h1 class="mb-4">PO Status Debug Tool</h1>
        
        <div class="alert alert-info">
            <h5>Sales Order Information</h5>
            <ul class="mb-0">
                <li><strong>Order Number:</strong> <?php echo htmlspecialchars($orderNumber); ?></li>
                <li><strong>Sales Order ID:</strong> <?php echo htmlspecialchars($salesOrderId); ?></li>
                <li><strong>Project ID:</strong> <?php echo htmlspecialchars($projectId); ?></li>
                <li><strong>Customer:</strong> <?php echo htmlspecialchars($salesOrder['ompCustomerOrganizationID']); ?></li>
            </ul>
        </div>

        <!-- Summary Counts -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-primary"><?php echo count($allPOs); ?></h3>
                        <p class="mb-0">Open POs (pmpClosed=0)</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-warning"><?php echo count($allPOLines); ?></h3>
                        <p class="mb-0">All PO Lines</p>
                        <small class="text-muted">(pmlReceivedComplete=0)</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-success"><?php echo count($openPOLines); ?></h3>
                        <p class="mb-0">Filtered Open PO Lines</p>
                        <small class="text-muted">(From open POs only)</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-danger"><?php echo count($partsNeedingPO); ?></h3>
                        <p class="mb-0">Parts Awaiting Purchase</p>
                        <small class="text-muted">(From PartsNeedingPO view)</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Parts Awaiting Purchase Detail -->
        <div class="debug-section">
            <h3>1. Parts Awaiting Purchase</h3>
            <p class="text-muted">Parts from the PartsNeedingPO view for this sales order</p>
            
            <?php if (empty($partsNeedingPO)): ?>
                <div class="alert alert-success">No parts are awaiting purchase for this sales order.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Job ID</th>
                                <th>Part ID</th>
                                <th>Description</th>
                                <th class="text-end">Qty To Order</th>
                                <th class="text-end">On Hand</th>
                                <th class="text-end">Total Allocations</th>
                                <th>Required Date</th>
                                <th>Sales Order</th>
                                <th>Project</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($partsNeedingPO as $part): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($part['jmmJobID'] ?? 'N/A'); ?></strong></td>
                                    <td><strong><?php echo htmlspecialchars($part['jmmPartID'] ?? 'N/A'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($part['jmmPartShortDescription'] ?? 'N/A'); ?></td>
                                    <td class="text-end"><?php echo isset($part['QtyToOrder']) ? number_format($part['QtyToOrder'], 5) : 'N/A'; ?></td>
                                    <td class="text-end"><?php echo isset($part['imrQuantityOnHand']) ? number_format($part['imrQuantityOnHand'], 5) : 'N/A'; ?></td>
                                    <td class="text-end"><?php echo isset($part['TotalAllocations']) ? number_format($part['TotalAllocations'], 5) : 'N/A'; ?></td>
                                    <td>
                                        <?php 
                                        if (isset($part['jmmRequiredDate'])) {
                                            if (is_object($part['jmmRequiredDate']) && method_exists($part['jmmRequiredDate'], 'format')) {
                                                echo htmlspecialchars($part['jmmRequiredDate']->format('Y-m-d'));
                                            } else {
                                                echo htmlspecialchars($part['jmmRequiredDate']);
                                            }
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($part['ompSalesOrderID'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($part['ompProjectID'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Open POs Detail -->
        <div class="debug-section">
            <h3>2. Open Purchase Orders (pmpClosed = 0)</h3>
            <p class="text-muted">These are POs that are NOT closed for this project</p>
            
            <?php if (empty($allPOs)): ?>
                <div class="alert alert-warning">No open POs found for this project.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>PO ID</th>
                                <th>Vendor</th>
                                <th>Created Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allPOs as $po): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($po['pmpPurchaseOrderID'] ?? 'N/A'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($po['pmpVendorOrganizationID'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($po['pmpPurchaseOrderDate'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge badge-open">Open</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- All PO Lines -->
        <div class="debug-section">
            <h3>3. All PO Lines (pmlReceivedComplete = 0)</h3>
            <p class="text-muted">All incomplete PO lines for this project, regardless of PO status</p>
            
            <?php if (empty($allPOLines)): ?>
                <div class="alert alert-warning">No incomplete PO lines found.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>PO ID</th>
                                <th>Line #</th>
                                <th>Part ID</th>
                                <th>Qty Ordered</th>
                                <th>Qty Received</th>
                                <th>Due Date</th>
                                <th>PO Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $openPOIds = array_column($allPOs, 'pmpPurchaseOrderID');
                            foreach ($allPOLines as $line): 
                                $isFromOpenPO = in_array($line['pmlPurchaseOrderID'], $openPOIds);
                                $isOutplant = ($line['pmlPartID'] === 'OUTPLANT');
                                $shouldBeExcluded = !$isFromOpenPO || $isOutplant;
                            ?>
                                <tr class="<?php echo $shouldBeExcluded ? 'table-danger' : ''; ?>">
                                    <td><strong><?php echo htmlspecialchars($line['pmlPurchaseOrderID'] ?? 'N/A'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($line['pmlPurchaseOrderLineID'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($line['pmlPartID'] ?? 'N/A'); ?>
                                        <?php if ($isOutplant): ?>
                                            <span class="badge bg-warning text-dark">OUTPLANT</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($line['pmlPurchaseQuantity'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($line['pmlPurchaseQuantityReceived'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($line['pmlDueDate'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if (!$isFromOpenPO): ?>
                                            <span class="badge badge-closed">From Closed PO ❌</span>
                                        <?php elseif ($isOutplant): ?>
                                            <span class="badge bg-warning text-dark">OUTPLANT (Excluded) ❌</span>
                                        <?php else: ?>
                                            <span class="badge badge-open">From Open PO</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="alert alert-info mt-3">
                    <strong>Legend:</strong> 
                    <span class="badge badge-open">Green rows</span> = Lines from open POs (will be counted) | 
                    <span class="badge badge-closed">Red rows (Closed PO)</span> = From closed POs (excluded) | 
                    <span class="badge bg-warning text-dark">Red rows (OUTPLANT)</span> = OUTPLANT parts (excluded because reasons)
                </div>
            <?php endif; ?>
        </div>

        <!-- Filtered Open PO Lines -->
        <div class="debug-section">
            <h3>4. Filtered Results (Only Lines from Open POs)</h3>
            <p class="text-muted">This is what should be counted for "Parts Awaiting Delivery"</p>
            
            <?php if (empty($openPOLines)): ?>
                <div class="alert alert-success">
                    <strong>✓ Correct!</strong> No parts awaiting delivery from open POs.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-success">
                            <tr>
                                <th>PO ID</th>
                                <th>Line #</th>
                                <th>Part ID</th>
                                <th>Qty Ordered</th>
                                <th>Qty Received</th>
                                <th>Due Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($openPOLines as $line): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($line['pmlPurchaseOrderID'] ?? 'N/A'); ?></strong></td>
                                    <td><?php echo htmlspecialchars($line['pmlPurchaseOrderLineID'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($line['pmlPartID'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($line['pmlPurchaseQuantity'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($line['pmlPurchaseQuantityReceived'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($line['pmlDueDate'] ?? 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Raw JSON Data (collapsible) -->
        <div class="debug-section">
            <h3>5. Raw JSON Data</h3>
            <div class="accordion" id="jsonAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#jsonPOs">
                            Open POs JSON
                        </button>
                    </h2>
                    <div id="jsonPOs" class="accordion-collapse collapse" data-bs-parent="#jsonAccordion">
                        <div class="accordion-body">
                            <pre class="json-output"><?php echo json_encode($allPOs, JSON_PRETTY_PRINT); ?></pre>
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#jsonPOLines">
                            All PO Lines JSON
                        </button>
                    </h2>
                    <div id="jsonPOLines" class="accordion-collapse collapse" data-bs-parent="#jsonAccordion">
                        <div class="accordion-body">
                            <pre class="json-output"><?php echo json_encode($allPOLines, JSON_PRETTY_PRINT); ?></pre>
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#jsonFiltered">
                            Filtered Open PO Lines JSON
                        </button>
                    </h2>
                    <div id="jsonFiltered" class="accordion-collapse collapse" data-bs-parent="#jsonAccordion">
                        <div class="accordion-body">
                            <pre class="json-output"><?php echo json_encode($openPOLines, JSON_PRETTY_PRINT); ?></pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-secondary">
            <strong>What to check:</strong>
            <ol class="mb-0">
                <li><strong>Section 1 (Parts Awaiting Purchase):</strong> Shows parts from the PartsNeedingPO view - this is what counts for "Parts Awaiting Purchase" metric</li>
                <li><strong>Section 2:</strong> If "Open POs" count is 0, then all POs for this project are closed (pmpClosed = 1)</li>
                <li><strong>Section 3:</strong> If "All PO Lines" shows red rows, those are either from closed POs or OUTPLANT parts and should NOT be counted</li>
                <li><strong>Section 4:</strong> The "Filtered Results" should match what you expect to see in "Parts Awaiting Delivery"</li>
                <li>Check the PO IDs in section 3 - if they appear in red, verify in your ERP that those POs are actually closed</li>
                <li>Any OUTPLANT parts will be highlighted with a yellow badge and excluded from the count</li>
            </ol>
        </div>

        <div class="mt-4">
            <a href="../viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($orderNumber); ?>" class="btn btn-primary">
                Back to Order Summary
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
