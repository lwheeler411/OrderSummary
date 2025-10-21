<?php
// /views/orders/single-enhanced.php
// Enhanced single order view with integrated header
// Available variables from controller: $order, $salesOrderInfo, $isOrderClosed, $adjacentOrders, 
// $metrics, $shippingProgress, $productionStatus, $salesOrderLines, $salesOrderDeliveries, 
// $processedActiveLines, $orderService, $jobModel

require_once __DIR__ . '/../../helpers/RtfHelper.php';

// Determine if data is from M1 API (check if we have API data)
$isFromM1 = !empty($salesOrderLines) || !empty($salesOrderDeliveries);

// Check if we should hide process checkpoints (M1 data AND planning complete)
$hideLegacyCheckpoints = $isFromM1 && isset($order['planningcomplete']) && $order['planningcomplete'] == 1;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SO Status Dashboard - Order <?php echo htmlspecialchars($order['ordernumber']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style-enhanced.css?v=20251002b">
    <link rel="stylesheet" href="breakout-game.css">
</head>
<body>
    <?php include __DIR__ . '/../components/navigation.php'; ?>
    
    <!-- Enhanced Page Header with Integrated Status Information -->
    <div class="page-header-enhanced">
        <div class="container">
            <?php if(!empty($salesOrderInfo['ompSalesOrderID'])): ?>
            <!-- Main Header Row -->
            <div class="header-main-row">
                <div class="order-title-section">
                    <h1>
                        <i class="bi bi-file-text"></i>
                        Order Summary
                        <?php if($isOrderClosed): ?>
                            <span class="badge bg-danger ms-2">CLOSED</span>
                        <?php endif; ?>
                    </h1>
                </div>
                
                <!-- Navigation Controls -->
                <div class="header-nav-controls">
                    <div class="btn-group" role="group">
                        <?php if($adjacentOrders['prev']): ?>
                            <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['prev']); ?>" 
                               class="btn btn-light" 
                               title="Previous Order: <?php echo htmlspecialchars($adjacentOrders['prev']); ?>">
                                <i class="bi bi-chevron-left"></i> Previous
                            </a>
                        <?php else: ?>
                            <button class="btn btn-light" disabled>
                                <i class="bi bi-chevron-left"></i> Previous
                            </button>
                        <?php endif; ?>
                        
                        <?php if($adjacentOrders['next']): ?>
                            <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['next']); ?>" 
                               class="btn btn-light" 
                               title="Next Order: <?php echo htmlspecialchars($adjacentOrders['next']); ?>">
                                Next <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <button class="btn btn-light" disabled>
                                Next <i class="bi bi-chevron-right"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    
                    <button class="btn btn-light btn-sm" onclick="toggleAllCards()">
                        <i class="bi bi-arrows-expand me-1" id="toggleIcon"></i> 
                        <span id="toggleText">Collapse All</span>
                    </button>
                </div>
            </div>
            
            <!-- Order Information Grid -->
            <div class="order-info-grid">
                <div class="info-card">
                    <div class="info-card-label">Customer</div>
                    <div class="info-card-value"><?php echo htmlspecialchars($salesOrderInfo['ompCustomerOrganizationID']); ?></div>
                </div>
                <div class="info-card">
                    <div class="info-card-label">PO Number</div>
                    <div class="info-card-value"><?php echo htmlspecialchars($_GET['ordernumber']); ?></div>
                </div>
                <div class="info-card">
                    <div class="info-card-label">SO Number</div>
                    <div class="info-card-value"><?php echo htmlspecialchars($salesOrderInfo['ompSalesOrderID']); ?></div>
                </div>
                <div class="info-card">
                    <div class="info-card-label">Project</div>
                    <div class="info-card-value"><?php echo htmlspecialchars($salesOrderInfo['ompProjectID']); ?></div>
                </div>
                <div class="info-card">
                    <div class="info-card-label">Description</div>
                    <div class="info-card-value" title="<?php echo htmlspecialchars($salesOrderInfo['prpShortDescription']); ?>">
                        <?php 
                        $desc = htmlspecialchars($salesOrderInfo['prpShortDescription']);
                        echo strlen($desc) > 30 ? substr($desc, 0, 30) . '...' : $desc;
                        ?>
                    </div>
                </div>
                <div class="info-card">
                    <div class="info-card-label">Next Due Date</div>
                    <div class="info-card-value">
                        <?php 
                        $formattedDate = $orderService->formatContractDate($salesOrderInfo['earliest_contract_date']);
                        $isOverdue = strtotime($formattedDate) < strtotime('today');
                        ?>
                        <span class="<?php echo $isOverdue ? 'text-danger fw-bold' : ''; ?>">
                            <?php echo htmlspecialchars($formattedDate); ?>
                            <?php if($isOverdue): ?>
                                <i class="bi bi-exclamation-triangle ms-1"></i>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
                <div class="info-card">
                    <div class="info-card-label">Remaining $ Value</div>
                    <div class="info-card-value">
                        <?php 
                        $remainingAmount = $shippingProgress['remainingDollarAmount'] ?? 0;
                        $amountClass = $remainingAmount > 0 ? 'text-success' : 'text-muted';
                        ?>
                        <span class="<?php echo $amountClass; ?>">
                            $<?php echo number_format($remainingAmount, 2); ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Status Indicators Row -->
            <div class="status-indicators-row">
                <!-- Inspection Requirements -->
                <div class="inspection-item <?php echo $salesOrderInfo['uompCustSourceInspReq'] ? 'active' : ''; ?>">
                    <?php if($salesOrderInfo['uompCustSourceInspReq']): ?>
                        <i class="bi bi-check-circle-fill"></i>
                        <span>CSI Required</span>
                    <?php else: ?>
                        <i class="bi bi-x-circle"></i>
                        <span>CSI Not Required</span>
                    <?php endif; ?>
                </div>
                <div class="inspection-item <?php echo $salesOrderInfo['uompGovSourceInspReq'] ? 'active' : ''; ?>">
                    <?php if($salesOrderInfo['uompGovSourceInspReq']): ?>
                        <i class="bi bi-check-circle-fill"></i>
                        <span>GSI Required</span>
                    <?php else: ?>
                        <i class="bi bi-x-circle"></i>
                        <span>GSI Not Required</span>
                    <?php endif; ?>
                </div>
                
                <!-- Early Delivery and Expedite - Always visible, to the right of CSI/GSI -->
                <div class="status-indicator <?php echo (isset($order['earlydelivery']) && $order['earlydelivery'] == 1) ? 'early-delivery-active' : 'status-inactive'; ?>">
                    <i class="bi bi-calendar-check-fill"></i>
                    <span>Early Delivery</span>
                </div>
                
                <div class="status-indicator <?php echo (isset($order['expedite']) && $order['expedite'] == 1) ? 'expedite-active' : 'status-inactive'; ?>">
                    <i class="bi bi-lightning-fill"></i>
                    <span>Expedite</span>
                </div>
                
                <!-- On Track Status -->
                <?php 
                // Use saved status if it exists, otherwise use automated status
                $displayOnTrackStatus = isset($order['ontrack']) && !empty($order['ontrack']) 
                    ? $order['ontrack'] 
                    : (isset($automatedOnTrackStatus) ? $automatedOnTrackStatus : 'green');
                
                $onTrackClass = '';
                $onTrackIcon = '';
                $onTrackText = '';
                
                if($displayOnTrackStatus == 'green') {
                    $onTrackClass = 'on-track-green';
                    $onTrackIcon = 'bi-check-circle-fill';
                    $onTrackText = 'On Track';
                } elseif($displayOnTrackStatus == 'yellow') {
                    $onTrackClass = 'on-track-yellow';
                    $onTrackIcon = 'bi-exclamation-circle-fill';
                    $onTrackText = 'At Risk';
                } else {
                    $onTrackClass = 'on-track-red';
                    $onTrackIcon = 'bi-x-circle-fill';
                    $onTrackText = 'Off Track';
                }
                ?>
                <div class="status-indicator <?php echo $onTrackClass; ?>">
                    <i class="bi <?php echo $onTrackIcon; ?>"></i>
                    <span><?php echo $onTrackText; ?></span>
                </div>
            </div>
            
            <!-- Progress Overview Section -->
            <div class="progress-overview">
                <!-- Alert Banner if Parts Need Attention -->
                <?php if($metrics['partsAwaitingPurchase'] > 0 || $metrics['purchasedPartsAwaiting'] > 0): ?>
                <div class="alert-banner">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    <strong>Attn:</strong> Materials/Parts Availability
                </div>
                <?php endif; ?>
                
                <!-- Shipping Progress -->
                <div class="shipping-progress-compact">
                    <div class="progress-header">
                        <span class="progress-title">
                            <i class="bi bi-truck"></i> Delivery Progress
                        </span>
                        <span class="progress-stats">
                            <?php echo $shippingProgress['shipped']; ?> / <?php echo $shippingProgress['total']; ?> Shipped
                        </span>
                    </div>
                    <div class="progress" style="height: 22px;">
                        <div class="progress-bar <?php echo $shippingProgress['progressColor']; ?> progress-bar-striped progress-bar-animated" 
                             style="width: <?php echo $shippingProgress['percentage']; ?>%;">
                            <span class="progress-text"><?php echo $shippingProgress['percentage']; ?>%</span>
                        </div>
                    </div>
                    <?php if($shippingProgress['percentage'] < 100): ?>
                    <small class="progress-info">
                        <i class="bi bi-info-circle me-1"></i>
                        <?php echo $shippingProgress['active']; ?> delivery line<?php echo $shippingProgress['active'] != 1 ? 's' : ''; ?> remaining to ship
                    </small>
                    <?php else: ?>
                    <small class="progress-info text-success">
                        <i class="bi bi-check-circle me-1"></i>
                        All deliveries have been shipped!
                    </small>
                    <?php endif; ?>
                </div>
                
                <!-- Production Status Summary -->
                <?php if($shippingProgress['active'] > 0): ?>
                <div class="production-status-row">
                    <div class="status-item">
                        <div class="status-icon"><i class="bi bi-check-circle-fill text-success"></i></div>
                        <div class="status-value text-success"><?php echo $productionStatus['readyToShip']; ?></div>
                        <div class="status-label">Ready to Ship</div>
                    </div>
                    <div class="status-item">
                        <div class="status-icon"><i class="bi bi-gear-fill text-warning"></i></div>
                        <div class="status-value text-warning"><?php echo $productionStatus['inProduction']; ?></div>
                        <div class="status-label">In Production</div>
                    </div>
                    <div class="status-item">
                        <div class="status-icon"><i class="bi bi-exclamation-triangle-fill text-danger"></i></div>
                        <div class="status-value text-danger"><?php echo $productionStatus['hasIssues']; ?></div>
                        <div class="status-label">Has Issues</div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Process Metrics Grid - Single Row -->
                <div class="metrics-summary-single-row">
                    <div class="metric-item-compact <?php echo $metrics['partsAwaitingPurchase'] > 0 ? 'has-alert' : ''; ?>">
                        <i class="bi bi-cart3"></i>
                        <span class="metric-value"><?php echo $metrics['partsAwaitingPurchase']; ?></span>
                        <span class="metric-label">Parts Await Purchase</span>
                        <?php if($metrics['partsAwaitingPurchase'] > 0): ?>
                        <span class="alert-indicator"></span>
                        <?php endif; ?>
                    </div>
                    <div class="metric-item-compact <?php echo $metrics['purchasedPartsAwaiting'] > 0 ? 'has-alert' : ''; ?>">
                        <i class="bi bi-truck"></i>
                        <span class="metric-value"><?php echo $metrics['purchasedPartsAwaiting']; ?></span>
                        <span class="metric-label">Parts Await Delivery</span>
                        <?php if($metrics['purchasedPartsAwaiting'] > 0): ?>
                        <span class="alert-indicator"></span>
                        <?php endif; ?>
                    </div>
                    <div class="metric-item-compact">
                        <i class="bi bi-wrench"></i>
                        <span class="metric-value"><?php echo $metrics['jobsMachineKitting']; ?></span>
                        <span class="metric-label">Machine Kit</span>
                    </div>
                    <div class="metric-item-compact">
                        <i class="bi bi-gear"></i>
                        <span class="metric-value"><?php echo $metrics['jobsMachiningWIP']; ?></span>
                        <span class="metric-label">Mach WIP</span>
                    </div>
                    <div class="metric-item-compact">
                        <i class="bi bi-clock-history"></i>
                        <span class="metric-value"><?php echo $metrics['jobsOPQueue']; ?></span>
                        <span class="metric-label">OP/OP Queue</span>
                    </div>
                    <div class="metric-item-compact">
                        <i class="bi bi-box-seam"></i>
                        <span class="metric-value"><?php echo $metrics['jobsAssemblyKitting']; ?></span>
                        <span class="metric-label">Assy Kit</span>
                    </div>
                    <div class="metric-item-compact">
                        <i class="bi bi-tools"></i>
                        <span class="metric-value"><?php echo $metrics['jobsAssemblyWIP']; ?></span>
                        <span class="metric-label">Assy WIP</span>
                    </div>
                    <div class="metric-item-compact">
                        <i class="bi bi-check2-square"></i>
                        <span class="metric-value"><?php echo $metrics['jobsQAInspection']; ?></span>
                        <span class="metric-label">QA Insp</span>
                    </div>
                    <div class="metric-item-compact">
                        <i class="bi bi-list-check"></i>
                        <span class="metric-value <?php echo $shippingProgress['active'] > 0 ? 'text-warning' : 'text-success'; ?>">
                            <?php echo $shippingProgress['active']; ?>
                        </span>
                        <span class="metric-label">Lines Remain</span>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- Simple Header for Orders Not in M1 -->
            <div class="header-main-row">
                <div class="order-title-section">
                    <h1>
                        <i class="bi bi-file-text"></i>
                        Order Summary
                        <?php if($isOrderClosed): ?>
                            <span class="badge bg-danger ms-2">CLOSED</span>
                        <?php endif; ?>
                    </h1>
                </div>
                
                <!-- Navigation Controls -->
                <div class="header-nav-controls">
                    <div class="btn-group" role="group">
                        <?php if($adjacentOrders['prev']): ?>
                            <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['prev']); ?>" 
                               class="btn btn-light" 
                               title="Previous Order: <?php echo htmlspecialchars($adjacentOrders['prev']); ?>">
                                <i class="bi bi-chevron-left"></i> Previous
                            </a>
                        <?php else: ?>
                            <button class="btn btn-light" disabled>
                                <i class="bi bi-chevron-left"></i> Previous
                            </button>
                        <?php endif; ?>
                        
                        <?php if($adjacentOrders['next']): ?>
                            <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['next']); ?>" 
                               class="btn btn-light" 
                               title="Next Order: <?php echo htmlspecialchars($adjacentOrders['next']); ?>">
                                Next <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <button class="btn btn-light" disabled>
                                Next <i class="bi bi-chevron-right"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Alert that order is not in M1 -->
            <div class="alert alert-warning mt-3" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i>
                <strong>Note:</strong> This order exists in the Order Summary system but has not been created in M1 ERP yet. 
                Only basic order status tracking is available until the order is created in M1.
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container">
        <!-- Show warning if order is closed -->
        <?php if($isOrderClosed): ?>
        <div class="alert alert-danger mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>This order is CLOSED in the ERP system.</strong> The order cannot be reopened from this interface.
        </div>
        <?php endif; ?>
        
        <!-- Modified Edit Form Card for M1 Data -->
        <?php if($isFromM1): ?>
        <!-- Custom Edit Form for M1 Orders - Only show specific checkpoints -->
        <div class="card">
            <div class="card-header card-header-collapsible" data-bs-toggle="collapse" data-bs-target="#editFormCollapse" aria-expanded="true">
                <div class="card-title-text">
                    <i class="bi bi-pencil-fill me-2"></i> Edit Order Status
                </div>
                <i class="bi bi-chevron-down collapse-icon"></i>
            </div>
            <div class="collapse show" id="editFormCollapse">
                <div class="card-body">
                    <form action="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($_GET['ordernumber']); ?>" method="POST">
                        <input type="hidden" name="ordernumber" value="<?php echo htmlspecialchars($_GET['ordernumber']); ?>">
                        
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label for="overallorderstatus" class="form-label fw-bold">
                                    <i class="bi bi-flag-fill text-primary me-1"></i>Overall Order Status
                                </label>
                                <?php 
                                // Display RTF status from M1 if available, otherwise show OrderSummary status
                                $displayStatus = '';
                                if (!empty($order['uompSalesOrderStatusRTF'])) {
                                    $displayStatus = RtfHelper::rtfToHtml($order['uompSalesOrderStatusRTF']);
                                } elseif (!empty($order['overallorderstatus'])) {
                                    $displayStatus = htmlspecialchars($order['overallorderstatus']);
                                }
                                ?>
                                <?php if (!empty($order['uompSalesOrderStatusRTF'])): ?>
                                    <!-- Display M1 RTF Status (Read-only) -->
                                    <div class="alert alert-info mb-2">
                                        <small class="text-muted d-block mb-1"><i class="bi bi-info-circle"></i> Status from M1 (Read-only):</small>
                                        <div><?php echo $displayStatus; ?></div>
                                    </div>
                                <?php else: ?>
                                    <!-- Editable textarea when no M1 status -->
                                    <textarea name="overallorderstatus" 
                                              class="form-control" 
                                              id="overallorderstatus"><?php echo htmlspecialchars($order['overallorderstatus'] ?? ''); ?></textarea>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4">
                                <label for="ontrack" class="form-label fw-bold">
                                    <i class="bi bi-speedometer2 text-primary me-1"></i>On Track Status
                                </label>
                                
                                <?php if (isset($automatedOnTrackStatus) && isset($onTrackRiskDetails)): ?>
                                    <!-- Debug Info (remove this after testing) -->
                                    <?php if (isset($_GET['debug'])): ?>
                                        <div class="alert alert-info mb-2 py-2 px-3" style="font-size: 11px;">
                                            <strong>Debug Info:</strong><br>
                                            Project ID: <?php echo htmlspecialchars($salesOrderInfo['ompProjectID'] ?? 'N/A'); ?><br>
                                            Automated Status: <?php echo $automatedOnTrackStatus; ?><br>
                                            Late PO Lines: <?php echo $onTrackRiskDetails['latePOLines']; ?><br>
                                            Overdue Ops: <?php echo $onTrackRiskDetails['overdueOps']; ?><br>
                                            Saved Status: <?php echo htmlspecialchars($order['ontrack'] ?? 'none'); ?><br>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Automated Status Information -->
                                    <div class="alert <?php echo $automatedOnTrackStatus == 'green' ? 'alert-success' : 'alert-warning'; ?> mb-2 py-2 px-3">
                                        <div class="d-flex align-items-center">
                                            <i class="bi <?php echo $automatedOnTrackStatus == 'green' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'; ?> me-2"></i>
                                            <strong>Automated Status: <?php echo $automatedOnTrackStatus == 'green' ? 'ON TRACK' : 'AT RISK'; ?></strong>
                                        </div>
                                        <?php if ($onTrackRiskDetails['hasRisks']): ?>
                                            <small class="d-block mt-1">
                                                <?php if ($onTrackRiskDetails['latePOLines'] > 0): ?>
                                                    • <?php echo $onTrackRiskDetails['latePOLines']; ?> late PO line(s)<br>
                                                <?php endif; ?>
                                                <?php if ($onTrackRiskDetails['overdueOps'] > 0): ?>
                                                    • <?php echo $onTrackRiskDetails['overdueOps']; ?> overdue operation(s)
                                                <?php endif; ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Manual Override -->
                                <select name="ontrack" id="ontrack" class="form-select">
                                    <?php 
                                    // Use automated status as default if no manual status set, otherwise use saved status
                                    $currentStatus = isset($order['ontrack']) ? $order['ontrack'] : (isset($automatedOnTrackStatus) ? $automatedOnTrackStatus : 'green');
                                    ?>
                                    <option value="green" <?php echo $currentStatus == 'green' ? 'selected' : ''; ?> class="text-success">✓ On Track</option>
                                    <option value="yellow" <?php echo $currentStatus == 'yellow' ? 'selected' : ''; ?> class="text-warning">⚠ At Risk</option>
                                    <option value="red" <?php echo $currentStatus == 'red' ? 'selected' : ''; ?> class="text-danger">✗ Off Track</option>
                                </select>
                                <small class="text-muted">Manual override available</small>
                                <?php if (isset($automatedOnTrackStatus) && isset($order['ontrack']) && $order['ontrack'] != $automatedOnTrackStatus): ?>
                                    <small class="text-info d-block mt-1">
                                        <i class="bi bi-info-circle"></i> Manual override active (automated suggests: <?php echo $automatedOnTrackStatus == 'green' ? 'ON TRACK' : 'AT RISK'; ?>)
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="wistatus" class="form-label fw-bold">
                                    <i class="bi bi-pencil-square text-primary me-1"></i>WI Status
                                </label>
                                <textarea name="wistatus" 
                                          class="form-control" 
                                          id="wistatus"
                                          rows="2"
                                          placeholder="Enter WI status information..."><?php echo htmlspecialchars($order['wistatus'] ?? ''); ?></textarea>
                                <small class="text-muted">Track Work Instruction status for this order</small>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <?php if(!$hideLegacyCheckpoints): ?>
                                <!-- Only show these checkpoints for M1 orders if planning is not complete -->
                                <label class="form-label fw-bold text-secondary mb-2">Process Checkpoints</label>
                                <div class="d-flex gap-3 flex-wrap mb-3">
                                    <div class="checkbox-wrapper">
                                        <input type="checkbox" name="poreview" id="poreview" value="1" 
                                               <?php echo (isset($order['poreview']) && $order['poreview'] == 1) ? 'checked' : ''; ?>>
                                        <label for="poreview">PO Review</label>
                                    </div>
                                    <div class="checkbox-wrapper">
                                        <input type="checkbox" name="clearforplanning" id="clearforplanning" value="1" 
                                               <?php echo (isset($order['clearforplanning']) && $order['clearforplanning'] == 1) ? 'checked' : ''; ?>>
                                        <label for="clearforplanning">Clear for Planning</label>
                                    </div>
                                    <div class="checkbox-wrapper">
                                        <input type="checkbox" name="planningcomplete" id="planningcomplete" value="1" 
                                               <?php echo (isset($order['planningcomplete']) && $order['planningcomplete'] == 1) ? 'checked' : ''; ?>>
                                        <label for="planningcomplete">Planning Complete</label>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Expedite and Early Delivery Controls -->
                                <div class="d-flex gap-3 flex-wrap">
                                    <div class="checkbox-wrapper">
                                        <input type="checkbox" name="expedite" id="expedite" value="1" 
                                               <?php echo (isset($order['expedite']) && $order['expedite'] == 1) ? 'checked' : ''; ?>>
                                        <label for="expedite">
                                            <i class="bi bi-lightning-fill text-warning me-1"></i>Expedite Requested
                                        </label>
                                    </div>
                                    <div class="checkbox-wrapper">
                                        <input type="checkbox" name="earlydelivery" id="earlydelivery" value="1" 
                                               <?php echo (isset($order['earlydelivery']) && $order['earlydelivery'] == 1) ? 'checked' : ''; ?>>
                                        <label for="earlydelivery">
                                            <i class="bi bi-calendar-check-fill text-success me-1"></i>Early Delivery Authorized
                                        </label>
                                    </div>
                                    <?php if($isOrderClosed): ?>
                                    <div class="checkbox-wrapper" style="background: #f8d7da; border: 1px solid #dc3545;">
                                        <input type="checkbox" disabled checked>
                                        <label style="color: #721c24;">
                                            <i class="bi bi-lock-fill text-danger me-1"></i>Order Closed (ERP Status)
                                        </label>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- Standard Edit Form for non-M1 orders -->
        <?php include __DIR__ . '/partials/edit-form.php'; ?>
        <?php endif; ?>
        
        <!-- Purchase Order Lines for Parts Awaiting Delivery - Only show if order exists in M1 -->
        <?php if(!empty($salesOrderInfo['ompSalesOrderID'])): ?>
        <?php include __DIR__ . '/partials/purchase-order-lines.php'; ?>
        <?php endif; ?>
        
        <!-- Parts Awaiting Purchase - Only show if order exists in M1 -->
        <?php if(!empty($salesOrderInfo['ompSalesOrderID'])): ?>
        <?php include __DIR__ . '/partials/parts-awaiting-purchase.php'; ?>
        <?php endif; ?>
        
        <!-- Sales Order Delivery Details - Only show if order exists in M1 -->
        <?php if(!empty($salesOrderInfo['ompSalesOrderID'])): ?>
        <?php include __DIR__ . '/partials/sales-order-lines.php'; ?>
        <?php endif; ?>
    </div>
    
    <!-- Scroll to top button -->
    <button class="scroll-top-btn" onclick="scrollToTop()">
        <i class="bi bi-arrow-up-short" style="font-size: 1.5rem;"></i>
    </button>
    
    <!-- Fixed Order Navigation Arrows -->
    <?php if($adjacentOrders['prev']): ?>
    <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['prev']); ?>" 
       class="order-nav-btn order-nav-fixed order-nav-left" 
       title="Previous Order: <?php echo htmlspecialchars($adjacentOrders['prev']); ?> (Press ←)">
        <i class="bi bi-chevron-left" style="font-size: 1.5rem;"></i>
    </a>
    <?php endif; ?>
    
    <?php if($adjacentOrders['next']): ?>
    <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['next']); ?>" 
       class="order-nav-btn order-nav-fixed order-nav-right" 
       title="Next Order: <?php echo htmlspecialchars($adjacentOrders['next']); ?> (Press →)">
        <i class="bi bi-chevron-right" style="font-size: 1.5rem;"></i>
    </a>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php include __DIR__ . '/../components/order-scripts.php'; ?>
    <script src="breakout-game.js"></script>
</body>
</html>