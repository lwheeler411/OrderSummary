<?php
// /views/orders/edit-form.php
// This partial view receives $order from the parent view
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
            <form action="/viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($order['ordernumber']); ?>" method="POST">
                <input type="hidden" name="ordernumber" value="<?php echo htmlspecialchars($order['ordernumber']); ?>">
                
                <div class="row mb-3">
                    <div class="col-md-12">
                        <label for="overallorderstatus" class="form-label fw-bold">
                            <i class="bi bi-flag-fill text-primary me-1"></i>Overall Order Status
                        </label>
                        <textarea name="overallorderstatus" 
                                  class="form-control" 
                                  id="overallorderstatus"><?php echo htmlspecialchars($order['overallorderstatus'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-12">
                        <label class="form-label fw-bold text-secondary mb-2">Process Checkpoints</label>
                        <div class="d-flex gap-3 flex-wrap">
                            <?php 
                            $checkpoints = [
                                'poreview' => 'PO Review',
                                'clearforplanning' => 'Clear for Planning', 
                                'planningcomplete' => 'Planning Complete'
                            ];
                            
                            foreach ($checkpoints as $field => $label): ?>
                                <div class="checkbox-wrapper">
                                    <input type="checkbox" 
                                           name="<?php echo $field; ?>" 
                                           id="<?php echo $field; ?>" 
                                           value="1" 
                                           <?php echo ($order[$field] == 1) ? 'checked' : ''; ?>>
                                    <label for="<?php echo $field; ?>"><?php echo $label; ?></label>
                                </div>
                            <?php endforeach; ?>
                            
                            <!-- Special styled checkboxes -->
                            <div class="checkbox-wrapper" style="background: #fff3cd; border: 1px solid #ffc107;">
                                <input type="checkbox" 
                                       name="expedite" 
                                       id="expedite" 
                                       value="1" 
                                       <?php echo ($order['expedite'] == 1) ? 'checked' : ''; ?>>
                                <label for="expedite">
                                    <i class="bi bi-clock-fill text-danger me-1"></i>Expedite Requested
                                </label>
                            </div>
                            
                            <div class="checkbox-wrapper" style="background: #fff3cd; border: 1px solid #ffc107;">
                                <input type="checkbox" 
                                       name="earlydelivery" 
                                       id="earlydelivery" 
                                       value="1" 
                                       <?php echo (isset($order['earlydelivery']) && $order['earlydelivery'] == 1) ? 'checked' : ''; ?>>
                                <label for="earlydelivery" style="color: #856404;">
                                    <i class="bi bi-clock-fill text-success me-1"></i>Early Delivery Authorized
                                </label>
                            </div>
                            
                            <!-- Order Closed Status (Read-only from ERP) -->
                            <?php if ($order['ompClosed']): ?>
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