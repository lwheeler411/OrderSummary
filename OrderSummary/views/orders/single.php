<?php
// /views/orders/single.php
// Single order view
// Available variables from controller: $order, $salesOrderInfo, $isOrderClosed, $adjacentOrders, 
// $metrics, $shippingProgress, $productionStatus, $salesOrderLines, $salesOrderDeliveries, 
// $processedActiveLines, $orderService, $jobModel
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SO Status Dashboard - Order <?php echo htmlspecialchars($order['ordernumber']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="breakout-game.css">
</head>
<body>
    <?php include __DIR__ . '/../components/navigation.php'; ?>
    
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1>
                    <i class="bi bi-file-text"></i>
                    Order Summary
                    <span class="order-badge">
                        <?php 
                        $formattedDate = $orderService->formatContractDate($salesOrderInfo['earliest_contract_date']);
                        echo 'Customer ' . htmlspecialchars($salesOrderInfo['ompCustomerOrganizationID'])
                            . '<br/> PO ' . htmlspecialchars($_GET['ordernumber'])
                            . '<br/> SO ' . htmlspecialchars($salesOrderInfo['ompSalesOrderID'])
                            . '<br/> Project ' . htmlspecialchars($salesOrderInfo['ompProjectID'])
                            . '<br/> Proj Desc ' . htmlspecialchars($salesOrderInfo['prpShortDescription'])
                            . '<br/> Next SO Line Due: ' . htmlspecialchars($formattedDate);
                        ?>
                    </span>
                    <?php if($isOrderClosed): ?>
                        <span class="badge bg-danger ms-2">CLOSED</span>
                    <?php endif; ?>
                </h1>
                
                <div class="d-flex gap-2 align-items-center">
                    <!-- Order Navigation -->
                    <div class="btn-group" role="group">
                        <?php if($adjacentOrders['prev']): ?>
                            <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['prev']); ?>" 
                               class="btn btn-light" 
                               title="Previous Order: <?php echo htmlspecialchars($adjacentOrders['prev']); ?>">
                                <i class="bi bi-chevron-left"></i> Previous
                            </a>
                        <?php else: ?>
                            <button class="btn btn-light" disabled>
                                <i class="bi bi-chevron-left"></i> Previous
                            </button>
                        <?php endif; ?>
                        
                        <?php if($adjacentOrders['next']): ?>
                            <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['next']); ?>" 
                               class="btn btn-light" 
                               title="Next Order: <?php echo htmlspecialchars($adjacentOrders['next']); ?>">
                                Next <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php else: ?>
                            <button class="btn btn-light" disabled>
                                Next <i class="bi bi-chevron-right"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    
                    <button class="btn btn-light btn-sm" onclick="toggleAllCards()">
                        <i class="bi bi-arrows-expand me-1" id="toggleIcon"></i> 
                        <span id="toggleText">Collapse All</span>
                    </button>
                </div>
                <div class="inspection-badges mt-3">
                    <div class="inspection-badge <?php echo $salesOrderInfo['uompCustSourceInspReq'] ? 'active' : 'inactive'; ?>">
                        <?php if($salesOrderInfo['uompCustSourceInspReq']): ?>
                            <i class="bi bi-check-circle-fill"></i> CSI Required
                        <?php else: ?>
                            <i class="bi bi-x-circle"></i> CSI Not Required
                        <?php endif; ?>
                    </div>
                    <div class="inspection-badge <?php echo $salesOrderInfo['uompGovSourceInspReq'] ? 'active' : 'inactive'; ?>">
                        <?php if($salesOrderInfo['uompGovSourceInspReq']): ?>
                            <i class="bi bi-check-circle-fill"></i> GSI Required
                        <?php else: ?>
                            <i class="bi bi-x-circle"></i> GSI Not Required
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container">
        <!-- Show warning if order is closed -->
        <?php if($isOrderClosed): ?>
        <div class="alert alert-danger mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>This order is CLOSED in the ERP system.</strong> The order cannot be reopened from this interface.
        </div>
        <?php endif; ?>
        
        <!-- Edit Form Card -->
        <?php include __DIR__ . '/partials/edit-form.php'; ?>
        
        <!-- Overall Sales Order Progress -->
        <?php include __DIR__ . '/partials/order-progress.php'; ?>
        
        <!-- Sales Order Lines Details -->
        <?php include __DIR__ . '/partials/sales-order-lines.php'; ?>
    </div>
    
    <!-- Scroll to top button -->
    <button class="scroll-top-btn" onclick="scrollToTop()">
        <i class="bi bi-arrow-up-short" style="font-size: 1.5rem;"></i>
    </button>
    
    <!-- Fixed Order Navigation Arrows -->
    <?php if($adjacentOrders['prev']): ?>
    <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['prev']); ?>" 
       class="order-nav-btn order-nav-fixed order-nav-left" 
       title="Previous Order: <?php echo htmlspecialchars($adjacentOrders['prev']); ?> (Press ←)">
        <i class="bi bi-chevron-left" style="font-size: 1.5rem;"></i>
    </a>
    <?php endif; ?>
    
    <?php if($adjacentOrders['next']): ?>
    <a href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($adjacentOrders['next']); ?>" 
       class="order-nav-btn order-nav-fixed order-nav-right" 
       title="Next Order: <?php echo htmlspecialchars($adjacentOrders['next']); ?> (Press →)">
        <i class="bi bi-chevron-right" style="font-size: 1.5rem;"></i>
    </a>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <?php include __DIR__ . '/../components/order-scripts.php'; ?>
    <script src="breakout-game.js"></script>
</body>
</html>