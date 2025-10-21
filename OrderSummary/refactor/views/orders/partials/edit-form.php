<?php
// /views/orders/partials/edit-form.php
// Edit form partial view
// Requires: $order, $isOrderClosed
?>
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
                        <textarea name="overallorderstatus" 
                                  class="form-control" 
                                  id="overallorderstatus"><?php echo htmlspecialchars($order['overallorderstatus'] ?? ''); ?></textarea>
                    </div>
                    <div class="col-md-4">
                        <label for="ontrack" class="form-label fw-bold">
                            <i class="bi bi-speedometer2 text-primary me-1"></i>On Track Status
                        </label>
                        <select name="ontrack" id="ontrack" class="form-select">
                            <option value="green" <?php echo (isset($order['ontrack']) && $order['ontrack'] == 'green') || !isset($order['ontrack']) ? 'selected' : ''; ?> class="text-success">✓ On Track</option>
                            <option value="yellow" <?php echo (isset($order['ontrack']) && $order['ontrack'] == 'yellow') ? 'selected' : ''; ?> class="text-warning">⚠ At Risk</option>
                            <option value="red" <?php echo (isset($order['ontrack']) && $order['ontrack'] == 'red') ? 'selected' : ''; ?> class="text-danger">✗ Off Track</option>
                        </select>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <label class="form-label fw-bold text-secondary mb-2">Process Checkpoints</label>
                        <div class="d-flex gap-3 flex-wrap">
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
                            <div class="checkbox-wrapper" style="background: #fff3cd; border: 1px solid #ffc107;">
                                <input type="checkbox" name="expedite" id="expedite" value="1" 
                                       <?php echo (isset($order['expedite']) && $order['expedite'] == 1) ? 'checked' : ''; ?>>
                                <label for="expedite">
                                    <i class="bi bi-clock-fill text-danger me-1"></i>Expedite Requested
                                </label>
                            </div>
                            <div class="checkbox-wrapper" style="background: #fff3cd; border: 1px solid #ffc107;">
                                <input type="checkbox" name="earlydelivery" id="earlydelivery" value="1" 
                                       <?php echo (isset($order['earlydelivery']) && $order['earlydelivery'] == 1) ? 'checked' : ''; ?>>
                                <label for="earlydelivery" style="color: #856404;">
                                    <i class="bi bi-clock-fill text-success me-1"></i>Early Delivery Authorized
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