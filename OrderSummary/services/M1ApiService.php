<?php
// /services/M1ApiService.php

class M1ApiService {
    private $baseUrl = 'http://m1.williams-pyro.com:8808/api/ERP/';
    private $apiKey = 'b99afacf00914dd28dab5d214ee2c648:D15F02242F0C4E60A8B5A91CA0DEDB94';
    
    public function getSalesOrderLines($salesOrderId) {
        $url = $this->baseUrl . 'SalesOrderLines?filter=omlSalesOrderID%5Beq%5D' . $salesOrderId;
        return $this->makeRequest($url);
    }
    
    public function getSalesOrderDeliveries($salesOrderId) {
        $url = $this->baseUrl . 'SalesOrderDeliveries?filter=omdSalesOrderID%5Beq%5D' . $salesOrderId;
        return $this->makeRequest($url);
    }
    
    public function getOpenPurchaseOrderLines($projectId) {
        // First, get all open POs for this project
        $openPOs = $this->getPO($projectId);
        
        if (empty($openPOs)) {
            return [];
        }
        
        // Extract PO IDs from open POs
        $openPOIds = array_column($openPOs, 'pmpPurchaseOrderID');
        
        // Get all purchase order lines for this project
        $allPOLines = $this->getPurchaseOrder($projectId);
        
        // Filter to only include lines from open POs AND exclude OUTPLANT parts
        // Because of course OUTPLANT is a special case that nobody mentioned until now
        $openPOLines = array_filter($allPOLines, function($line) use ($openPOIds) {
            $isFromOpenPO = in_array($line['pmlPurchaseOrderID'], $openPOIds);
            $isNotOutplant = ($line['pmlPartID'] !== 'OUTPLANT');
            return $isFromOpenPO && $isNotOutplant;
        });
        
        return array_values($openPOLines); // Re-index array
    }
    
    public function getPurchaseOrder($projectId) {
        $url = $this->baseUrl . 'PurchaseOrderLines?filter=pmlPurchaseType%5Beq%5D2'
             . '&filter=pmlReceivedComplete%5Beq%5D0'
             . '&filter=pmlProjectID%5Beq%5D' . $projectId;
        return $this->makeRequest($url);
    }
	public function getPO($projectId) {
	$url = $this->baseUrl . 'PurchaseOrders?filter=pmpClosed%5Beq%5D0'
	. '&filter=pmpProjectID%5Beq%5D' . $projectId;
	return $this->makeRequest($url);
	}
    
    public function getPurchaseOrderLinesDetails($projectId) {
        $url = $this->baseUrl . 'PurchaseOrderLines?filter=pmlPurchaseType%5Beq%5D2'
             . '&filter=pmlReceivedComplete%5Beq%5D0'
             . '&filter=pmlProjectID%5Beq%5D' . $projectId;
        return $this->makeRequest($url);
    }
    
    private function makeRequest($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($ch, CURLOPT_HEADER, FALSE);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "accept: text/json",
            "Content-Type: application/json",
            "Authorization: apikey " . $this->apiKey
        ]);
        
        $response = curl_exec($ch);
        
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new Exception("API request failed: " . $error);
        }
        
        curl_close($ch);
        
        $json = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON response from API");
        }
        
        return $json['returnObject'] ?? [];
    }
}