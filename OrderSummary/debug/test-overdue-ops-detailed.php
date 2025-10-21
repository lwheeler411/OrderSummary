<?php
/**
 * Enhanced Debug Tool for Overdue Operations
 * Shows exactly why operations might not be displaying
 * Usage: debug/test-overdue-ops-detailed.php?projectId=XXXXX
 */

require_once __DIR__ . '/../config/database.php';

// Get project ID from URL
$projectId = isset($_GET['projectId']) ? $_GET['projectId'] : null;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overdue Operations - Detailed Debug</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .debug-section { background: white; padding: 20px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        pre { background-color: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; font-size: 12px; }
        .error { color: red; font-weight: bold; }
        .success { color: green; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">🔍 Overdue Operations - Detailed Debug</h1>
        
        <!-- Project ID Input Form -->
        <div class="debug-section">
            <h3>Test Project</h3>
            <form method="get" class="row g-3">
                <div class="col-md-8">
                    <label for="projectId" class="form-label">Enter Project ID</label>
                    <input type="text" class="form-control" id="projectId" name="projectId" 
                           value="<?php echo htmlspecialchars($projectId ?? ''); ?>" 
                           placeholder="e.g., 25-0001">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Test Project</button>
                </div>
            </form>
        </div>

        <?php if ($projectId): ?>
            <?php
            try {
                // Get secondary connection (M1 database)
                $m1Conn = Database::getConnection('secondary');
                
                echo '<div class="debug-section">';
                echo '<h3>Step 1: Connection Status</h3>';
                if ($m1Conn) {
                    echo '<p class="success">✓ Connected to M1 database successfully</p>';
                } else {
                    echo '<p class="error">✗ Failed to connect to M1 database</p>';
                    throw new Exception('Database connection failed');
                }
                echo '</div>';
                
                // STEP 2: Run the COUNT query (what OrderModel uses)
                echo '<div class="debug-section">';
                echo '<h3>Step 2: COUNT Query (from OrderModel)</h3>';
                
                $countSql = "SELECT COUNT(*) AS OverdueJobOpsCount
                             FROM JobOperations
                             LEFT OUTER JOIN jobs on jmoJobID = jmpJobID
                             WHERE jmoProductionComplete = 0 
                               AND jmoDueDate < CAST(GETDATE() AS DATE) 
                               AND jmpClosed = 0 
                               AND jmpProductionComplete = 0 
                               AND jmoJobAssemblyID = 0 
                               AND jmpProjectID = ?";
                
                $countStmt = sqlsrv_query($m1Conn, $countSql, [$projectId]);
                
                if ($countStmt === false) {
                    echo '<p class="error">✗ COUNT query failed</p>';
                    echo '<pre>' . print_r(sqlsrv_errors(), true) . '</pre>';
                } else {
                    $countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
                    $overdueCount = $countRow['OverdueJobOpsCount'];
                    echo '<p class="success">✓ COUNT query succeeded</p>';
                    echo '<p><strong>Overdue Operations Count: ' . $overdueCount . '</strong></p>';
                }
                echo '</div>';
                
                // STEP 3: Run the DETAILS query (what the debug tool uses)
                echo '<div class="debug-section">';
                echo '<h3>Step 3: DETAILS Query (from test-ontrack-status.php)</h3>';
                
                $detailsSql = "SELECT 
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
                
                $detailsStmt = sqlsrv_query($m1Conn, $detailsSql, [$projectId]);
                
                if ($detailsStmt === false) {
                    echo '<p class="error">✗ DETAILS query failed</p>';
                    echo '<pre>' . print_r(sqlsrv_errors(), true) . '</pre>';
                } else {
                    echo '<p class="success">✓ DETAILS query succeeded</p>';
                    
                    $rows = [];
                    while ($row = sqlsrv_fetch_array($detailsStmt, SQLSRV_FETCH_ASSOC)) {
                        $rows[] = $row;
                    }
                    
                    echo '<p><strong>Rows Returned: ' . count($rows) . '</strong></p>';
                    
                    if (count($rows) > 0) {
                        echo '<table class="table table-striped">';
                        echo '<thead><tr>';
                        echo '<th>Job ID</th>';
                        echo '<th>Part ID</th>';
                        echo '<th>Operation ID</th>';
                        echo '<th>Process</th>';
                        echo '<th>Due Date</th>';
                        echo '<th>Days Overdue</th>';
                        echo '</tr></thead>';
                        echo '<tbody>';
                        
                        foreach ($rows as $row) {
                            echo '<tr>';
                            echo '<td>' . htmlspecialchars($row['jmoJobID']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['jmpPartID']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['jmoJobOperationID']) . '</td>';
                            echo '<td>' . htmlspecialchars($row['jmoProcessID']) . '</td>';
                            echo '<td>' . ($row['jmoDueDate'] ? $row['jmoDueDate']->format('Y-m-d') : 'NULL') . '</td>';
                            echo '<td><span class="badge bg-danger">' . $row['DaysOverdue'] . ' days</span></td>';
                            echo '</tr>';
                        }
                        
                        echo '</tbody>';
                        echo '</table>';
                    } else {
                        echo '<div class="alert alert-warning">No rows returned, but COUNT says there are ' . $overdueCount . ' overdue operations!</div>';
                    }
                }
                echo '</div>';
                
                // STEP 4: Show raw query results
                echo '<div class="debug-section">';
                echo '<h3>Step 4: Raw Data Dump</h3>';
                echo '<pre>';
                print_r($rows);
                echo '</pre>';
                echo '</div>';
                
                // STEP 5: Test without LEFT OUTER JOIN (just JobOperations)
                echo '<div class="debug-section">';
                echo '<h3>Step 5: Simplified Query (JobOperations only)</h3>';
                
                $simpleSql = "SELECT 
                                jmo.jmoJobID,
                                jmo.jmoJobOperationID,
                                jmo.jmoProcessID,
                                jmo.jmoDueDate,
                                jmo.jmoProductionComplete,
                                jmo.jmoJobAssemblyID
                            FROM JobOperations jmo
                            WHERE jmo.jmoJobID IN (
                                SELECT jmpJobID FROM jobs WHERE jmpProjectID = ?
                            )
                            ORDER BY jmo.jmoDueDate DESC";
                
                $simpleStmt = sqlsrv_query($m1Conn, $simpleSql, [$projectId]);
                
                if ($simpleStmt === false) {
                    echo '<p class="error">✗ Simple query failed</p>';
                    echo '<pre>' . print_r(sqlsrv_errors(), true) . '</pre>';
                } else {
                    echo '<p class="success">✓ Simple query succeeded</p>';
                    
                    $simpleRows = [];
                    while ($row = sqlsrv_fetch_array($simpleStmt, SQLSRV_FETCH_ASSOC)) {
                        $simpleRows[] = $row;
                    }
                    
                    echo '<p><strong>Total Operations for this Project: ' . count($simpleRows) . '</strong></p>';
                    echo '<pre>';
                    print_r($simpleRows);
                    echo '</pre>';
                }
                echo '</div>';
                
            } catch (Exception $e) {
                echo '<div class="debug-section">';
                echo '<div class="alert alert-danger">';
                echo '<strong>Exception:</strong> ' . htmlspecialchars($e->getMessage());
                echo '</div>';
                echo '</div>';
            }
            ?>
        <?php else: ?>
            <div class="debug-section">
                <div class="alert alert-info">
                    Enter a Project ID above to begin debugging.
                </div>
            </div>
        <?php endif; ?>

        <!-- Instructions -->
        <div class="debug-section">
            <h3>What This Tool Does</h3>
            <ol>
                <li><strong>Connection Test</strong> - Verifies database connection</li>
                <li><strong>COUNT Query</strong> - Runs the same query OrderModel uses (returns count only)</li>
                <li><strong>DETAILS Query</strong> - Runs the same query test-ontrack-status.php uses (returns full records)</li>
                <li><strong>Raw Data</strong> - Shows exactly what data was returned</li>
                <li><strong>Simplified Query</strong> - Tests without JOINs to see all operations for the project</li>
            </ol>
            
            <h4 class="mt-4">What to Look For</h4>
            <ul>
                <li>Do COUNT and DETAILS return the same number?</li>
                <li>Are there any SQL errors?</li>
                <li>Are the date fields actually populated?</li>
                <li>Do the operations meet all the WHERE conditions?</li>
            </ul>
        </div>
    </div>
</body>
</html>
