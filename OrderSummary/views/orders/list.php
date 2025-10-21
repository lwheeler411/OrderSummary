<?php
// /views/orders/list.php
// Order list view
// Variables available: $orders, $totalRecords, $totalPages, $currentPage, $recordsPerPage

require_once __DIR__ . '/../../helpers/RtfHelper.php';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SO Status Dashboard - All Orders</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="listviewstyle.css">
</head>
<body>
    <?php include __DIR__ . '/../components/navigation.php'; ?>

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1>
                <i class="bi bi-list-ul"></i>
                All Open Orders
                <span class="badge bg-white text-primary ms-2"><?php echo $totalRecords; ?> Total</span>
            </h1>
            <p class="mb-0 mt-2">Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?></p>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <!-- Search Box -->
        <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" class="form-control" id="tableSearch" placeholder="Filter orders on this page...">
        </div>

        <!-- Orders Table -->
        <div class="table-container">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order Number</th>
                        <th>Customer</th>
                        <th>Sales Order</th>
                        <th>On Track</th>
                        <th>Next Delivery Contract Date</th>
                        <th>Overall Status</th>
                        <th>PO Review</th>
                        <th>Planning</th>
                        <th>Expedite</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="ordersTableBody">
                    <?php foreach($orders as $row): ?>
                    <tr onclick="window.location.href='viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($row['ordernumber']); ?>'">
                        <td>
                            <strong><?php echo htmlspecialchars($row['ordernumber']); ?></strong>
                            <?php if(empty($row['ompSalesOrderID'])): ?>
                                <span class="badge bg-warning text-dark ms-2">
                                    <i class="bi bi-exclamation-triangle-fill"></i> Not in M1
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($row['ompCustomerOrganizationID'] ?? '-'); ?>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($row['ompSalesOrderID'] ?? '-'); ?>
                        </td>
                        <td>
                            <?php 
                            $onTrackStatus = isset($row['ontrack']) ? $row['ontrack'] : 'green';
                            if($onTrackStatus == 'green'): ?>
                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle-fill"></i> On Track
                                </span>
                            <?php elseif($onTrackStatus == 'yellow'): ?>
                                <span class="badge bg-warning text-dark">
                                    <i class="bi bi-exclamation-circle-fill"></i> At Risk
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger">
                                    <i class="bi bi-x-circle-fill"></i> Off Track
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['earliest_contract_date']): ?>
                                <?php 
                                $contractDate = $row['earliest_contract_date'];
                                if(is_object($contractDate)) {
                                    $formattedDate = date_format($contractDate, 'Y-m-d');
                                } else {
                                    $formattedDate = rtrim($contractDate, '00:00:00');
                                }
                                ?>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($formattedDate); ?></span>
                            <?php else: ?>
                                <span class="text-muted">No Contract Date</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php 
                            // Use M1 RTF status if available, otherwise fall back to OrderSummary status
                            $displayStatus = '';
                            if (!empty($row['uompSalesOrderStatusRTF'])) {
                                // Convert RTF to HTML for display
                                $displayStatus = RtfHelper::rtfToHtml($row['uompSalesOrderStatusRTF']);
                            } elseif (!empty($row['overallorderstatus'])) {
                                $displayStatus = htmlspecialchars($row['overallorderstatus']);
                            }
                            
                            if ($displayStatus): ?>
                                <span class="status-badge bg-info text-white">
                                    <?php echo $displayStatus; // Already escaped in helper or above ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['poreview'] == 1): ?>
                                <i class="bi bi-check-circle-fill text-success"></i>
                            <?php else: ?>
                                <i class="bi bi-circle text-muted"></i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['planningcomplete'] == 1): ?>
                                <i class="bi bi-check-circle-fill text-success"></i>
                            <?php elseif($row['clearforplanning'] == 1): ?>
                                <i class="bi bi-clock-fill text-warning"></i>
                            <?php else: ?>
                                <i class="bi bi-circle text-muted"></i>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['expedite'] == 1): ?>
                                <span class="badge bg-danger">
                                    <i class="bi bi-lightning-fill"></i> Yes
                                </span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($row['ordernumber']); ?>" 
                               class="btn btn-sm btn-primary" onclick="event.stopPropagation();">
                                <i class="bi bi-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <?php if($totalRecords == 0): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; color: #dee2e6;"></i>
                <p class="text-muted mt-3">No open orders found</p>
            </div>
            <?php endif; ?>
        </div>

        <?php include __DIR__ . '/../components/pagination.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Table filter functionality
        document.getElementById('tableSearch').addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('#ordersTableBody tr');
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchValue) ? '' : 'none';
            });
        });
    </script>
</body>
</html>