<?php
// /controllers/OrderController.php
// Updated with create order functionality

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
            // Get the action from the URL or default to list
            $action = isset($_GET['action']) ? $_GET['action'] : '';
            
            // Handle POST submissions
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (isset($_POST['action']) && $_POST['action'] === 'create') {
                    $this->createOrder($_POST);
                    return;
                } elseif (isset($_POST['ordernumber'])) {
                    $this->updateOrder($_POST['ordernumber'], $_POST);
                    header('Location: viewOrderSummary.php?ordernumber=' . $_POST['ordernumber']);
                    exit();
                }
            }
            
            // Handle GET requests
            switch ($action) {
                case 'create':
                    $this->showCreateForm();
                    break;
                case 'view':
                    if (isset($_GET['ordernumber'])) {
                        $this->showSingleOrder($_GET['ordernumber']);
                    } else {
                        $this->showOrderList();
                    }
                    break;
                default:
                    // Check if ordernumber is provided
                    if (isset($_GET['ordernumber'])) {
                        $this->showSingleOrder($_GET['ordernumber']);
                    } else {
                        $this->showOrderList();
                    }
                    break;
            }
        } catch (Exception $e) {
            $this->handleError($e);
        }
    }
    
    private function showCreateForm() {
        $error = SessionManager::getFlash();
        $formData = SessionManager::getFormData();
        
        // Load the create view
        require __DIR__ . '/../views/orders/create.php';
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
            'notes' => $data['notes'] ?? ''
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
            'ompSalesOrderID' => $order['ompSalesOrderID'],
            'ompProjectID' => $order['ompProjectID'],
            'ompCustomerOrganizationID' => $order['ompCustomerOrganizationID'],
            'uompCustSourceInspReq' => $order['uompCustSourceInspReq'],
            'uompGovSourceInspReq' => $order['uompGovSourceInspReq'],
            'ompClosed' => $order['ompClosed'],
            'prpShortDescription' => $order['prpShortDescription'],
            'earliest_contract_date' => $order['earliest_contract_date']
        ];
        
        $isOrderClosed = isset($order['ompClosed']) && $order['ompClosed'] == 1;
        
        // Get adjacent orders for navigation
        $adjacentOrders = $this->orderModel->getAdjacentOrders(
            $orderNumber, 
            $order['earliest_contract_date']
        );
        
        // Get API data
        $salesOrderLines = $this->apiService->getSalesOrderLines($order['ompSalesOrderID']);
        $salesOrderDeliveries = $this->apiService->getSalesOrderDeliveries($order['ompSalesOrderID']);
        
        // Calculate metrics
        $metrics = $this->orderService->calculateOrderMetrics($order);
        
        // Calculate shipping progress
        $shippingProgress = $this->orderService->calculateShippingProgress(
            $order['ompSalesOrderID'],
            $salesOrderLines,
            $salesOrderDeliveries
        );
        
        // Process active lines
        $processedActiveLines = [];
        if ($shippingProgress['active'] > 0) {
            $processedActiveLines = $this->orderService->processActiveLines(
                $shippingProgress['activeLines'],
                $order
            );
            
            // Get production status for active lines
            $productionStatus = $this->orderService->analyzeProductionStatus(
                $shippingProgress['activeLines']
            );
        } else {
            $productionStatus = [
                'readyToShip' => 0,
                'inProduction' => 0,
                'hasIssues' => 0
            ];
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
            'orderService' => $this->orderService,
            'jobModel' => $this->jobModel
        ];
        
        // Extract variables for view
        extract($viewData);
        
        // Load view
        require __DIR__ . '/../views/orders/single.php';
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