<?php
// /controllers/OrderController.php
// Fixed version with proper create routing

require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/JobModel.php';
require_once __DIR__ . '/../services/M1ApiService.php';
require_once __DIR__ . '/../services/OrderService.php';
require_once __DIR__ . '/../services/SessionManager.php';
require_once __DIR__ . '/../services/ValidationHelper.php';

class OrderController {
    private $orderModel;
    private $jobModel;
    private $apiService;
    private $orderService;
    
    public function __construct() {
        $this->orderModel = new OrderModel();
        $this->jobModel = new JobModel();
        $this->apiService = new M1ApiService();
        $this->orderService = new OrderService();
    }
    
    public function handleRequest() {
        try {
            // Check if this is a create form submission
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
                $this->createOrder($_POST);
                return;
            }
            
            // Check if this is an update form submission
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ordernumber']) && !isset($_POST['action'])) {
                $this->updateOrder($_POST['ordernumber'], $_POST);
                header('Location: viewOrderSummary.php?ordernumber=' . $_POST['ordernumber']);
                exit();
            }
            
            // Handle GET requests - Check for action FIRST
            if (isset($_GET['action']) && $_GET['action'] === 'create') {
                $this->showCreateForm();
                return;
            }
            
            // Check for specific order number
            if (isset($_GET['ordernumber']) && !empty($_GET['ordernumber'])) {
                $this->showSingleOrder($_GET['ordernumber']);
                return;
            }
            
