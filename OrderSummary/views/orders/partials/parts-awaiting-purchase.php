<?php
// /views/orders/partials/parts-awaiting-purchase.php
// Parts Awaiting Purchase Card - Shows parts that need to be ordered
?>

<!-- Parts Awaiting Purchase -->
<div class="card shadow-sm mb-4">
    <div class="card-header card-header-collapsible" data-bs-toggle="collapse" data-bs-target="#partsAwaitingPurchaseCollapse" aria-expanded="true">
        <div class="card-title-text">
            <i class="bi bi-cart3 me-2"></i>
            Parts Awaiting Purchase
            <?php if (!empty($partsAwaitingPurchase)): ?>
                <span class="badge bg-warning text-dark ms-2">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <?php echo count($partsAwaitingPurchase); ?> Part<?php echo count($partsAwaitingPurchase) != 1 ? 's' : ''; ?> Need PO
                </span>
            <?php else: ?>
                <span class="badge bg-success ms-2">
                    <i class="bi bi-check-circle-fill"></i>
                    All Ordered
                </span>
            <?php endif; ?>
        </div>
        <i class="bi bi-chevron-down collapse-icon ms-auto"></i>
    </div>
    <div class="collapse show" id="partsAwaitingPurchaseCollapse">
        <div class="card-body">
            <?php if (empty($partsAwaitingPurchase)): ?>
                <div class="alert alert-success mb-0" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <strong>All parts have been ordered!</strong> No parts awaiting purchase for this sales order.
                </div>
            <?php else: ?>
                <div class="alert alert-warning mb-3">
                    <strong><i class="bi bi-exclamation-triangle-fill"></i> Action Required</strong>
                    <p class="mb-0 mt-2 small">
                        The following parts are needed for jobs but have not been ordered yet. Purchase orders should be created for these parts.
                    </p>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="table-dark">
                            <tr>
                                <th>Part ID</th>
                                <th>Job ID</th>
                                <th class="text-end">Qty To Order</th>
                                <th class="text-end">On Hand</th>
                                <th class="text-end">Allocated</th>
                                <th class="text-end">To Inspect</th>
                                <th class="text-end">On Order</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $criticalShortageCount = 0;
                            
                            foreach ($partsAwaitingPurchase as $part): 
                                $qtyToOrder = floatval($part['QtyToOrder'] ?? 0);
                                $qtyOnHand = floatval($part['imrQuantityOnHand'] ?? 0);
                                $qtyAllocated = floatval($part['TotalAllocations'] ?? 0);
                                $qtyToInspect = floatval($part['imrQuantityToInspect'] ?? 0);
                                $qtyOnOrder = floatval($part['imrQuantityOnOrderPurchases'] ?? 0);
                                
                                // Mark as critical if we have zero stock and nothing incoming
                                $isCritical = ($qtyOnHand <= 0 && $qtyToInspect <= 0 && $qtyOnOrder <= 0);
                                if ($isCritical) {
                                    $criticalShortageCount++;
                                }
                            ?>
                                <tr class="<?php echo $isCritical ? 'table-danger' : 'table-warning'; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($part['jmmPartID'] ?? 'N/A'); ?></strong>
                                    </td>
                                    <td>
                                        <?php echo !empty($part['jmmJobID']) ? htmlspecialchars($part['jmmJobID']) : '<em class="text-muted">Safety Stock</em>'; ?>
                                    </td>
                                    <td class="text-end">
                                        <strong class="text-primary"><?php echo number_format($qtyToOrder, 2); ?></strong>
                                    </td>
                                    <td class="text-end <?php echo $qtyOnHand <= 0 ? 'text-danger fw-bold' : ''; ?>">
                                        <?php echo number_format($qtyOnHand, 2); ?>
                                        <?php if ($qtyOnHand <= 0): ?>
                                            <i class="bi bi-exclamation-triangle-fill ms-1"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php echo number_format($qtyAllocated, 2); ?>
                                    </td>
                                    <td class="text-end">
                                        <?php echo number_format($qtyToInspect, 2); ?>
                                    </td>
                                    <td class="text-end">
                                        <?php echo number_format($qtyOnOrder, 2); ?>
                                    </td>
                                    <td>
                                        <?php if ($isCritical): ?>
                                            <span class="badge bg-danger">
                                                <i class="bi bi-exclamation-octagon-fill"></i> CRITICAL - No Stock
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">
                                                <i class="bi bi-exclamation-triangle-fill"></i> Low Stock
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
                        <div class="card text-center border-warning">
                            <div class="card-body">
                                <h3 class="text-warning"><?php echo count($partsAwaitingPurchase); ?></h3>
                                <p class="mb-0 small">Total Parts<br/>Needing Purchase</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card text-center border-danger">
                            <div class="card-body">
                                <h3 class="text-danger"><?php echo $criticalShortageCount; ?></h3>
                                <p class="mb-0 small">Critical Shortages<br/>(Zero Stock)</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if ($criticalShortageCount > 0): ?>
                <div class="alert alert-danger mt-3" role="alert">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i>
                    <strong>Critical:</strong> <?php echo $criticalShortageCount; ?> part<?php echo $criticalShortageCount != 1 ? 's have' : ' has'; ?> zero stock. Create purchase orders immediately.
                </div>
                <?php endif; ?>
                
                <div class="alert alert-info mt-3 mb-0">
                    <small>
                        <strong><i class="bi bi-info-circle"></i> What This Means:</strong>
                        <ul class="mb-0 mt-1">
                            <li><strong>Qty To Order</strong> is calculated as: (Allocated + Min Stock) - (On Hand + To Inspect + On Order)</li>
                            <li><strong class="text-danger">Red rows</strong> indicate critical shortages (zero stock, nothing inspecting, nothing on order)</li>
                            <li><strong class="text-warning">Yellow rows</strong> indicate parts that need ordering to cover allocations and safety stock</li>
                            <li><strong>Safety Stock</strong> items maintain minimum inventory levels even without job allocations</li>
                            <li>Create purchase orders for the "Qty To Order" amount to prevent production delays</li>
                        </ul>
                    </small>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
