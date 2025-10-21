<?php
// /controllers/OperationController.php
// Controller for handling job operation and line status updates

require_once __DIR__ . '/../models/JobModel.php';

class OperationController {
    private $jobModel;
    
    public function __construct() {
        $this->jobModel = new JobModel();
    }
    
    public function updateForecastDate() {
        header('Content-Type: application/json');
        
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['jobId']) || !isset($input['operationId'])) {
                throw new Exception('Missing required parameters: jobId and operationId');
            }
            
            $jobId = $input['jobId'];
            $operationId = (int)$input['operationId'];
            $forecastDate = isset($input['forecastDate']) ? $input['forecastDate'] : null;
            
            // Validate date format if provided
            if (!empty($forecastDate)) {
                $dateObj = DateTime::createFromFormat('Y-m-d', $forecastDate);
                if (!$dateObj || $dateObj->format('Y-m-d') !== $forecastDate) {
                    throw new Exception('Invalid date format. Expected YYYY-MM-DD');
                }
            }
            
            // Update the forecast date
            $result = $this->jobModel->updateOperationForecastDate($jobId, $operationId, $forecastDate);
            
            echo json_encode([
                'success' => true,
                'message' => 'Forecast date updated successfully',
                'data' => [
                    'jobId' => $jobId,
                    'operationId' => $operationId,
                    'forecastDate' => $forecastDate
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
    
    public function updateLineStatus() {
        header('Content-Type: application/json');
        
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['salesOrderId']) || !isset($input['lineId'])) {
                throw new Exception('Missing required parameters: salesOrderId and lineId');
            }
            
            $salesOrderId = $input['salesOrderId'];
            $lineId = (int)$input['lineId'];
            $status = isset($input['status']) ? $input['status'] : '';
            
            // Update the line status in M1 database
            $result = $this->jobModel->updateSalesOrderLineStatus($salesOrderId, $lineId, $status);
            
            echo json_encode([
                'success' => true,
                'message' => 'Sales Order Line Item Status updated successfully',
                'data' => [
                    'salesOrderId' => $salesOrderId,
                    'lineId' => $lineId,
                    'status' => $status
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
    
    public function updateOperationStatus() {
        header('Content-Type: application/json');
        
        try {
            // Get JSON input
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($input['jobId']) || !isset($input['operationId'])) {
                throw new Exception('Missing required parameters: jobId and operationId');
            }
            
            $jobId = $input['jobId'];
            $operationId = (int)$input['operationId'];
            $status = isset($input['status']) ? $input['status'] : '';
            
            // Update the operation status in M1 database
            $result = $this->jobModel->updateJobOperationStatus($jobId, $operationId, $status);
            
            echo json_encode([
                'success' => true,
                'message' => 'Job Operation Status updated successfully',
                'data' => [
                    'jobId' => $jobId,
                    'operationId' => $operationId,
                    'status' => $status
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
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new OperationController();
    $action = isset($_GET['action']) ? $_GET['action'] : 'updateForecastDate';
    
    if (method_exists($controller, $action)) {
        $controller->$action();
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Action not found']);
    }
}
