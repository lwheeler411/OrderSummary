<?php
// /views/orders/partials/purchase-order-lines.php
// Purchase Order Lines for Parts Awaiting Delivery Card - Shows ONLY open PO lines, excludes OUTPLANT
?>

<!-- Purchase Order Lines for Parts Awaiting Delivery -->
<div class="card shadow-sm mb-4">
    <div class="card-header card-header-collapsible" data-bs-toggle="collapse" data-bs-target="#poLinesCollapse" aria-expanded="true">
        <div class="card-title-text">
            <i class="bi bi-truck me-2"></i>
            Purchase Order Lines - Parts Awaiting Delivery
            <?php if (!empty($poLinesAwaitingDelivery)): ?>
                <span class="badge bg-warning text-dark ms-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <?php echo count($poLinesAwaitingDelivery); ?> Line<?php echo count($poLinesAwaitingDelivery) != 1 ? 's' : ''; ?> Awaiting
                </span>
            <?php else: ?>
                <span class="badge bg-success ms-2">
                    <i class="bi bi-check-circle-fill"></i>
                    All Delivered
                </span>
            <?php endif; ?>
        </div>
        <i class="bi bi-chevron-down collapse-icon ms-auto"></i>
    </div>
    <div class="collapse show" id="poLinesCollapse">
        <div class="card-body">
            <?php if (empty($poLinesAwaitingDelivery)): ?>
                <div class="alert alert-success mb-0" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <strong>All parts have been delivered!</strong> No incomplete PO lines from open purchase orders.
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-3">
                    <strong><i class="bi bi-info-circle"></i> Purchase order lines from open POs awaiting delivery</strong>
                    <p class="mb-0 mt-2 small">
                        Shows only incomplete lines from open purchase orders. Excludes OUTPLANT and closed POs.
                    </p>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-dark">
                            <tr>
                                <th>PO ID</th>
                                <th>Line #</th>
                                <th>Part ID</th>
                                <th class="text-end">Qty Ordered</th>
                                <th class="text-end">Qty Received</th>
                                <th class="text-end">Remaining</th>
                                <th>Due Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $today = date('Y-m-d');
                            $overdueCount = 0;
                            
                            foreach ($poLinesAwaitingDelivery as $line): 
                                $qtyOrdered = floatval($line['pmlPurchaseQuantity'] ?? 0);
                                $qtyReceived = floatval($line['pmlPurchaseQuantityReceived'] ?? 0);
                                $qtyRemaining = $qtyOrdered - $qtyReceived;
                                
                                $dueDate = $line['pmlDueDate'] ?? null;
                                $dueDateFormatted = 'N/A';
                                $isOverdue = false;
                                
                                if ($dueDate) {
                                    if (is_object($dueDate) && method_exists($dueDate, 'format')) {
                                        $dueDateFormatted = $dueDate->format('Y-m-d');
                                        $isOverdue = ($dueDateFormatted < $today);
                                    } elseif (is_string($dueDate)) {
                                        $dueDateFormatted = $dueDate;
                                        $isOverdue = ($dueDateFormatted < $today);
                                    }
                                }
                                
                                if ($isOverdue) {
                                    $overdueCount++;
                                }
                            ?>
                                <tr class="<?php echo $isOverdue ? 'table-warning' : ''; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($line['pmlPurchaseOrderID'] ?? 'N/A'); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($line['pmlPurchaseOrderLineID'] ?? 'N/A'); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($line['pmlPartID'] ?? 'N/A'); ?></strong>
                                    </td>
                                    <td class="text-end">
                                        <?php echo number_format($qtyOrdered, 2); ?>
                                    </td>
                                    <td class="text-end">
                                        <?php echo number_format($qtyReceived, 2); ?>
                                    </td>
                                    <td class="text-end">
                                        <strong><?php echo number_format($qtyRemaining, 2); ?></strong>
                                    </td>
                                    <td>
                                        <?php if ($isOverdue): ?>
                                            <span class="text-danger fw-bold">
                                                <i class="bi bi-exclamation-triangle-fill"></i>
                                                <?php echo htmlspecialchars($dueDateFormatted); ?>
                                            </span>
                                        <?php else: ?>
                                            <?php echo htmlspecialchars($dueDateFormatted); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isOverdue): ?>
                                            <span class="badge bg-danger">
                                                <i class="bi bi-clock-fill"></i> OVERDUE
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success">
                                                <i class="bi bi-check-circle"></i> On Track
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Summary Stats -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card text-center border-primary">
                            <div class="card-body">
                                <h3 class="text-primary"><?php echo count($poLinesAwaitingDelivery); ?></h3>
                                <p class="mb-0 small">Total Lines<br/>Awaiting Delivery</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card text-center <?php echo $overdueCount > 0 ? 'border-danger' : 'border-success'; ?>">
                            <div class="card-body">
                                <h3 class="<?php echo $overdueCount > 0 ? 'text-danger' : 'text-success'; ?>">
                                    <?php echo $overdueCount; ?>
                                </h3>
                                <p class="mb-0 small">
                                    <?php if ($overdueCount > 0): ?>
                                        Overdue Lines<br/>(Need Follow-up)
                                    <?php else: ?>
                                        Overdue Lines<br/>(All On Track)
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if ($overdueCount > 0): ?>
                <div class="alert alert-warning mt-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>Action Required:</strong> <?php echo $overdueCount; ?> line<?php echo $overdueCount != 1 ? 's are' : ' is'; ?> overdue. Consider expediting with vendors.
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
