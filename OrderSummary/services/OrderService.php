<?php
// /services/OrderService.php

require_once __DIR__ . '/../models/JobModel.php';
require_once __DIR__ . '/M1ApiService.php';

class OrderService {
    private $jobModel;
    private $apiService;
    
    public function __construct() {
        $this->jobModel = new JobModel();
        $this->apiService = new M1ApiService();
    }
    
    public function calculateOrderMetrics($order) {
        $projectId = $order['ompProjectID'];
        $salesOrderId = $order['ompSalesOrderID'];
        
        // Get purchased parts awaiting - only from open POs (pmpClosed = 0)
        $po = $this->apiService->getOpenPurchaseOrderLines($projectId);
        
        return [
            'partsAwaitingPurchase' => $this->jobModel->getPartsAwaitingPurchaseCount($salesOrderId),
            'purchasedPartsAwaiting' => count($po),
            'jobsMachineKitting' => $this->jobModel->getJobsInProcessCount($projectId, 'MSKIT'),
            'jobsMachiningWIP' => $this->jobModel->getJobsInProcessCount($projectId, ['QT100','QT250','QTMSY','SW12','SW20','TM200','TM400','VCNM','VTCM','MANUA','POST']),
            'jobsOPQueue' => $this->jobModel->getJobsInProcessCount($projectId, 'OS%'),
            'jobsAssemblyKitting' => $this->jobModel->getJobsInProcessCount($projectId, 'ASKIT'),
            'jobsAssemblyWIP' => $this->jobModel->getJobsInProcessCount($projectId, ['ELASY','LASER','LABEL','ASYRW','BREEC','BTAG','CCOAT','COND','DUST','ESD','FILL','FILLR','FNASY','HSMRK','MEASY','PAPER','PNP','STENC','WSTMP']),
            'jobsQAInspection' => $this->jobModel->getJobsInProcessCount($projectId, ['QAINS','PPROD','FAINS','FAP2P','FINSP','FQA','CSINS','GSINS'])
        ];
    }
    
    public function calculateShippingProgress($salesOrderId, $salesOrderLines, $salesOrderDeliveries) {
        $totalDeliveries = 0;
        $shippedDeliveries = 0;
        $activeDeliveries = 0;
        $activeLines = [];
        $remainingDollarAmount = 0;
        
        foreach ($salesOrderDeliveries as $delivery) {
            foreach ($salesOrderLines as $line) {
                if ($delivery['omdSalesOrderLineID'] == $line['omlSalesOrderLineID']) {
                    $totalDeliveries++;
                    
                    if ($this->isLineShippedComplete($delivery, $line)) {
                        $shippedDeliveries++;
                    } else {
                        $activeDeliveries++;
                        $activeLines[] = [
                            'delivery' => $delivery,
                            'line' => $line
                        ];
                        
                        // Calculate remaining dollar amount for active lines
                        $remainingQuantity = ($delivery['omdQuantityOnOrder'] ?? 0) - ($delivery['omdShippedQuantity'] ?? 0);
                        if ($delivery['omdDeliveryType'] == 3) {
                            $remainingDollarAmount += $delivery['omdAmountToInvoice'] ?? 0;
                        } else {
                            // Try multiple possible field names for unit price
                            $unitPrice = $line['omlUnitPriceBase'] ?? $line['omlUnitPrice'] ?? $line['omlPrice'] ?? 0;
                            $remainingDollarAmount += $remainingQuantity * $unitPrice;
                        }
                    }
                }
            }
        }
        
        $percentage = $totalDeliveries > 0 ? round(($shippedDeliveries / $totalDeliveries) * 100) : 0;
        
        // Determine progress bar color
        $progressColor = 'bg-success';
        if ($percentage < 33) {
            $progressColor = 'bg-danger';
        } elseif ($percentage < 66) {
            $progressColor = 'bg-warning';
        }
        
        return [
            'total' => $totalDeliveries,
            'shipped' => $shippedDeliveries,
            'active' => $activeDeliveries,
            'percentage' => $percentage,
            'progressColor' => $progressColor,
            'activeLines' => $activeLines,
            'remainingDollarAmount' => $remainingDollarAmount
        ];
    }
    
    private function isLineShippedComplete($delivery, $line) {
        // Check if delivery is marked as complete
        if (isset($delivery['omdShippedComplete']) && $delivery['omdShippedComplete'] == 1) {
            return true;
        }
        
        // Check if all jobs are complete and quantity shipped
        $allJobsComplete = $this->jobModel->checkJobsComplete(
            $line['omlSalesOrderID'], 
            $delivery['omdSalesOrderLineID']
        );
        
        if ($allJobsComplete && 
            !$delivery['uomdShippingHold'] && 
            isset($delivery['omdShippedQuantity']) && 
            $delivery['omdShippedQuantity'] >= $delivery['omdOrderQuantity']) {
            return true;
        }
        
        return false;
    }
    
