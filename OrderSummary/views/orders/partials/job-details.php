<?php
// /views/orders/partials/job-details.php
// Job details partial - included within sales-order-lines
// Available: $jobs (from parent), $delivery, $line, $jobModel, $orderService, $salesOrderInfo
?>
<?php foreach($jobs as $job):
    if($job['omjSalesOrderLineID'] == $delivery['omdSalesOrderLineID']):
        $datenow = date('Y-m-d');
        $duedate = null;
        if($job['jmpScheduledDueDate'] != null) {
            $duedate = date_format($job['jmpScheduledDueDate'], 'Y-m-d');
        }
        
        if($job['TotalCount'] == 1 || $job['RowNum'] == 1):
            // Get job details
            $jobDetails = $orderService->getJobDetails($job['omjJobID']);
            $subAssemblies = $orderService->getSubAssemblyJobs($job['omjJobID'], $salesOrderInfo['ompProjectID']);
?>
<div class="job-details-box">
    <h6 class="mb-3">
        <i class="bi bi-wrench me-2"></i>
        Job ID: <?php echo htmlspecialchars($job['omjJobID']); ?>
    </h6>
    
    <?php if($job['jmpProductionComplete'] != 1): ?>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Due Date</span>
                <div class="info-value">
                    <?php if(isset($duedate) && $duedate < $datenow): ?>
                        <span class="alert-badge danger"><?php echo htmlspecialchars($duedate); ?> (Overdue)</span>
                    <?php elseif(isset($duedate)): ?>
                        <?php echo htmlspecialchars($duedate); ?>
                    <?php else: ?>
                        No due date set
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php
        // Material Shortages Display
        if(!empty($jobDetails['materialShortages'])):
            echo '<div class="alert alert-warning mt-3" role="alert">';
            echo '<h6><i class="bi bi-exclamation-triangle-fill me-2"></i>Material Shortages:</h6>';
            
            foreach($jobDetails['materialShortages'] as $mat):
                $materialDueDate = '';
                $isMaterialOverdue = false;
                if(isset($mat['pmlDueDate']) && $mat['pmlDueDate'] != null) {
                    $materialDueDate = date_format($mat['pmlDueDate'], 'Y-m-d');
                    $isMaterialOverdue = $materialDueDate < date('Y-m-d');
                }
                
                $shortage = $mat['jmmEstimatedQuantity'] - $mat['imrQuantityOnHand'];
                ?>
                <div class="mt-2">
                    <small>
                        <?php if(!empty($mat['pmlPurchaseOrderID'])): ?>
                            <strong>PO:</strong> <?php echo htmlspecialchars($mat['pmlPurchaseOrderID']); ?> | 
                        <?php else: ?>
                            <span style="color: #dc3545; font-weight: bold;">
                                <i class="bi bi-exclamation-triangle-fill"></i> NO PO
                            </span> | 
                        <?php endif; ?>
                        <strong>Part:</strong> <?php echo htmlspecialchars($mat['jmmPartID']); ?> | 
                        <strong>Short:</strong> <?php echo number_format($shortage, 2); ?>
                        <?php if(!empty($materialDueDate)): ?> | 
                            <strong>Due:</strong> 
                            <?php if($isMaterialOverdue): ?>
                                <span style="color: #dc3545; font-weight: bold;">
                                    <i class="bi bi-exclamation-circle-fill"></i>
                                    <?php echo htmlspecialchars($materialDueDate); ?> (OVERDUE)
                                </span>
                            <?php else: ?>
                                <?php echo htmlspecialchars($materialDueDate); ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </small>
                </div>
                <?php
            endforeach;
            echo '</div>';
        endif;
        ?>
        
        <!-- Comprehensive Shortage Analysis -->
        <div class="shortage-analysis-section mt-4">
            <h6 class="mb-3">
                <i class="bi bi-graph-up-arrow-fill text-primary me-2"></i>
                Shortage Analytics Dashboard
            </h6>
            
            <div class="row g-3">
                <!-- Latest Purchase Shortage -->
                <div class="col-md-6">
                    <div class="shortage-card" style="background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 4px solid #17a2b8;">
                        <h6 class="text-primary mb-2">Latest Purchase Shortage</h6>
                        <?php if($jobDetails['latestPurchaseShortage']): 
                            $lps = $jobDetails['latestPurchaseShortage'];
                        ?>
                            <div class="mb-1">
                                <span class="text-muted">Part Number:</span> 
                                <strong><?php echo htmlspecialchars($lps['jmmPartID']); ?></strong>
                            </div>
                            <div class="mb-1">
                                <span class="text-muted">PO Number:</span> 
                                <strong><?php echo htmlspecialchars($lps['pmlPurchaseOrderID']); ?></strong>
                            </div>
                            <?php if(isset($lps['dueDate'])): ?>
                                <div>
                                    <span class="text-muted">Due Date:</span> 
                                    <strong><?php echo htmlspecialchars($lps['dueDate']); ?></strong>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-success">
                                <i class="bi bi-check-circle"></i> No purchase shortages with POs
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Latest Make Shortage -->
                <div class="col-md-6">
                    <?php 
                    $lms = $jobDetails['latestMakeShortage'];
                    $isOverdue = $lms && isset($lms['isOverdue']) && $lms['isOverdue'];
                    ?>
                    <div class="shortage-card" style="background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 4px solid <?php echo $isOverdue ? '#dc3545' : '#17a2b8'; ?>;">
                        <h6 class="<?php echo $isOverdue ? 'text-danger' : 'text-primary'; ?> mb-2">
                            Latest Make Shortage
                            <?php if($isOverdue): ?>
                                <span class="badge bg-danger ms-2">Overdue</span>
                            <?php endif; ?>
                        </h6>
                        <?php if($lms): ?>
                            <div class="mb-1">
                                <span class="text-muted">Part Number:</span> 
                                <strong><?php echo htmlspecialchars($lms['jmpPartID']); ?></strong>
                            </div>
                            <div class="mb-1">
                                <span class="text-muted">Job:</span> 
                                <strong><?php echo htmlspecialchars($lms['jmpJobID']); ?></strong>
                            </div>
                            <?php if(isset($lms['dueDate'])): ?>
                                <div>
                                    <span class="text-muted">Job Due Date:</span> 
                                    <strong class="<?php echo $isOverdue ? 'text-danger' : ''; ?>">
                                        <?php echo htmlspecialchars($lms['dueDate']); ?>
                                        <?php if($isOverdue): ?>
                                            <i class="bi bi-exclamation-triangle-fill ms-1"></i>
                                        <?php endif; ?>
                                    </strong>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-success">
                                <i class="bi bi-check-circle"></i> No make shortages with jobs
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Summary Statistics -->
            <div class="row mt-3">
                <div class="col-md-3 col-6">
                    <div class="text-center p-2" style="background: <?php echo count($jobDetails['purchaseShortagesNoPO']) > 0 ? '#ffebee' : '#e8f5e9'; ?>; border-radius: 8px;">
                        <div class="fs-4 fw-bold <?php echo count($jobDetails['purchaseShortagesNoPO']) > 0 ? 'text-danger' : 'text-success'; ?>">
                            <?php echo count($jobDetails['purchaseShortagesNoPO']); ?>
                        </div>
                        <small class="text-muted">Purch Short (No PO)</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center p-2" style="background: <?php echo count($jobDetails['makeShortagesNoJob']) > 0 ? '#ffebee' : '#e8f5e9'; ?>; border-radius: 8px;">
                        <div class="fs-4 fw-bold <?php echo count($jobDetails['makeShortagesNoJob']) > 0 ? 'text-danger' : 'text-success'; ?>">
                            <?php echo count($jobDetails['makeShortagesNoJob']); ?>
                        </div>
                        <small class="text-muted">Make Short (No Job)</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center p-2" style="background: #e3f2fd; border-radius: 8px;">
                        <div class="fs-4 fw-bold text-info">
                            <?php echo ($jobDetails['latestPurchaseShortage'] ? 1 : 0); ?>
                        </div>
                        <small class="text-muted">Purch w/ PO</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-center p-2" style="background: #f3e5f5; border-radius: 8px;">
                        <div class="fs-4 fw-bold" style="color: #9c27b0;">
                            <?php echo ($jobDetails['latestMakeShortage'] ? 1 : 0); ?>
                        </div>
                        <small class="text-muted">Make w/ Job</small>
                    </div>
                </div>
            </div>
        </div>
        
        <?php
        // Job Operations Display
        if(!empty($jobDetails['operations'])):
            echo '<div class="mt-3"><h6><i class="bi bi-list-check me-2"></i>Incomplete Operations:</h6>';
            
            foreach($jobDetails['operations'] as $operation):
                $opDueDate = '';
                $isOpOverdue = false;
                if(isset($operation['jmoDueDate']) && $operation['jmoDueDate'] != null) {
                    $opDueDate = date_format($operation['jmoDueDate'], 'Y-m-d');
                    $isOpOverdue = $opDueDate < date('Y-m-d');
                }
                
                $opForecastDate = '';
                $isForecastOverdue = false;
                if(isset($operation['jmoOpForecastDate']) && $operation['jmoOpForecastDate'] != null) {
                    $opForecastDate = date_format($operation['jmoOpForecastDate'], 'Y-m-d');
                    $isForecastOverdue = $opForecastDate < date('Y-m-d');
                }
        ?>
            <div class="operation-item" style="border-left-color: <?php echo $isOpOverdue ? '#dc3545' : '#667eea'; ?>;">
                <div class="row">
                    <div class="col-md-3">
                        <small class="text-muted">Operation ID</small>
                        <div class="fw-bold"><?php echo htmlspecialchars($operation['jmoJobOperationID']); ?></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Process</small>
                        <div class="fw-bold"><?php echo htmlspecialchars($operation['jmoProcessID']); ?></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Due Date</small>
                        <div class="fw-bold">
                            <?php if($opDueDate): ?>
                                <?php if($isOpOverdue): ?>
                                    <span class="text-danger">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        <?php echo htmlspecialchars($opDueDate); ?>
                                    </span>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($opDueDate); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Not set</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Forecast Date</small>
                        <div class="fw-bold">
                            <input type="date" 
                                   class="form-control form-control-sm forecast-date-picker"
                                   data-job-id="<?php echo htmlspecialchars($job['omjJobID']); ?>"
                                   data-operation-id="<?php echo htmlspecialchars($operation['jmoJobOperationID']); ?>"
                                   value="<?php echo $opForecastDate ? htmlspecialchars($opForecastDate) : ''; ?>"
                                   <?php echo $isForecastOverdue ? 'style="border-color: #dc3545;"' : ''; ?>>
                            <?php if($isForecastOverdue): ?>
                                <small class="text-danger">
                                    <i class="bi bi-exclamation-triangle-fill"></i> Overdue
                                </small>
                            <?php endif; ?>
                            <div class="forecast-date-feedback text-success mt-1" style="display: none; font-size: 0.75rem;">
                                <i class="bi bi-check-circle-fill"></i> Saved
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-2">
                    <label for="op_status_<?php echo $job['omjJobID'].'_'.$operation['jmoJobOperationID']; ?>" class="form-label small text-muted">
                        <i class="bi bi-chat-left-text text-primary me-1"></i>Job Operation Status:
                    </label>
                    <input type="text" 
                           class="form-control form-control-sm operation-status-input" 
                           id="op_status_<?php echo $job['omjJobID'].'_'.$operation['jmoJobOperationID']; ?>"
                           data-job-id="<?php echo htmlspecialchars($job['omjJobID']); ?>"
                           data-operation-id="<?php echo htmlspecialchars($operation['jmoJobOperationID']); ?>"
                           value="<?php echo htmlspecialchars($operation['jmoProcessLongDescriptionText'] ?? ''); ?>"
                           placeholder="Enter operation status or description...">
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <small class="text-muted">
                            <i class="bi bi-info-circle"></i> Updates M1 Job Operation record
                        </small>
                    </div>
                    <div class="operation-status-feedback text-success mt-1" style="display: none; font-size: 0.75rem;">
                        <i class="bi bi-check-circle-fill"></i> Saved to M1
                    </div>
                </div>
            </div>
        <?php
            endforeach;
            echo '</div>';
        endif;
        
        // Sub-Assembly Jobs Display
        if(!empty($subAssemblies)):
            echo '<div class="mt-3">';
            echo '<h6><i class="bi bi-diagram-3 me-2"></i>Major Sub-Assembly Jobs:</h6>';
            
            foreach($subAssemblies as $subAssembly):
                // Get job details for each sub assembly to show shortage analytics
                $subJobDetails = $orderService->getJobDetails($subAssembly['jmpJobID']);
        ?>
            <div class="sub-assembly-item" style="background: #f0f4ff; border-left: 4px solid <?php echo (isset($subAssembly['isOverdue']) && $subAssembly['isOverdue']) ? '#dc3545' : '#17a2b8'; ?>; padding: 0.75rem; margin-bottom: 1rem; border-radius: 5px;">
                <div class="row">
                    <div class="col-md-3">
                        <small class="text-muted">Sub-Assembly Job</small>
                        <div class="fw-bold"><?php echo htmlspecialchars($subAssembly['jmpJobID']); ?></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Part Number</small>
                        <div class="fw-bold"><?php echo htmlspecialchars($subAssembly['jmpPartID']); ?></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Description</small>
                        <div class="small"><?php echo htmlspecialchars($subAssembly['impShortDescription']); ?></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Job Due Date</small>
                        <div class="fw-bold">
                            <?php if(!empty($subAssembly['dueDate'])): ?>
                                <?php if(isset($subAssembly['isOverdue']) && $subAssembly['isOverdue']): ?>
                                    <span class="text-danger">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        <?php echo htmlspecialchars($subAssembly['dueDate']); ?> (Overdue)
                                    </span>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($subAssembly['dueDate']); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Not set</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php if(isset($subAssembly['currentOperation']) && $subAssembly['currentOperation']): ?>
                    <div class="mt-2 small">
                        <span class="badge bg-info">
                            <i class="bi bi-gear-fill"></i> Current: <?php echo htmlspecialchars($subAssembly['currentOperation']['jmoProcessID']); ?>
                            <?php if($subAssembly['currentOperation']['jmoWorkCenterID']): ?>
                                @ <?php echo htmlspecialchars($subAssembly['currentOperation']['jmoWorkCenterID']); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endif; ?>
                
                <!-- Shortage Analytics Dashboard for Sub Assembly -->
                <div class="shortage-analysis-section mt-3" style="background: white; padding: 1rem; border-radius: 5px;">
                    <h6 class="mb-3">
                        <i class="bi bi-graph-up-arrow-fill text-primary me-2"></i>
                        Shortage Analytics Dashboard
                    </h6>
                    
                    <div class="row g-3">
                        <!-- Latest Purchase Shortage -->
                        <div class="col-md-6">
                            <div class="shortage-card" style="background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 4px solid #17a2b8;">
                                <h6 class="text-primary mb-2">Latest Purchase Shortage</h6>
                                <?php if($subJobDetails['latestPurchaseShortage']): 
                                    $lps = $subJobDetails['latestPurchaseShortage'];
                                ?>
                                    <div class="mb-1">
                                        <span class="text-muted">Part Number:</span> 
                                        <strong><?php echo htmlspecialchars($lps['jmmPartID']); ?></strong>
                                    </div>
                                    <div class="mb-1">
                                        <span class="text-muted">PO Number:</span> 
                                        <strong><?php echo htmlspecialchars($lps['pmlPurchaseOrderID']); ?></strong>
                                    </div>
                                    <?php if(isset($lps['dueDate'])): ?>
                                        <div>
                                            <span class="text-muted">Due Date:</span> 
                                            <strong><?php echo htmlspecialchars($lps['dueDate']); ?></strong>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-success">
                                        <i class="bi bi-check-circle"></i> No purchase shortages with POs
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Latest Make Shortage -->
                        <div class="col-md-6">
                            <?php 
                            $lms = $subJobDetails['latestMakeShortage'];
                            $isOverdue = $lms && isset($lms['isOverdue']) && $lms['isOverdue'];
                            ?>
                            <div class="shortage-card" style="background: #f8f9fa; border-radius: 8px; padding: 1rem; border-left: 4px solid <?php echo $isOverdue ? '#dc3545' : '#17a2b8'; ?>;">
                                <h6 class="<?php echo $isOverdue ? 'text-danger' : 'text-primary'; ?> mb-2">
                                    Latest Make Shortage
                                    <?php if($isOverdue): ?>
                                        <span class="badge bg-danger ms-2">Overdue</span>
                                    <?php endif; ?>
                                </h6>
                                <?php if($lms): ?>
                                    <div class="mb-1">
                                        <span class="text-muted">Part Number:</span> 
                                        <strong><?php echo htmlspecialchars($lms['jmpPartID']); ?></strong>
                                    </div>
                                    <div class="mb-1">
                                        <span class="text-muted">Job:</span> 
                                        <strong><?php echo htmlspecialchars($lms['jmpJobID']); ?></strong>
                                    </div>
                                    <?php if(isset($lms['dueDate'])): ?>
                                        <div>
                                            <span class="text-muted">Job Due Date:</span> 
                                            <strong class="<?php echo $isOverdue ? 'text-danger' : ''; ?>">
                                                <?php echo htmlspecialchars($lms['dueDate']); ?>
                                                <?php if($isOverdue): ?>
                                                    <i class="bi bi-exclamation-triangle-fill ms-1"></i>
                                                <?php endif; ?>
                                            </strong>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-success">
                                        <i class="bi bi-check-circle"></i> No make shortages with jobs
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Summary Statistics -->
                    <div class="row mt-3">
                        <div class="col-md-3 col-6">
                            <div class="text-center p-2" style="background: <?php echo count($subJobDetails['purchaseShortagesNoPO']) > 0 ? '#ffebee' : '#e8f5e9'; ?>; border-radius: 8px;">
                                <div class="fs-4 fw-bold <?php echo count($subJobDetails['purchaseShortagesNoPO']) > 0 ? 'text-danger' : 'text-success'; ?>">
                                    <?php echo count($subJobDetails['purchaseShortagesNoPO']); ?>
                                </div>
                                <small class="text-muted">Purch Short (No PO)</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-center p-2" style="background: <?php echo count($subJobDetails['makeShortagesNoJob']) > 0 ? '#ffebee' : '#e8f5e9'; ?>; border-radius: 8px;">
                                <div class="fs-4 fw-bold <?php echo count($subJobDetails['makeShortagesNoJob']) > 0 ? 'text-danger' : 'text-success'; ?>">
                                    <?php echo count($subJobDetails['makeShortagesNoJob']); ?>
                                </div>
                                <small class="text-muted">Make Short (No Job)</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-center p-2" style="background: #e3f2fd; border-radius: 8px;">
                                <div class="fs-4 fw-bold text-info">
                                    <?php echo ($subJobDetails['latestPurchaseShortage'] ? 1 : 0); ?>
                                </div>
                                <small class="text-muted">Purch w/ PO</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="text-center p-2" style="background: #f3e5f5; border-radius: 8px;">
                                <div class="fs-4 fw-bold" style="color: #9c27b0;">
                                    <?php echo ($subJobDetails['latestMakeShortage'] ? 1 : 0); ?>
                                </div>
                                <small class="text-muted">Make w/ Job</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php
            endforeach;
            echo '</div>';
        endif;
        ?>
        
    <?php else: ?>
        <div class="alert alert-success" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>
            Job completed on <?php echo date_format($job['jmpCompletedDate'], 'Y-m-d'); ?>
        </div>
    <?php endif; ?>
