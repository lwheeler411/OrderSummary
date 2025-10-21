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
            <div class="info-item">
                <span class="info-label">WI Status</span>
                <div class="info-value">Need updated section from Julie</div>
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
                                <strong><?php echo htmlspecialchars($lms['jmaPartID']); ?></strong>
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
                if($operation['jmoDueDate'] != null) {
                    $opDueDate = date_format($operation['jmoDueDate'], 'Y-m-d');
                    $isOpOverdue = $opDueDate < date('Y-m-d');
                }
                
                $opForecastDate = '';
                $isForecastOverdue = false;
                if($operation['jmoOpForecastDate'] != null) {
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
                            <?php if($opForecastDate): ?>
                                <?php if($isForecastOverdue): ?>
                                    <span class="text-danger">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                        <?php echo htmlspecialchars($opForecastDate); ?>
                                    </span>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($opForecastDate); ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Not set</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="mt-2">
                    <label for="op_status_<?php echo $job['omjJobID'].'_'.$operation['jmoJobOperationID']; ?>" class="form-label small text-muted">
                        Status/Description:
                    </label>
                    <input type="text" 
                           class="form-control form-control-sm" 
                           id="op_status_<?php echo $job['omjJobID'].'_'.$operation['jmoJobOperationID']; ?>"
                           value="<?php echo htmlspecialchars($operation['jmoLongDescription'] ?? ''); ?>"
                           placeholder="Enter operation status or description...">
                    <small class="text-muted">Job: <?php echo htmlspecialchars($job['omjJobID']); ?> | Operation: <?php echo htmlspecialchars($operation['jmoJobOperationID']); ?></small>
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
        ?>
            <div class="sub-assembly-item" style="background: #f0f4ff; border-left: 4px solid <?php echo (isset($subAssembly['isOverdue']) && $subAssembly['isOverdue']) ? '#dc3545' : '#17a2b8'; ?>; padding: 0.75rem; margin-bottom: 0.5rem; border-radius: 5px;">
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
                        <div class="small"><?php echo htmlspecialchars($subAssembly['impPartShortDescription']); ?></div>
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