    public function processActiveLines($activeLines, $order) {
        $processedLines = [];
        
        // Sort deliveries by contract date
        usort($activeLines, function($a, $b) {
            return $a['delivery']['uomdContractDate'] <=> $b['delivery']['uomdContractDate'];
        });
        
        foreach ($activeLines as $activeLine) {
            $delivery = $activeLine['delivery'];
            $line = $activeLine['line'];
            
            // Get stock information
            $stockInfo = $this->jobModel->getStockInfo(
                $line['omlPartID'],
                $delivery['omdSalesOrderID'],
                $delivery['omdSalesOrderLineID']
            );
            
            $availableQty = $stockInfo['imrQuantityOnHand'] - $stockInfo['omdQuantityAllocated'];
            $orderQty = $delivery['omdQuantityOnOrder'];
            
            // Check for issues
            $hasIssues = false;
            $isOverdue = false;
            
            if (empty($delivery['uomdContractDate'])) {
                $hasIssues = true;
                $contractDate = 'No Contract Date';
            } else {
                $contractDate = rtrim($delivery['uomdContractDate'], '00:00:00');
            }
            
            if ($delivery['uomdShippingHold']) {
                $hasIssues = true;
            }
            
            // Get jobs for this line
            $jobs = $this->jobModel->getJobsByLineId(
                $line['omlSalesOrderID'],
                $delivery['omdSalesOrderLineID']
            );
            
            // Check if any job is overdue
            $datenow = date('Y-m-d');
            foreach ($jobs as $job) {
                if ($job['jmpProductionComplete'] != 1 && $job['jmpScheduledDueDate'] != null) {
                    $duedate = date_format($job['jmpScheduledDueDate'], 'Y-m-d');
                    if ($duedate < $datenow) {
                        $isOverdue = true;
                        $hasIssues = true;
                        break;
                    }
                }
            }
            
            $processedLines[] = [
                'delivery' => $delivery,
                'line' => $line,
                'stockInfo' => $stockInfo,
                'availableQty' => $availableQty,
                'orderQty' => $orderQty,
                'hasIssues' => $hasIssues,
                'isOverdue' => $isOverdue,
                'contractDate' => $contractDate,
                'jobs' => $jobs
            ];
        }
        
        return $processedLines;
    }
    
    public function getJobDetails($jobId) {
        $details = [
            'operations' => $this->jobModel->getJobOperations($jobId),
            'materialShortages' => $this->jobModel->getMaterialShortages($jobId),
            'latestPurchaseShortage' => $this->jobModel->getLatestPurchaseShortage($jobId),
            'latestMakeShortage' => $this->jobModel->getLatestMakeShortage($jobId),
            'purchaseShortagesNoPO' => $this->jobModel->getPurchaseShortagesWithoutPO($jobId),
            'makeShortagesNoJob' => $this->jobModel->getMakeShortagesWithoutJob($jobId)
        ];
        
        // Process latest make shortage for overdue status
        if ($details['latestMakeShortage']) {
            $dueDate = $details['latestMakeShortage']['jmpScheduledDueDate'] 
                ? date_format($details['latestMakeShortage']['jmpScheduledDueDate'], 'Y-m-d') 
                : null;
            $details['latestMakeShortage']['dueDate'] = $dueDate;
            $details['latestMakeShortage']['isOverdue'] = $dueDate && $dueDate < date('Y-m-d');
        }
        
        // Process latest purchase shortage date
        if ($details['latestPurchaseShortage'] && $details['latestPurchaseShortage']['pmlDueDate']) {
            $details['latestPurchaseShortage']['dueDate'] = date_format(
                $details['latestPurchaseShortage']['pmlDueDate'], 
                'Y-m-d'
            );
        }
        
        return $details;
    }
    
    public function getSubAssemblyJobs($jobId, $projectId) {
        $subAssemblies = $this->jobModel->getSubAssemblyJobs($jobId, $projectId);
        
        // Process each sub-assembly for overdue status and current operation
        foreach ($subAssemblies as &$subAssembly) {
            if ($subAssembly['jmpScheduledDueDate'] != null) {
                $dueDate = date_format($subAssembly['jmpScheduledDueDate'], 'Y-m-d');
                $subAssembly['dueDate'] = $dueDate;
                $subAssembly['isOverdue'] = $dueDate < date('Y-m-d');
            }
            
            // Get current operation
            $subAssembly['currentOperation'] = $this->jobModel->getCurrentOperationForJob($subAssembly['jmpJobID']);
        }
        
        return $subAssemblies;
    }
    
    public function formatContractDate($dateValue) {
        if (empty($dateValue)) {
            return 'No date available';
        }
        
        // Handle different date formats
        if ($dateValue instanceof DateTime) {
            return $dateValue->format('Y-m-d');
        } elseif (is_string($dateValue)) {
            $timestamp = strtotime($dateValue);
            return $timestamp !== false ? date('Y-m-d', $timestamp) : 'Invalid date';
        } elseif (is_numeric($dateValue)) {
            return date('Y-m-d', $dateValue);
        }
        
        return 'Invalid date';
    }
    
    public function analyzeProductionStatus($activeLines) {
        $readyToShip = 0;
        $inProduction = 0;
        $hasIssues = 0;
        
        foreach ($activeLines as $activeLine) {
            $delivery = $activeLine['delivery'];
            $line = $activeLine['line'];
            
            $lineReady = true;
            $lineHasIssues = false;
            
            // Check for issues
            if ($delivery['uomdShippingHold']) {
                $lineHasIssues = true;
                $lineReady = false;
            }
            
            if (empty($delivery['uomdContractDate'])) {
                $lineHasIssues = true;
            }
            
            // Check jobs completion status
            $allJobsComplete = $this->jobModel->checkJobsComplete(
                $line['omlSalesOrderID'],
                $delivery['omdSalesOrderLineID']
            );
            
            if (!$allJobsComplete) {
                $lineReady = false;
            }
            
            if ($lineHasIssues) {
                $hasIssues++;
            } elseif ($lineReady) {
                $readyToShip++;
            } else {
                $inProduction++;
            }
        }
        
        return [
            'readyToShip' => $readyToShip,
            'inProduction' => $inProduction,
            'hasIssues' => $hasIssues
        ];
    }
}