</div>
<?php else: ?>
    <!-- Job appears on multiple lines -->
    <div class="job-details-box">
        <h6 class="mb-3">
            <i class="bi bi-wrench me-2"></i>
            Job ID: <?php echo htmlspecialchars($job['omjJobID']); ?>
        </h6>
        <div class="alert alert-info" role="alert">
            <i class="bi bi-info-circle me-2"></i>
            This job spans multiple lines. See details on first occurrence above.
        </div>
    </div>
<?php endif; ?>
<?php 
    endif; 
endforeach; 
?>

<script>
// Auto-save forecast date when changed and operation status with debounce
let operationStatusTimeouts = {};

document.addEventListener('DOMContentLoaded', function() {
    // Attach event listeners to all forecast date pickers
    document.querySelectorAll('.forecast-date-picker').forEach(function(input) {
        input.addEventListener('change', function() {
            const jobId = this.getAttribute('data-job-id');
            const operationId = this.getAttribute('data-operation-id');
            const forecastDate = this.value;
            const feedbackEl = this.parentElement.querySelector('.forecast-date-feedback');
            
            saveForecastDate(jobId, operationId, forecastDate, feedbackEl);
        });
    });
    
    // Attach event listeners to all operation status inputs
    document.querySelectorAll('.operation-status-input').forEach(function(input) {
        input.addEventListener('input', function() {
            const jobId = this.getAttribute('data-job-id');
            const operationId = this.getAttribute('data-operation-id');
            const status = this.value;
            const feedbackEl = this.parentElement.querySelector('.operation-status-feedback');
            
            // Create unique key for this operation
            const key = jobId + '_' + operationId;
            
            // Clear existing timeout for this input
            if (operationStatusTimeouts[key]) {
                clearTimeout(operationStatusTimeouts[key]);
            }
            
            // Set new timeout (debounce for 1 second)
            operationStatusTimeouts[key] = setTimeout(function() {
                saveOperationStatus(jobId, operationId, status, feedbackEl);
            }, 1000);
        });
    });
});

function saveOperationStatus(jobId, operationId, status, feedbackEl) {
    // Hide feedback initially
    if (feedbackEl) {
        feedbackEl.style.display = 'none';
    }
    
    // Send AJAX request - correct path from views/orders/partials to controllers
    fetch('../../../controllers/OperationController.php?action=updateOperationStatus', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            jobId: jobId,
            operationId: parseInt(operationId),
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
            console.error('Error saving operation status:', data.error);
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

function saveForecastDate(jobId, operationId, forecastDate, feedbackEl) {
    // Hide feedback initially
    if (feedbackEl) {
        feedbackEl.style.display = 'none';
    }
    
    // Send AJAX request - correct path from views/orders/partials to controllers
    fetch('../../../controllers/OperationController.php?action=updateForecastDate', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            jobId: jobId,
            operationId: parseInt(operationId),
            forecastDate: forecastDate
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
                feedbackEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Error: ' + data.error;
            }
            console.error('Error saving forecast date:', data.error);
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