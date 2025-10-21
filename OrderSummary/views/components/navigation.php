<?php
// /views/components/navigation.php
// Updated navigation component with create link and user info

// Get current user if authenticated
require_once __DIR__ . '/../../services/AuthService.php';
$currentUser = AuthService::getCurrentUser();
?>
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <img src="Logo.png" alt="WilliamsRDM" height="40" class="me-3">
        <a class="navbar-brand" href="orderSummaryTable.php">Order Summary</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo (!isset($_GET['ordernumber']) && (!isset($_GET['action']) || $_GET['action'] != 'create')) ? 'active' : ''; ?>" href="viewOrderSummary.php">
                        <i class="bi bi-list-ul me-1"></i> All Orders
                    </a>
                </li>
                <?php if(isset($_GET['ordernumber'])): ?>
                <li class="nav-item">
                    <a class="nav-link active" href="viewOrderSummary.php?ordernumber=<?php echo htmlspecialchars($_GET['ordernumber']); ?>">
                        <i class="bi bi-pencil-square me-1"></i> View/Edit
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="ordertrack.php">
                        <i class="bi bi-geo-alt me-1"></i> Order Tracker
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo (isset($_GET['action']) && $_GET['action'] == 'create') ? 'active' : ''; ?>" href="viewOrderSummary.php?action=create">
                        <i class="bi bi-plus-circle me-1"></i> Add New
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="intuitive.php">
                        <i class="bi bi-graph-up me-1"></i> Intuitive Actuals
                    </a>
                </li>
            </ul>
            <form class="d-flex me-3" role="search" action="viewOrderSummary.php" method="GET">
                <input class="form-control me-2" 
                       name="ordernumber" 
                       type="search" 
                       placeholder="Search Order Number">
                <button class="btn btn-outline-light" type="submit">
                    <i class="bi bi-search"></i>
                </button>
            </form>
            <?php if($currentUser): ?>
            <div class="d-flex align-items-center">
                <span class="text-white me-3">
                    <i class="bi bi-person-circle me-1"></i>
                    <?php echo htmlspecialchars($currentUser['displayName'] ?? $currentUser['username']); ?>
                </span>
                <a href="login.php?logout=1" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</nav>