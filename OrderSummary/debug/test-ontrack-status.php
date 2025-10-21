<?php
/**
 * Debug/Test page for On Track Status Automation
 * Usage: debug/test-ontrack-status.php?projectId=XXXXX
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/OrderModel.php';

// Get project ID from URL
$projectId = isset($_GET['projectId']) ? $_GET['projectId'] : null;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>On Track Status - Debug Tool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .debug-section { background: white; padding: 20px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .status-badge { padding: 8px 16px; border-radius: 20px; font-weight: bold; }
        .status-green { background-color: #d4edda; color: #155724; }
        .status-yellow { background-color: #fff3cd; color: #856404; }
        pre { background-color: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4"><i class="bi bi-bug"></i> On Track Status - Debug Tool</h1>
        
        <!-- Project ID Input Form -->
        <div class="debug-section">
            <h3>Test Project</h3>
            <form method="get" class="row g-3">
                <div class="col-md-8">
                    <label for="projectId" class="form-label">Enter Project ID (from M1)</label>
                    <input type="text" class="form-control" id="projectId" name="projectId" 
                           value="<?php echo htmlspecialchars($projectId ?? ''); ?>" 
                           placeholder="e.g., 25-0001">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Test Project
                    </button>
                </div>
            </form>
        </div>

        <?php if ($projectId): ?>
            <?php
            try {
                $orderModel = new OrderModel();
                $riskDetails = $orderModel->getOnTrackRiskDetails($projectId);
                
                // Use secondary connection for M1 data
                $conn = Database::getConnection('secondary');
                
                // Get project info from M1
                $projectSql = "SELECT prpShortDescription, prpCustomerPo 
                               FROM projects 
                               WHERE prpProjectID = ?";
                $projectStmt = sqlsrv_query($conn, $projectSql, [$projectId]);
                $projectInfo = $projectStmt ? sqlsrv_fetch_array($projectStmt, SQLSRV_FETCH_ASSOC) : null;
                
                // Debug: Log if project not found
                if (!$projectInfo) {
                    error_log("Debug tool: Project '$projectId' not found. SQL errors: " . print_r(sqlsrv_errors(), true));
                }
            ?>
            
            <!-- Project Info -->
            <div class="debug-section">
                <h3>Project Information</h3>
                <p><strong>Project ID:</strong> <?php echo htmlspecialchars($projectId); ?></p>
                <?php if ($projectInfo): ?>
                    <p><strong>Description:</strong> <?php echo htmlspecialchars($projectInfo['prpShortDescription'] ?? 'N/A'); ?></p>
                    <p><strong>Customer PO:</strong> <?php echo htmlspecialchars($projectInfo['prpCustomerPo'] ?? 'N/A'); ?></p>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Project info not retrieved (but risk queries still worked below)
                    </div>
                <?php endif; ?>
            </div>

            <!-- Automated Status Results -->
            <div class="debug-section">
                <h3>Automated Status Results</h3>
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <h5 class="card-title">Calculated Status</h5>
                                <div class="status-badge <?php echo $riskDetails['status'] == 'green' ? 'status-green' : 'status-yellow'; ?>">
                                    <?php echo $riskDetails['status'] == 'green' ? '✓ ON TRACK' : '⚠ AT RISK'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h5 class="card-title">Late PO Lines</h5>
                                <h2 class="<?php echo $riskDetails['latePOLines'] > 0 ? 'text-warning' : 'text-success'; ?>">
                                    <?php echo $riskDetails['latePOLines']; ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card">
                            <div class="card-body text-center">
                                <h5 class="card-title">Overdue Ops</h5>
                                <h2 class="<?php echo $riskDetails['overdueOps'] > 0 ? 'text-warning' : 'text-success'; ?>">
                                    <?php echo $riskDetails['overdueOps']; ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Risk Details -->
            <?php if ($riskDetails['hasRisks']): ?>
                
                <?php if ($riskDetails['latePOLines'] > 0): ?>
                <!-- Late PO Lines Details -->
                <div class="debug-section">
                    <h3><i class="bi bi-exclamation-triangle text-warning"></i> Late PO Lines Details</h3>
                    <?php
                    $latePOSql = "SELECT 
                                    jmm.jmmPartID,
                                    jmm.jmmQuantityAllocated,
                                    jmm.jmmRequiredDate,
                                    pml.pmlDueDate,
                                    DATEDIFF(day, jmm.jmmRequiredDate, pml.pmlDueDate) as DaysLate,
                                    imr.imrQuantityOnHand,
                                    pml.pmlPurchaseOrderID
                                FROM JobMaterials jmm
                                LEFT OUTER JOIN PurchaseOrderLines pml ON jmm.jmmPartID = pml.pmlPartID
                                LEFT OUTER JOIN PartRevisions imr ON jmm.jmmPartID = imr.imrPartID 
                                    AND jmm.jmmPartRevisionID = imr.imrPartRevisionID
                                LEFT OUTER JOIN JOBS j ON jmm.jmmJobID = j.jmpJobID
                                WHERE jmm.jmmQuantityAllocated > 0
                                  AND jmm.jmmReceivedComplete = 0
                                  AND pml.pmlReceivedComplete = 0
                                  AND pml.pmlDueDate > jmm.jmmRequiredDate
                                  AND imr.imrQuantityOnHand < jmm.jmmQuantityAllocated
                                  AND j.jmpProjectID = ?
                                ORDER BY DaysLate DESC";
                    
                    // Use secondary connection for M1 queries
                    $m1Conn = Database::getConnection('secondary');
                    $latePOStmt = sqlsrv_query($m1Conn, $latePOSql, [$projectId]);
                    
                    if ($latePOStmt):
                    ?>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Part ID</th>
                                    <th>PO Number</th>
                                    <th>Qty Allocated</th>
                                    <th>On Hand</th>
                                    <th>Required Date</th>
                                    <th>PO Due Date</th>
                                    <th>Days Late</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = sqlsrv_fetch_array($latePOStmt, SQLSRV_FETCH_ASSOC)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['jmmPartID']); ?></td>
                                    <td><?php echo htmlspecialchars($row['pmlPurchaseOrderID'] ?? 'N/A'); ?></td>
                                    <td><?php echo $row['jmmQuantityAllocated']; ?></td>
                                    <td><?php echo $row['imrQuantityOnHand']; ?></td>
                                    <td><?php echo $row['jmmRequiredDate'] ? $row['jmmRequiredDate']->format('Y-m-d') : 'N/A'; ?></td>
                                    <td><?php echo $row['pmlDueDate'] ? $row['pmlDueDate']->format('Y-m-d') : 'N/A'; ?></td>
                                    <td><span class="badge bg-warning"><?php echo $row['DaysLate']; ?> days</span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-danger">Query error: <?php echo print_r(sqlsrv_errors(), true); ?></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($riskDetails['overdueOps'] > 0): ?>
                <!-- Overdue Operations Details -->
                <div class="debug-section">
                    <h3><i class="bi bi-exclamation-triangle text-warning"></i> Overdue Operations Details</h3>
                    <?php
                    $overdueOpsSql = "SELECT 
                                        jmo.jmoJobID,
                                        jmo.jmoJobOperationID,
                                        jmo.jmoProcessID,
                                        jmo.jmoDueDate,
                                        DATEDIFF(day, jmo.jmoDueDate, GETDATE()) as DaysOverdue,
                                        j.jmpPartID
                                    FROM JobOperations jmo
                                    LEFT OUTER JOIN jobs j ON jmo.jmoJobID = j.jmpJobID
                                    WHERE jmo.jmoProductionComplete = 0 
                                      AND jmo.jmoDueDate < CAST(GETDATE() AS DATE) 
                                      AND j.jmpClosed = 0 
                                      AND j.jmpProductionComplete = 0 
                                      AND jmo.jmoJobAssemblyID = 0 
                                      AND j.jmpProjectID = ?
                                    ORDER BY DaysOverdue DESC";
                    
                    $overdueOpsStmt = sqlsrv_query($m1Conn, $overdueOpsSql, [$projectId]);
                    
                    if ($overdueOpsStmt):
                    ?>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Job ID</th>
                                    <th>Part ID</th>
                                    <th>Operation ID</th>
                                    <th>Process</th>
                                    <th>Due Date</th>
                                    <th>Days Overdue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = sqlsrv_fetch_array($overdueOpsStmt, SQLSRV_FETCH_ASSOC)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['jmoJobID']); ?></td>
                                    <td><?php echo htmlspecialchars($row['jmpPartID']); ?></td>
                                    <td><?php echo $row['jmoJobOperationID']; ?></td>
                                    <td><?php echo htmlspecialchars($row['jmoProcessID']); ?></td>
                                    <td><?php echo $row['jmoDueDate'] ? $row['jmoDueDate']->format('Y-m-d') : 'N/A'; ?></td>
                                    <td><span class="badge bg-danger"><?php echo $row['DaysOverdue']; ?> days</span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="alert alert-danger">Query error: <?php echo print_r(sqlsrv_errors(), true); ?></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- No Risks Found -->
                <div class="debug-section">
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill"></i> <strong>No risks detected!</strong> This project is on track.
                    </div>
                </div>
            <?php endif; ?>

            <!-- Raw Data Dump -->
            <div class="debug-section">
                <h3>Raw Data</h3>
                <pre><?php print_r($riskDetails); ?></pre>
            </div>

            <?php
            } catch (Exception $e) {
                echo '<div class="debug-section">';
                echo '<div class="alert alert-danger">';
                echo '<i class="bi bi-x-circle"></i> <strong>Error:</strong> ' . htmlspecialchars($e->getMessage());
                echo '</div>';
                echo '</div>';
            }
            ?>
        <?php else: ?>
            <div class="debug-section">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Enter a Project ID above to test the On Track Status automation.
                </div>
            </div>
        <?php endif; ?>

        <!-- Instructions -->
        <div class="debug-section">
            <h3>How to Use This Tool</h3>
            <ol>
                <li>Enter a valid Project ID from M1 (e.g., 25-0001)</li>
                <li>Click "Test Project" to run the automation logic</li>
                <li>Review the calculated status and risk details</li>
                <li>Check the detailed tables to see which specific items are causing risks</li>
            </ol>
            
            <h4 class="mt-4">Understanding Results</h4>
            <ul>
                <li><strong>ON TRACK (Green):</strong> No late materials or overdue operations</li>
                <li><strong>AT RISK (Yellow):</strong> One or more late PO lines OR overdue operations</li>
                <li><strong>Late PO Lines:</strong> Materials with PO delivery date after job required date</li>
                <li><strong>Overdue Ops:</strong> Production operations past their due date</li>
            </ul>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
