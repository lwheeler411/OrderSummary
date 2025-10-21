<?php
// /views/orders/partials/order-progress.php
// Order progress partial view
// Requires: $metrics, $shippingProgress, $productionStatus
?>
<div class="card">
    <div class="card-header card-header-collapsible <?php echo ($metrics['partsAwaitingPurchase'] > 0 || $metrics['purchasedPartsAwaiting'] > 0) ? 'bg-primary text-white' : ''; ?>" 
         data-bs-toggle="collapse" data-bs-target="#processStatusCollapse" aria-expanded="true">
        <div class="card-title-text">
            <i class="bi bi-activity me-2"></i> Overall Sales Order Progress
            <?php if($metrics['partsAwaitingPurchase'] > 0 || $metrics['purchasedPartsAwaiting'] > 0): ?>
                <span class="ms-2 badge bg-white text-primary">Attn: Materials/Parts Availability</span>
            <?php endif; ?>
        </div>
        <i class="bi bi-chevron-down collapse-icon"></i>
    </div>
    <div class="collapse show" id="processStatusCollapse">
        <div class="card-body">
            <!-- Shipping Progress Bar Section -->
            <div class="mb-4 p-3" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 10px;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">
                        <i class="bi bi-truck text-primary me-2"></i>
                        Delivery Shipping Progress
                    </h5>
                    <span class="badge bg-secondary fs-6">
                        <?php echo $shippingProgress['shipped']; ?> / <?php echo $shippingProgress['total']; ?> Deliveries Shipped
                    </span>
                </div>
                <div class="progress" style="height: 30px; border-radius: 10px;">
                    <div class="progress-bar <?php echo $shippingProgress['progressColor']; ?> progress-bar-striped progress-bar-animated" 
                         style="width: <?php echo $shippingProgress['percentage']; ?>%;">
                        <span style="font-size: 16px; font-weight: 600;">
                            <?php echo $shippingProgress['percentage']; ?>% Shipped
                        </span>
                    </div>
                </div>
                <small class="text-muted mt-2 d-block">
                    <?php if($shippingProgress['percentage'] < 100): ?>
                        <i class="bi bi-info-circle me-1"></i>
                        <?php echo $shippingProgress['active']; ?> delivery line<?php echo $shippingProgress['active'] != 1 ? 's' : ''; ?> remaining to ship
                    <?php else: ?>
                        <i class="bi bi-check-circle text-success me-1"></i>
                        All deliveries have been shipped!
                    <?php endif; ?>
                </small>
            </div>
            
            <?php if($shippingProgress['active'] > 0): ?>
            <!-- Production Status for Active Lines -->
            <div class="mb-4 p-3" style="background: #f0f8ff; border-radius: 10px;">
                <h6 class="mb-2">
                    <i class="bi bi-gear text-info me-2"></i>
                    Production Status for Active Lines
                </h6>
                <div class="row text-center">
                    <div class="col-md-4">
                        <div class="p-2">
                            <div class="fs-4 fw-bold text-success"><?php echo $productionStatus['readyToShip']; ?></div>
                            <small class="text-muted">Ready to Ship</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2">
                            <div class="fs-4 fw-bold text-warning"><?php echo $productionStatus['inProduction']; ?></div>
                            <small class="text-muted">In Production</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2">
                            <div class="fs-4 fw-bold text-danger"><?php echo $productionStatus['hasIssues']; ?></div>
                            <small class="text-muted">Has Issues</small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <hr class="my-3">
            
            <!-- Metrics Grid -->
            <div class="row mb-4">
                <div class="col-md-3 col-sm-6">
                    <div class="metric-card-compact">
                        <i class="bi bi-cart3 text-warning"></i>
                        <div class="metric-value"><?php echo $metrics['partsAwaitingPurchase']; ?></div>
                        <div class="metric-label">Parts Awaiting Purchase</div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="metric-card-compact" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#poLinesDetailCollapse" aria-expanded="false">
                        <i class="bi bi-truck text-info"></i>
                        <div class="metric-value"><?php echo $metrics['purchasedPartsAwaiting']; ?></div>
                        <div class="metric-label">Parts Awaiting Delivery</div>
                        <small class="text-muted mt-1 d-block"><i class="bi bi-chevron-down"></i> Click for details</small>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="metric-card-compact">
                        <i class="bi bi-gear text-primary"></i>
                        <div class="metric-value"><?php echo $metrics['jobsMachiningWIP']; ?></div>
                        <div class="metric-label">Jobs in Machining WIP</div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="metric-card-compact">
                        <i class="bi bi-check2-square text-success"></i>
                        <div class="metric-value"><?php echo $metrics['jobsQAInspection']; ?></div>
                        <div class="metric-label">Jobs in QA inspection</div>
                    </div>
                </div>
            </div>

            <!-- PO Lines Detail (Collapsible) -->
            <div class="collapse" id="poLinesDetailCollapse">
                <div class="mt-3 mb-4 p-3" style="background: #f8f9fa; border-radius: 10px; border: 2px solid #17a2b8;">
                    <h6 class="mb-3">
                        <i class="bi bi-truck text-info me-2"></i>
                        Purchase Order Lines Awaiting Delivery
                        <span class="badge bg-info ms-2"><?php echo count($poLinesAwaitingDelivery ?? []); ?> Lines</span>
                    </h6>
                    
                    <?php if (empty($poLinesAwaitingDelivery)): ?>
                        <div class="alert alert-success mb-0">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            No parts awaiting delivery from open purchase orders.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-sm">
                                <thead class="table-info">
                                    <tr>
                                        <th>PO ID</th>
                                        <th>Line #</th>
                                        <th>Part ID</th>
                                        <th>Description</th>
                                        <th class="text-end">Qty Ordered</th>
                                        <th class="text-end">Qty Received</th>
                                        <th class="text-end">Remaining</th>
                                        <th>Due Date</th>
                                        <th>Vendor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $openPOIds = isset($openPurchaseOrders) ? array_column($openPurchaseOrders, 'pmpPurchaseOrderID') : [];
                                    $vendorMap = [];
                                    if (isset($openPurchaseOrders)) {
                                        foreach ($openPurchaseOrders as $po) {
                                            $vendorMap[$po['pmpPurchaseOrderID']] = $po['pmpVendorOrganizationID'] ?? 'N/A';
                                        }
                                    }
                                    
                                    foreach ($poLinesAwaitingDelivery as $line): 
                                        $qtyOrdered = floatval($line['pmlQuantityOrdered'] ?? 0);
                                        $qtyReceived = floatval($line['pmlQuantityReceived'] ?? 0);
                                        $qtyRemaining = $qtyOrdered - $qtyReceived;
                                        $dueDate = $line['pmlDueDate'] ?? null;
                                        $dueDateFormatted = 'Not set';
                                        $isOverdue = false;
                                        
                                        if ($dueDate) {
                                            if (is_object($dueDate) && method_exists($dueDate, 'format')) {
                                                $dueDateFormatted = $dueDate->format('Y-m-d');
                                                $isOverdue = $dueDate < new DateTime('today');
                                            } else {
                                                $dueDateFormatted = $dueDate;
                                                $isOverdue = strtotime($dueDate) < strtotime('today');
                                            }
                                        }
                                        
                                        $vendor = $vendorMap[$line['pmlPurchaseOrderID']] ?? 'N/A';
                                    ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($line['pmlPurchaseOrderID'] ?? 'N/A'); ?></strong></td>
                                            <td><?php echo htmlspecialchars($line['pmlPurchaseOrderLineNumber'] ?? 'N/A'); ?></td>
                                            <td><strong><?php echo htmlspecialchars($line['pmlPartID'] ?? 'N/A'); ?></strong></td>
                                            <td class="small"><?php echo htmlspecialchars($line['pmlDescription'] ?? ''); ?></td>
                                            <td class="text-end"><?php echo number_format($qtyOrdered, 2); ?></td>
                                            <td class="text-end"><?php echo number_format($qtyReceived, 2); ?></td>
                                            <td class="text-end"><strong><?php echo number_format($qtyRemaining, 2); ?></strong></td>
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
                                            <td class="small"><?php echo htmlspecialchars($vendor); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="alert alert-info mt-3 mb-0">
                            <small>
                                <strong><i class="bi bi-info-circle"></i> Note:</strong> 
                                This list excludes:
                                <ul class="mb-0 mt-1">
                                    <li>Lines from closed POs (pmpClosed = 1)</li>
                                    <li>OUTPLANT parts</li>
                                    <li>Completed receipts (pmlReceivedComplete = 1)</li>
                                </ul>
                            </small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Status Cards -->
            <div class="row">
                <div class="col-md-6">
                    <div class="status-card info">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Jobs in Machine Shop Kitting</span>
                            <span class="status-badge badge-count"><?php echo $metrics['jobsMachineKitting']; ?></span>
                        </div>
                    </div>
                    
                    <div class="status-card warning">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Jobs in OP Queue / OP</span>
                            <span class="status-badge badge-count"><?php echo $metrics['jobsOPQueue']; ?></span>
                        </div>
                    </div>
                    
                    <div class="status-card info">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Jobs in Assembly Kitting</span>
                            <span class="status-badge badge-count"><?php echo $metrics['jobsAssemblyKitting']; ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="status-card success">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Jobs in Assembly WIP</span>
                            <span class="status-badge badge-count"><?php echo $metrics['jobsAssemblyWIP']; ?></span>
                        </div>
                    </div>
                    
                    <div class="status-card danger">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Sales Order Lines Remaining</span>
                            <span class="status-badge badge-count"><?php echo $shippingProgress['active']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>