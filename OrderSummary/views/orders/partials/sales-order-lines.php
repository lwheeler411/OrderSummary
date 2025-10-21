<?php
// /views/orders/partials/sales-order-lines.php
// Sales order lines partial view - REFORMATTED VERSION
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
                // NRE lines have part ID equals 'NRE'
                $isNRE = ($line['omlPartID'] == 'NRE');
                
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
                    <div class="delivery-info-grid mb-3">
                        <div class="delivery-info-card">
                            <div class="delivery-card-icon text-primary">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <div class="delivery-card-content">
                                <div class="delivery-card-label">Stock On Hand</div>
                                <div class="delivery-card-value <?php echo $stockInfo['imrQuantityOnHand'] > 0 ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo number_format($stockInfo['imrQuantityOnHand'], 2); ?>
                                </div>
                                <div class="delivery-card-sublabel">In Inventory</div>
                            </div>
                        </div>
                        
                        <div class="delivery-info-card">
                            <div class="delivery-card-icon text-info">
                                <i class="bi bi-check-square"></i>
                            </div>
                            <div class="delivery-card-content">
                                <div class="delivery-card-label">Allocated</div>
                                <div class="delivery-card-value">
                                    <?php echo number_format($stockInfo['omdQuantityAllocated'], 2); ?>
                                </div>
                                <div class="delivery-card-sublabel">
                                    (<?php echo number_format($lineData['availableQty'], 2); ?> available)
                                </div>
                            </div>
                        </div>
                        
                        <div class="delivery-info-card">
                            <div class="delivery-card-icon text-warning">
                                <i class="bi bi-cart-check"></i>
                            </div>
                            <div class="delivery-card-content">
                                <div class="delivery-card-label">Order Quantity</div>
                                <div class="delivery-card-value">
                                    <?php echo number_format($lineData['orderQty'], 2); ?>
                                </div>
                                <div class="delivery-card-sublabel">Ordered</div>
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
                    
                    <!-- Sales Order Line Item Status Field -->
                    <div class="mt-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-chat-left-text text-primary me-1"></i>Sales Order Line Item Status
                        </label>
                        <input type="text" 
                               class="form-control line-status-input" 
                               data-sales-order-id="<?php echo htmlspecialchars($salesOrderInfo['ompSalesOrderID']); ?>"
                               data-line-id="<?php echo $line['omlSalesOrderLineID']; ?>"
                               value="<?php echo htmlspecialchars($line['uomlSalesOrderLineStatus'] ?? ''); ?>"
                               placeholder="Add status and notes for this line...">
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> Updates M1 Sales Order Line record
                            </small>
                        </div>
                        <div class="line-status-feedback text-success mt-1" style="display: none;">
                            <i class="bi bi-check-circle-fill"></i> Saved to M1
                        </div>
                    </div>
                    
                    <!-- WI Status Field -->
                    <div class="mt-3">
                        <label class="form-label fw-bold">
                            <i class="bi bi-clipboard-check text-success me-1"></i>WI Status
                        </label>
                        <?php 
                        $lineId = $line['omlSalesOrderLineID'];
                        $wiStatusValue = isset($lineDetails[$lineId]) ? $lineDetails[$lineId]['osdWIStatus'] : '';
                        $lastUpdated = isset($lineDetails[$lineId]) ? $lineDetails[$lineId]['osdLastUpdated'] : null;
                        $updatedBy = isset($lineDetails[$lineId]) ? $lineDetails[$lineId]['osdUpdatedBy'] : null;
                        ?>
                        <input type="text" 
                               class="form-control wi-status-input" 
                               data-order-number="<?php echo htmlspecialchars($order['ordernumber']); ?>"
                               data-line-id="<?php echo $lineId; ?>"
                               value="<?php echo htmlspecialchars($wiStatusValue); ?>"
                               placeholder="Enter WI Status for this line...">
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <small class="text-muted">Work instruction status and updates</small>
                            <?php if($lastUpdated): ?>
                                <small class="text-muted fst-italic">
                                    Last updated: <?php echo date_format($lastUpdated, 'Y-m-d H:i'); ?>
                                    <?php if($updatedBy): ?>by <?php echo htmlspecialchars($updatedBy); ?><?php endif; ?>
                                </small>
                            <?php endif; ?>
                        </div>
                        <div class="wi-status-feedback text-success mt-1" style="display: none;">
                            <i class="bi bi-check-circle-fill"></i> Saved
                        </div>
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
/* Line item specific styles */
.line-item-summary {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.line-badges {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

/* Delivery Detail Card Grid - separate from header info-grid */
.delivery-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.delivery-info-card {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 1rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: all 0.3s ease;
}

.delivery-info-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.delivery-card-icon {
    font-size: 2rem;
    opacity: 0.8;
}

.delivery-card-content {
    flex: 1;
}

.delivery-card-label {
    font-size: 0.75rem;
    color: #6c757d;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 0.25rem;
}

.delivery-card-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: #212529;
}

.delivery-card-sublabel {
    font-size: 0.75rem;
    color: #6c757d;
    margin-top: 0.25rem;
}

/* Line item content visibility */
.line-item-content {
    display: none;
    padding: 1.5rem;
    background: white;
    border-top: 1px solid #dee2e6;
}

.line-item-content.show {
    display: block;
}
</style>

<script>
function toggleLineItem(element) {
    const lineId = element.getAttribute('data-line-id');
    const content = document.getElementById(lineId);
    const icon = element.querySelector('.collapse-icon');
    
    if (content.classList.contains('show')) {
        content.classList.remove('show');
        icon.classList.add('collapsed');
    } else {
        content.classList.add('show');
        icon.classList.remove('collapsed');
    }
}

// Auto-save WI Status with debounce
let wiStatusTimeouts = {};

// Auto-save Line Status with debounce
let lineStatusTimeouts = {};

document.addEventListener('DOMContentLoaded', function() {
    // Attach event listeners to all WI Status inputs
    document.querySelectorAll('.wi-status-input').forEach(function(input) {
        input.addEventListener('input', function() {
            const orderNumber = this.getAttribute('data-order-number');
            const lineId = this.getAttribute('data-line-id');
            const wiStatus = this.value;
            const feedbackEl = this.parentElement.querySelector('.wi-status-feedback');
            
            // Clear existing timeout for this input
            if (wiStatusTimeouts[lineId]) {
                clearTimeout(wiStatusTimeouts[lineId]);
            }
            
            // Set new timeout (debounce for 1 second)
            wiStatusTimeouts[lineId] = setTimeout(function() {
                saveWIStatus(orderNumber, lineId, wiStatus, feedbackEl);
            }, 1000);
        });
    });
    
    // Attach event listeners to all Line Status inputs
    document.querySelectorAll('.line-status-input').forEach(function(input) {
        input.addEventListener('input', function() {
            const salesOrderId = this.getAttribute('data-sales-order-id');
            const lineId = this.getAttribute('data-line-id');
            const status = this.value;
            const feedbackEl = this.parentElement.querySelector('.line-status-feedback');
            
            // Clear existing timeout for this input
            if (lineStatusTimeouts[lineId]) {
                clearTimeout(lineStatusTimeouts[lineId]);
            }
            
            // Set new timeout (debounce for 1 second)
            lineStatusTimeouts[lineId] = setTimeout(function() {
                saveLineStatus(salesOrderId, lineId, status, feedbackEl);
            }, 1000);
        });
    });
});

function saveWIStatus(orderNumber, lineId, wiStatus, feedbackEl) {
    // Show saving indicator
    if (feedbackEl) {
        feedbackEl.style.display = 'none';
    }
    
    // Send AJAX request - correct path from views/orders/partials to controllers
    fetch('../../../controllers/LineDetailsController.php?action=updateWIStatus', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            orderNumber: orderNumber,
            lineId: parseInt(lineId),
            wiStatus: wiStatus,
            updatedBy: 'Web User'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success feedback
            if (feedbackEl) {
                feedbackEl.style.display = 'block';
                feedbackEl.classList.remove('text-danger');
                feedbackEl.classList.add('text-success');
                feedbackEl.innerHTML = '<i class="bi bi-check-circle-fill"></i> Saved';
                
                // Hide after 2 seconds
                setTimeout(function() {
                    feedbackEl.style.display = 'none';
                }, 2000);
            }
        } else {
            // Show error feedback
            if (feedbackEl) {
                feedbackEl.style.display = 'block';
                feedbackEl.classList.remove('text-success');
                feedbackEl.classList.add('text-danger');
                feedbackEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Error saving';
            }
            console.error('Error saving WI Status:', data.error);
        }
    })
    .catch(error => {
        // Show error feedback
        if (feedbackEl) {
            feedbackEl.style.display = 'block';
            feedbackEl.classList.remove('text-success');
            feedbackEl.classList.add('text-danger');
            feedbackEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Error saving';
        }
        console.error('Error:', error);
    });
}

