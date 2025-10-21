<?php
// /controllers/LineDetailsController.php
// Controller for handling line-level details (WI Status, etc.)

require_once __DIR__ . '/../models/OrderModel.php';

class LineDetailsController {
    private $orderModel;
    
    public function __construct() {
        $this->orderModel = new OrderModel();
    }
    
    public function updateWIStatus() {
        header('Content-Type: application/json');
        
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['orderNumber']) || !isset($input['lineId'])) {
                throw new Exception('Missing required parameters: orderNumber and lineId');
            }
            
            $orderNumber = $input['orderNumber'];
            $lineId = (int)$input['lineId'];
            $wiStatus = isset($input['wiStatus']) ? $input['wiStatus'] : '';
            $updatedBy = isset($input['updatedBy']) ? $input['updatedBy'] : 'Web User';
            
            // Update the WI Status
            $result = $this->orderModel->updateLineWIStatus($orderNumber, $lineId, $wiStatus, $updatedBy);
            
            echo json_encode([
                'success' => true,
                'message' => 'WI Status updated successfully',
                'data' => [
                    'orderNumber' => $orderNumber,
                    'lineId' => $lineId,
                    'wiStatus' => $wiStatus
                ]
            ]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
    
    public function getLineDetails() {
        header('Content-Type: application/json');
        
        try {
            $orderNumber = isset($_GET['orderNumber']) ? $_GET['orderNumber'] : null;
            $lineId = isset($_GET['lineId']) ? (int)$_GET['lineId'] : null;
            
            if (!$orderNumber) {
                throw new Exception('Missing required parameter: orderNumber');
            }
            
            if ($lineId) {
                // Get specific line
                $details = $this->orderModel->getLineWIStatus($orderNumber, $lineId);
            } else {
                // Get all lines for order
                $details = $this->orderModel->getAllLineDetails($orderNumber);
            }
            
            echo json_encode([
                'success' => true,
                'data' => $details
            ]);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new LineDetailsController();
    $action = isset($_GET['action']) ? $_GET['action'] : 'updateWIStatus';
    
    if (method_exists($controller, $action)) {
        $controller->$action();
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Action not found']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $controller = new LineDetailsController();
    $controller->getLineDetails();
}
