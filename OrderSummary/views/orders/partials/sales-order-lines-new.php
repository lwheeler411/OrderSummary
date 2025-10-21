<?php
// /views/orders/partials/sales-order-lines.php
// Sales order lines partial view
// Requires: $processedActiveLines, $shippingProgress, $orderService, $jobModel, $salesOrderInfo
?>
<div class="card">
    <div class="card-header card-header-collapsible collapsed" data-bs-toggle="collapse" data-bs-target="#salesOrderLinesCollapse" aria-expanded="false">
        <div class="card-title-text">
            <i class="bi bi-list-ul me-2"></i> Sales Order Delivery Details
            <?php if($shippingProgress['active'] > 0): ?>
                <span class="badge bg-white text-primary ms-2"><?php echo $shippingProgress['active']; ?> Active Lines</span>
            <?php endif; ?>
            <?php if($shippingProgress['shipped'] > 0): ?>
                <span class="badge bg-success ms-2"><?php echo $shippingProgress['shipped']; ?> Shipped Complete</span>
            <?php endif; ?>
        </div>
        <i class="bi bi-chevron-down collapse-icon collapsed"></i>
    </div>
    <div class="collapse" id="salesOrderLinesCollapse">
        <div class="card-body">
        <?php if($shippingProgress['active'] == 0): ?>
            <div class="alert alert-success" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <strong>All lines have been shipped complete!</strong> There are no active lines remaining for this order.
            </div>
        <?php else: ?>
            <?php foreach($processedActiveLines as $lineData): 
                $delivery = $lineData['delivery'];
                $line = $lineData['line'];
                $stockInfo = $lineData['stockInfo'];
                $jobs = $lineData['jobs'];
                
                // Determine if this is an NRE (Non-Recurring Engineering) line
                // NRE lines typically have delivery type 3 (service/NRE)
                $isNRE = ($delivery['omdDeliveryType'] == 3);
                
                // Stock status - only show for non-NRE items
                $showStockBadge = !$isNRE;
                $hasNoStock = $showStockBadge && ($stockInfo['imrQuantityOnHand'] <= 0);
                $hasLowStock = $showStockBadge && !$hasNoStock && ($stockInfo['imrQuantityOnHand'] < $lineData['orderQty']);
                $hasGoodStock = $showStockBadge && !$hasNoStock && !$hasLowStock;
                
                // Overdue status - only check for non-NRE items with jobs
                $showOverdueBadge = !$isNRE && $lineData['isOverdue'];
                
                // Determine if line has issues
                $hasIssues = $lineData['hasIssues'] || ($showOverdueBadge && $lineData['isOverdue']);
            ?>
            <div class="line-item-collapsible">
                <!-- Line Item Header -->
                <div class="line-item-header-new <?php echo $hasIssues ? 'has-issues' : ''; ?>" 
                     onclick="toggleLineItem(this)" data-line-id="line-<?php echo $line['omlSalesOrderLineID']; ?>">
                    <div class="line-item-summary">
                        <!-- Line Numbers -->
                        <div class="line-number-compact">
                            <strong>SO Line:</strong> <?php echo htmlspecialchars($line['omlSalesOrderLineID']); ?>
                            <?php if(!empty($line['uomlCustPOLine'])): ?>
                                <br/><strong>PO Line:</strong> <?php echo htmlspecialchars($line['uomlCustPOLine']); ?>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Part Information -->
                        <div class="line-part-info">
                            <div class="line-part-number">
                                <?php echo htmlspecialchars($line['omlPartID']); ?>
                                <?php if($isNRE): ?>
                                    <span class="badge bg-info text-white ms-2">NRE</span>
                                <?php endif; ?>
                            </div>
                            <div class="line-part-desc"><?php echo htmlspecialchars($line['omlPartShortDescription']); ?></div>
                        </div>
                        
                        <!-- Dates -->
                        <div class="info-item">
                            <span class="info-label">Forecast Date</span>
                            <div class="info-value">
                                <?php 
                                $forecastDate = rtrim($delivery['omdDeliveryDate'] ?? '', '00:00:00');
                                echo htmlspecialchars($forecastDate ?: 'Not Set');
                                ?>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">Contract Date</span>
                            <div class="info-value">
                                <?php if(empty($delivery['uomdContractDate'])): ?>
                                    <span class="badge bg-danger">No Contract Date</span>
                                <?php else: ?>
                                    <?php 
                                    $contractDate = rtrim($lineData['contractDate'], '00:00:00');
                                    $isContractOverdue = strtotime($contractDate) < strtotime('today');
                                    ?>
                                    <span class="<?php echo $isContractOverdue ? 'text-danger fw-bold' : ''; ?>">
                                        <?php echo htmlspecialchars($contractDate); ?>
                                        <?php if($isContractOverdue): ?>
                                            <i class="bi bi-exclamation-triangle-fill ms-1"></i>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Status Badges -->
                        <div class="line-badges">
                            <?php if($showStockBadge): ?>
                                <?php if($hasNoStock): ?>
                                    <span class="badge bg-danger">
                                        <i class="bi bi-box-seam"></i> No Stock
                                    </span>
                                <?php elseif($hasLowStock): ?>
                                    <span class="badge bg-warning text-dark">
                                        <i class="bi bi-box-seam"></i> Low Stock
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-check-circle-fill"></i> In Stock
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <?php if($showOverdueBadge): ?>
                                <span class="badge bg-danger">
                                    <i class="bi bi-exclamation-triangle-fill"></i> Job Overdue
                                </span>
                            <?php endif; ?>
                            
                            <?php if($delivery['uomdShippingHold']): ?>
                                <span class="badge bg-danger">
                                    <i class="bi bi-stop-circle-fill"></i> Ship Hold
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <i class="bi bi-chevron-down collapse-icon collapsed"></i>
                </div>
                
                <!-- Line Item Expanded Content -->
                <div class="line-item-content" id="line-<?php echo $line['omlSalesOrderLineID']; ?>">
                    
                    <!-- Quantity and Stock Grid -->
                    <?php if(!$isNRE): ?>
                    <div class="info-grid mb-3">
                        <div class="info-card">
                            <div class="info-card-icon text-primary">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <div class="info-card-content">
                                <div class="info-card-label">Stock On Hand</div>
                                <div class="info-card-value <?php echo $stockInfo['imrQuantityOnHand'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo number_format($stockInfo['imrQuantityOnHand'], 2); ?>
                                </div>
                                <div class="info-card-sublabel">In Inventory</div>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-card-icon text-info">
                                <i class="bi bi-check-square"></i>
                            </div>
                            <div class="info-card-content">
                                <div class="info-card-label">Allocated</div>
                                <div class="info-card-value">
                                    <?php echo number_format($stockInfo['omdQuantityAllocated'], 2); ?>
                                </div>
                                <div class="info-card-sublabel">
                                    (<?php echo number_format($lineData['availableQty'], 2); ?> available)
                                </div>
                            </div>
                        </div>
                        
                        <div class="info-card">
                            <div class="info-card-icon text-warning">
                                <i class="bi bi-cart-check"></i>
                            </div>
                            <div class="info-card-content">
                                <div class="info-card-label">Order Quantity</div>
                                <div class="info-card-value">
                                    <?php echo number_format($lineData['orderQty'], 2); ?>
                                </div>
                                <div class="info-card-sublabel">Ordered</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Stock Alert -->
                    <?php if($lineData['orderQty'] > $stockInfo['omdQuantityAllocated']): ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Stock Shortage:</strong> 
                            Need <?php echo number_format($lineData['orderQty'], 2); ?> units, 
                            but only <?php echo number_format($stockInfo['omdQuantityAllocated'], 2); ?> available. 
                            <strong>Short by <?php echo number_format($lineData['orderQty'] - $stockInfo['omdQuantityAllocated'], 2); ?> units.</strong>
                        </div>
                    <?php endif; ?>
                    <?php else: ?>
                    <!-- NRE Line Info -->
                    <div class="alert alert-info" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <strong>Non-Recurring Engineering (NRE) Line:</strong> 
                        This is a service/NRE line. Stock tracking and job scheduling do not apply.
                        <?php if(!empty($delivery['omdAmountToInvoice'])): ?>
                            <br/>Amount: $<?php echo number_format($delivery['omdAmountToInvoice'], 2); ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Shipping Hold Alert -->
                    <?php if($delivery['uomdShippingHold']): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-stop-circle-fill me-2"></i>
                        <strong>Shipping Hold Active:</strong> 
                        <?php echo htmlspecialchars($delivery['uomdShipHoldReasons'] ?? 'No reason specified'); ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Overdue Jobs Alert -->
                    <?php if($showOverdueBadge): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-clock-fill me-2"></i>
                        <strong>Overdue Jobs:</strong> This line has one or more jobs past their due date.
                    </div>
                    <?php endif; ?>
                    
                    <!-- Comments Field -->
                    <div class="mt-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-chat-left-text text-primary me-1"></i>Line Comments
                        </label>
                        <input type="text" 
                               class="form-control" 
                               value="<?php echo htmlspecialchars($line['uomlSalesOrderLineStatus'] ?? ''); ?>"
                               placeholder="Add comments specific to this line...">
                        <small class="text-muted">Line-specific notes and status updates</small>
                    </div>
                    
                    <?php
                    // Job details for this line - only show for non-NRE items
                    if (!$isNRE) {
                        include __DIR__ . '/job-details.php';
                    }
                    ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>