function saveLineStatus(salesOrderId, lineId, status, feedbackEl) {
    // Hide feedback initially
    if (feedbackEl) {
        feedbackEl.style.display = 'none';
    }
    
    // Send AJAX request - correct path from views/orders/partials to controllers
    fetch('../../../controllers/OperationController.php?action=updateLineStatus', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            salesOrderId: salesOrderId,
            lineId: parseInt(lineId),
            status: status
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success feedback
            if (feedbackEl) {
                feedbackEl.style.display = 'block';
                feedbackEl.classList.remove('text-danger');
                feedbackEl.classList.add('text-success');
                feedbackEl.innerHTML = '<i class="bi bi-check-circle-fill"></i> Saved to M1';
                
                // Hide after 2 seconds
                setTimeout(function() {
                    feedbackEl.style.display = 'none';
                }, 2000);
            }
        } else {
            // Show error feedback
            if (feedbackEl) {
                feedbackEl.style.display = 'block';
                feedbackEl.classList.remove('text-success');
                feedbackEl.classList.add('text-danger');
                feedbackEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Error: ' + data.error;
            }
            console.error('Error saving line status:', data.error);
        }
    })
    .catch(error => {
        // Show error feedback
        if (feedbackEl) {
            feedbackEl.style.display = 'block';
            feedbackEl.classList.remove('text-success');
            feedbackEl.classList.add('text-danger');
            feedbackEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Save failed';
        }
        console.error('Error:', error);
    });
}
</script>