            // Default to showing the order list
            $this->showOrderList();
            
        } catch (Exception $e) {
            $this->handleError($e);
        }
    }
    
    private function showCreateForm() {
        $error = SessionManager::getFlash();
        $formData = SessionManager::getFormData();
        
        // Make sure the view file exists
        $viewFile = __DIR__ . '/../views/orders/create.php';
        if (!file_exists($viewFile)) {
            throw new Exception("Create view file not found: " . $viewFile);
        }
        
        // Load the create view
        require $viewFile;
    }
    
    private function createOrder($data) {
        try {
            // Validate input
            $validator = new ValidationHelper();
            $rules = [
                'ordernumber' => 'required|max:50',
                'overallorderstatus' => 'max:500',
                'notes' => 'max:2000'
            ];
            
            if (!$validator->validate($data, $rules)) {
                SessionManager::setFlash('error', 'Validation failed: ' . implode(', ', array_map(function($errors) {
                    return implode(', ', $errors);
                }, $validator->getErrors())));
                SessionManager::setFormData($data);
                header('Location: viewOrderSummary.php?action=create');
                exit();
            }
            
            // Prepare data for insertion
            $insertData = [
                'ordernumber' => trim($data['ordernumber']),
                'overallorderstatus' => isset($data['overallorderstatus']) ? trim($data['overallorderstatus']) : '',
                'notes' => isset($data['notes']) ? trim($data['notes']) : '',
                'wistatus' => isset($data['wistatus']) ? trim($data['wistatus']) : '',
                'poreview' => isset($data['poreview']) ? 1 : 0,
                'bomentry' => isset($data['bomentry']) ? 1 : 0,
                'clearforplanning' => isset($data['clearforplanning']) ? 1 : 0,
                'planningcomplete' => isset($data['planningcomplete']) ? 1 : 0,
                'expedite' => isset($data['expedite']) ? 1 : 0,
                'earlydelivery' => isset($data['earlydelivery']) ? 1 : 0
            ];
            
            // Insert the order
            $this->orderModel->insertOrder($insertData);
            
            // Set success message
            SessionManager::setFlash('success', 'Order created successfully!');
            
            // Redirect to view the new order
            header('Location: viewOrderSummary.php?ordernumber=' . $insertData['ordernumber']);
            exit();
            
        } catch (Exception $e) {
            // Log the error
            error_log("Create order error: " . $e->getMessage());
            
            // Set error message
            SessionManager::setFlash('error', 'Error creating order: ' . $e->getMessage());
            SessionManager::setFormData($data);
            
            // Redirect back to form
            header('Location: viewOrderSummary.php?action=create');
            exit();
        }
    }
    
    private function updateOrder($orderNumber, $data) {
        // Prepare data for update
        $updateData = [
            'overallorderstatus' => $data['overallorderstatus'] ?? '',
            'poreview' => $data['poreview'] ?? '0',
            'bomentry' => $data['bomentry'] ?? '',
            'expedite' => $data['expedite'] ?? '0',
            'clearforplanning' => $data['clearforplanning'] ?? '0',
            'planningcomplete' => $data['planningcomplete'] ?? '0',
            'earlydelivery' => isset($data['earlydelivery']) ? $data['earlydelivery'] : '0',
            'notes' => $data['notes'] ?? '',
            'ontrack' => $data['ontrack'] ?? 'green',
            'wistatus' => $data['wistatus'] ?? ''
        ];
        
        $this->orderModel->updateOrderStatus($orderNumber, $updateData);
    }
    
    private function showSingleOrder($orderNumber) {
        // Get main order data
        $order = $this->orderModel->getOrderByNumber($orderNumber);
        
        if (!$order) {
            header("HTTP/1.0 404 Not Found");
            include __DIR__ . '/../public/404.php';
            exit();
        }
        
        // Extract sales order info
        $salesOrderInfo = [
            'ompSalesOrderID' => $order['ompSalesOrderID'] ?? null,
            'ompProjectID' => $order['ompProjectID'] ?? null,
            'ompCustomerOrganizationID' => $order['ompCustomerOrganizationID'] ?? null,
            'uompCustSourceInspReq' => $order['uompCustSourceInspReq'] ?? null,
            'uompGovSourceInspReq' => $order['uompGovSourceInspReq'] ?? null,
            'ompClosed' => $order['ompClosed'] ?? null,
            'prpShortDescription' => $order['prpShortDescription'] ?? null,
            'earliest_contract_date' => $order['earliest_contract_date'] ?? null
        ];
        
        $isOrderClosed = isset($order['ompClosed']) && $order['ompClosed'] == 1;
        
        // Initialize variables with defaults
        $metrics = [];
        $shippingProgress = [
            'total' => 0,
            'shipped' => 0,
            'active' => 0,
            'percentage' => 0,
            'progressColor' => 'bg-secondary',
            'activeLines' => []
        ];
        $productionStatus = [
            'readyToShip' => 0,
            'inProduction' => 0,
            'hasIssues' => 0
        ];
        $salesOrderLines = [];
        $salesOrderDeliveries = [];
        $processedActiveLines = [];
        $adjacentOrders = ['prev' => null, 'next' => null];
        
        // Get adjacent orders for navigation - ALWAYS (for all orders)
        try {
            $adjacentOrders = $this->orderModel->getAdjacentOrders(
                $orderNumber, 
                $order['earliest_contract_date']
            );
        } catch (Exception $e) {
            error_log("Error getting adjacent orders: " . $e->getMessage());
        }
        
        // Get line-level details (WI Status, etc.)
        $lineDetails = [];
        try {
            $lineDetails = $this->orderModel->getAllLineDetails($orderNumber);
        } catch (Exception $e) {
            error_log("Error getting line details: " . $e->getMessage());
        }
        
        // Calculate automated On Track Status based on risks
        $automatedOnTrackStatus = 'green';
        $onTrackRiskDetails = [
            'status' => 'green',
            'latePOLines' => 0,
            'overdueOps' => 0,
            'hasRisks' => false
        ];
        
        if (!empty($salesOrderInfo['ompProjectID'])) {
            try {
                $onTrackRiskDetails = $this->orderModel->getOnTrackRiskDetails($salesOrderInfo['ompProjectID']);
                $automatedOnTrackStatus = $onTrackRiskDetails['status'];
            } catch (Exception $e) {
                error_log("Error calculating on track status: " . $e->getMessage());
            }
        }
        
        // Only get additional data if we have a sales order ID
        if (!empty($salesOrderInfo['ompSalesOrderID'])) {
            try {
                
                // Get API data
                $salesOrderLines = $this->apiService->getSalesOrderLines($salesOrderInfo['ompSalesOrderID']);
                $salesOrderDeliveries = $this->apiService->getSalesOrderDeliveries($salesOrderInfo['ompSalesOrderID']);
                
                // Get detailed PO Lines for parts awaiting delivery
                $poLinesAwaitingDelivery = [];
                $allPOLines = [];
                $openPurchaseOrders = [];
                $partsAwaitingPurchase = [];
                if ($salesOrderInfo['ompProjectID']) {
                    try {
                        // Get ALL PO lines (unfiltered - for display purposes)
                        $allPOLines = $this->apiService->getPurchaseOrder($salesOrderInfo['ompProjectID']);
                        // Get filtered open PO lines (for the count metric)
                        $poLinesAwaitingDelivery = $this->apiService->getOpenPurchaseOrderLines($salesOrderInfo['ompProjectID']);
                        // Also get the list of open POs for reference
                        $openPurchaseOrders = $this->apiService->getPO($salesOrderInfo['ompProjectID']);
                    } catch (Exception $e) {
                        error_log("Error getting PO lines: " . $e->getMessage());
                    }
                }
                
                // Get parts awaiting purchase details
                if (!empty($salesOrderInfo['ompSalesOrderID'])) {
                    try {
                        $partsAwaitingPurchase = $this->jobModel->getPartsAwaitingPurchaseDetails($salesOrderInfo['ompSalesOrderID']);
                    } catch (Exception $e) {
                        error_log("Error getting parts awaiting purchase: " . $e->getMessage());
                    }
                }
                
                // Calculate metrics
                $metrics = $this->orderService->calculateOrderMetrics($order);
                
                // Calculate shipping progress
                $shippingProgress = $this->orderService->calculateShippingProgress(
                    $salesOrderInfo['ompSalesOrderID'],
                    $salesOrderLines,
                    $salesOrderDeliveries
                );
                
                // Process active lines
                if ($shippingProgress['active'] > 0) {
                    $processedActiveLines = $this->orderService->processActiveLines(
                        $shippingProgress['activeLines'],
                        $order
                    );
                    
                    // Get production status for active lines
                    $productionStatus = $this->orderService->analyzeProductionStatus(
                        $shippingProgress['activeLines']
                    );
                }
            } catch (Exception $e) {
                // Log API errors but continue showing the order
                error_log("Error getting sales order data: " . $e->getMessage());
            }
        }
        
        // Prepare view data
        $viewData = [
            'order' => $order,
            'salesOrderInfo' => $salesOrderInfo,
            'isOrderClosed' => $isOrderClosed,
            'adjacentOrders' => $adjacentOrders,
            'metrics' => $metrics,
            'shippingProgress' => $shippingProgress,
            'productionStatus' => $productionStatus,
            'salesOrderLines' => $salesOrderLines,
            'salesOrderDeliveries' => $salesOrderDeliveries,
            'processedActiveLines' => $processedActiveLines,
            'poLinesAwaitingDelivery' => $poLinesAwaitingDelivery ?? [],
            'allPOLines' => $allPOLines ?? [],
            'openPurchaseOrders' => $openPurchaseOrders ?? [],
            'partsAwaitingPurchase' => $partsAwaitingPurchase ?? [],
            'orderService' => $this->orderService,
            'jobModel' => $this->jobModel,
            'lineDetails' => $lineDetails,
            'automatedOnTrackStatus' => $automatedOnTrackStatus,
            'onTrackRiskDetails' => $onTrackRiskDetails
        ];
        
        // Extract variables for view
        extract($viewData);
        
        // Load enhanced view with integrated header
        require __DIR__ . '/../views/orders/single-enhanced.php';
    }
    
    private function showOrderList() {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $page = max(1, $page);
        
        $data = $this->orderModel->getOpenOrdersPaginated($page);
        
        // Prepare view data
        $viewData = [
            'orders' => $data['orders'],
            'totalRecords' => $data['total'],
            'totalPages' => $data['pages'],
            'currentPage' => $page,
            'recordsPerPage' => 10
        ];
        
        // Extract variables for view
        extract($viewData);
        
        // Load view
        require __DIR__ . '/../views/orders/list.php';
    }
    
    private function handleError($exception) {
        error_log("OrderController Error: " . $exception->getMessage());
        error_log("Stack trace: " . $exception->getTraceAsString());
        
        // In production, show user-friendly error
        if ($_SERVER['SERVER_NAME'] !== 'localhost') {
            include __DIR__ . '/../public/500.php';
            exit();
        } else {
            // In development, show detailed error
            die("Error: " . $exception->getMessage() . "\n\nStack trace:\n" . $exception->getTraceAsString());
        }
    }
}