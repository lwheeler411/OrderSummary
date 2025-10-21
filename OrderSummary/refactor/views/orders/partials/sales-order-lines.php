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
            ?>
            <div class="line-item-collapsible">
                <div class="line-item-header-new <?php echo $lineData['hasIssues'] ? 'has-issues' : ''; ?>" 
                     onclick="toggleLineItem(this)" data-line-id="line-<?php echo $line['omlSalesOrderLineID']; ?>">
                    <div class="line-item-summary">
                        <span class="line-number-compact">
                            SO Line Delivery: <?php echo htmlspecialchars($line['omlSalesOrderLineID']); ?> 
                            <br/> PO Line: <?php echo htmlspecialchars($line['uomlCustPOLine']); ?>
                        </span>
                        
                        <div class="line-part-info">
                            <span class="line-part-number"><?php echo htmlspecialchars($line['omlPartID']); ?></span>
                            <span class="line-part-desc"><?php echo htmlspecialchars($line['omlPartShortDescription']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Forecast Date</span>
                            <div class="info-value"><?php echo htmlspecialchars(rtrim($delivery['omdDeliveryDate'], '00:00:00')); ?></div>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Contract Date</span>
                            <div class="info-value">
                                <?php if(empty($delivery['uomdContractDate'])): ?>
                                    <span class="alert-badge danger">No Contract Date</span>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($lineData['contractDate']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <!-- Stock badge in header -->
                        <?php if($stockInfo['imrQuantityOnHand'] <= 0): ?>
                            <span class="badge bg-danger ms-2">
                                <i class="bi bi-box-seam"></i> No Stock
                            </span>
                        <?php elseif($stockInfo['imrQuantityOnHand'] < $lineData['orderQty']): ?>
                            <span class="badge bg-warning text-dark ms-2">
                                <i class="bi bi-box-seam"></i> Low Stock
                            </span>
                        <?php else: ?>
                            <span class="badge bg-success ms-2">
                                <i class="bi bi-box-seam"></i> In Stock
                            </span>
                        <?php endif; ?>
                        
                        <?php if($lineData['isOverdue']): ?>
                            <span class="badge bg-white text-danger ms-2">
                                <i class="bi bi-exclamation-triangle-fill"></i> Overdue
                            </span>
                        <?php endif; ?>
                        <?php if($delivery['uomdShippingHold']): ?>
                            <span class="badge bg-white text-danger ms-2">
                                <i class="bi bi-stop-circle-fill"></i> Ship Hold
                            </span>
                        <?php endif; ?>
                    </div>
                    <i class="bi bi-chevron-down collapse-icon collapsed"></i>
                </div>
                
                <div class="line-item-content" id="line-<?php echo $line['omlSalesOrderLineID']; ?>">
                    <div class="info-grid">
                        <!-- Stock Information -->
                        <div class="info-item">
                            <span class="info-label">Stock On Hand <br/>in inventory</span>
                            <div class="info-value">
                                <?php 
                                $stockQty = number_format($stockInfo['imrQuantityOnHand'], 2);
                                $stockClass = $stockInfo['imrQuantityOnHand'] > 0 ? 'text-success' : 'text-danger';
                                ?>
                                <span class="<?php echo $stockClass; ?> fw-bold">
                                    <i class="bi bi-box-seam me-1"></i><?php echo $stockQty; ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Allocated Information -->
                        <div class="info-item">
                            <span class="info-label">Allocated <br/> to this delivery line</span>
                            <div class="info-value">
                                <?php 
                                $allocatedQty = number_format($stockInfo['omdQuantityAllocated'], 2);
                                $availableClass = $lineData['availableQty'] > 0 ? 'text-success' : 'text-warning';
                                ?>
                                <span class="fw-bold">
                                    <?php echo $allocatedQty; ?>
                                </span>
                                <small class="<?php echo $availableClass; ?> ms-2">
                                    (<?php echo number_format($lineData['availableQty'], 2); ?> available)
                                </small>
                            </div>
                        </div>
                        
                        <!-- Order Quantity -->
                        <div class="info-item">
                            <span class="info-label">Order Quantity</span>
                            <div class="info-value">
                                <?php 
                                $needsStock = $lineData['orderQty'] > $stockInfo['omdQuantityAllocated'];
                                ?>
                                <span class="fw-bold <?php echo $needsStock ? 'text-warning' : ''; ?>">
                                    <?php echo number_format($lineData['orderQty'], 2); ?>
                                    <?php if($needsStock): ?>
                                        <i class="bi bi-exclamation-triangle-fill ms-1" 
                                           title="Insufficient available stock"></i>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <?php if($lineData['orderQty'] > $stockInfo['omdQuantityAllocated']): ?>
                        <div class="alert alert-warning mt-3" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Stock Alert:</strong> 
                            Available quantity (<?php echo number_format($stockInfo['omdQuantityAllocated'], 2); ?>) 
                            is less than order quantity (<?php echo number_format($lineData['orderQty'], 2); ?>). 
                            Short by <?php echo number_format($lineData['orderQty'] - $stockInfo['omdQuantityAllocated'], 2); ?> units.
                        </div>
                    <?php endif; ?>
                    
                    <?php if($delivery['uomdShippingHold']): ?>
                    <div class="alert alert-danger mt-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <strong>Ship Hold:</strong> <?php echo htmlspecialchars($delivery['uomdShipHoldReasons']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if($lineData['isOverdue']): ?>
                    <div class="alert alert-warning mt-3" role="alert">
                        <i class="bi bi-clock-fill me-2"></i>
                        <strong>Warning:</strong> This line has one or more overdue jobs
                    </div>
                    <?php endif; ?>
                    
                    <div class="mt-3">
                        <label class="form-label fw-bold">Comments</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($line['uomlSalesOrderLineStatus'] ?? ''); ?>">
                    </div>
                    
                    <?php
                    // Job details for this line
                    include __DIR__ . '/job-details.php';
                    ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>
</div>