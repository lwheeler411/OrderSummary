<?php
// /views/orders/partials/edit-form.php
// Edit form partial view
// Requires: $order, $isOrderClosed

require_once __DIR__ . '/../../../helpers/RtfHelper.php';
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