</div>

<style>
/* Enhanced styling for line items */
.line-item-collapsible {
    margin-bottom: 1rem;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.line-item-collapsible:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.line-item-header-new {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 1rem;
    cursor: pointer;
    transition: background 0.3s ease;
}

.line-item-header-new:hover {
    background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
}

.line-item-header-new.has-issues {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    border-left: 4px solid #ffc107;
}

.line-item-summary {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.line-number-compact {
    font-size: 0.9rem;
    color: #495057;
    min-width: 120px;
}

.line-part-info {
    flex: 1;
    min-width: 200px;
}

.line-part-number {
    font-size: 1.1rem;
    font-weight: 600;
    color: #212529;
    margin-bottom: 0.25rem;
}

.line-part-desc {
    font-size: 0.875rem;
    color: #6c757d;
}

.info-item {
    text-align: center;
}

.info-label {
    display: block;
    font-size: 0.75rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.25rem;
}

.info-value {
    font-size: 0.95rem;
    font-weight: 600;
    color: #212529;
}

.line-badges {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.line-item-content {
    padding: 1.5rem;
    background: white;
    display: none;
    border-top: 1px solid #dee2e6;
}

.line-item-content.show {
    display: block;
}

/* Info Cards Grid */
.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.info-card {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: all 0.3s ease;
}

.info-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.info-card-icon {
    font-size: 2rem;
    opacity: 0.8;
}

.info-card-content {
    flex: 1;
}

.info-card-label {
    font-size: 0.75rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.25rem;
}

.info-card-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #212529;
}

.info-card-sublabel {
    font-size: 0.75rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

.collapse-icon {
    transition: transform 0.3s ease;
    font-size: 1.25rem;
    color: #6c757d;
}

.collapse-icon.collapsed {
    transform: rotate(0deg);
}

.collapse-icon:not(.collapsed) {
    transform: rotate(180deg);
}
</style>
