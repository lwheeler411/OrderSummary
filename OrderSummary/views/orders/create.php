<?php
// /views/orders/create.php
// Create new order form view
// Available variables: $error (flash message), $formData (previous form data if validation failed)
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create New Order - SO Status Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .create-form-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px 10px 0 0;
            margin-top: 2rem;
        }
        .form-body {
            background: white;
            padding: 2rem;
            border: 1px solid #dee2e6;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .form-group-header {
            font-weight: 600;
            color: #495057;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e9ecef;
        }
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .checkbox-item {
            padding: 0.5rem 1rem;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .checkbox-item:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }
        .checkbox-item input[type="checkbox"] {
            margin-right: 0.5rem;
        }
        .help-text {
            font-size: 0.875rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
        .btn-create {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-create:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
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
                        <a class="nav-link" href="viewOrderSummary.php">
                            <i class="bi bi-list-ul me-1"></i> All Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="ordertrack.php">
                            <i class="bi bi-geo-alt me-1"></i> Order Tracker
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="viewOrderSummary.php?action=create">
                            <i class="bi bi-plus-circle me-1"></i> Add New
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="intuitive.php">
                            <i class="bi bi-graph-up me-1"></i> Intuitive Actuals
                        </a>
                    </li>
                </ul>
                <form class="d-flex" role="search" action="viewOrderSummary.php" method="GET">
                    <input class="form-control me-2" name="ordernumber" type="search" placeholder="Search Order Number">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container">
        <div class="create-form-container">
            <!-- Flash Messages -->
            <?php if (isset($error) && $error): ?>
                <?php if ($error['type'] === 'error'): ?>
                    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo htmlspecialchars($error['message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php elseif ($error['type'] === 'success'): ?>
                    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?php echo htmlspecialchars($error['message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Form Header -->
            <div class="form-header">
                <h2 class="mb-0">
                    <i class="bi bi-plus-circle me-2"></i>
                    Create New Order to Track
                </h2>
            </div>

            <!-- Form Body -->
            <div class="form-body">
                <form action="viewOrderSummary.php" method="POST">
                    <input type="hidden" name="action" value="create">
                    
                    <!-- Order Number -->
                    <div class="mb-4">
                        <label for="ordernumber" class="form-label fw-bold">
                            <i class="bi bi-hash text-primary me-1"></i>PO Number <span class="text-danger">*</span>
                        </label>
                        <input type="text" 
                               name="ordernumber" 
                               class="form-control form-control-lg" 
                               id="ordernumber" 
                               value="<?php echo isset($formData['ordernumber']) ? htmlspecialchars($formData['ordernumber']) : ''; ?>"
                               required
                               placeholder="Enter PO number or EmailRequest_MM/DD/YYYY">
                        <div class="help-text">
                            <i class="bi bi-info-circle me-1"></i>
                            For email requests use format: EmailRequest_MM/DD/YYYY where MM is the month, DD is the day and YYYY is the year.
                        </div>
                    </div>

                    <!-- Overall Order Status -->
                    <div class="mb-4">
                        <label for="overallorderstatus" class="form-label fw-bold">
                            <i class="bi bi-flag-fill text-primary me-1"></i>Overall Order Status
                        </label>
                        <textarea name="overallorderstatus" 
                                  class="form-control" 
                                  id="overallorderstatus" 
                                  rows="3"
                                  placeholder="Enter the current status of this order"><?php echo isset($formData['overallorderstatus']) ? htmlspecialchars($formData['overallorderstatus']) : ''; ?></textarea>
                    </div>

                    <!-- WI Status -->
                    <div class="mb-4">
                        <label for="wistatus" class="form-label fw-bold">
                            <i class="bi bi-pencil-square text-primary me-1"></i>WI Status
                        </label>
                        <textarea name="wistatus" 
                                  class="form-control" 
                                  id="wistatus" 
                                  rows="2"
                                  placeholder="Enter Work Instruction status"><?php echo isset($formData['wistatus']) ? htmlspecialchars($formData['wistatus']) : ''; ?></textarea>
                        <div class="help-text">
                            <i class="bi bi-info-circle me-1"></i>
                            Track Work Instruction status for this order
                        </div>
                    </div>

                    <!-- Notes -->
                    <div class="mb-4">
                        <label for="notes" class="form-label fw-bold">
                            <i class="bi bi-journal-text text-primary me-1"></i>Notes
                        </label>
                        <textarea name="notes" 
                                  class="form-control" 
                                  id="notes" 
                                  rows="3"
                                  placeholder="Add any additional notes or comments"><?php echo isset($formData['notes']) ? htmlspecialchars($formData['notes']) : ''; ?></textarea>
                    </div>

                    <!-- Process Checkpoints -->
                    <div class="mb-4">
                        <div class="form-group-header">
                            <i class="bi bi-check2-square text-primary me-1"></i>
                            Process Checkpoints
                        </div>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" 
                                       name="poreview" 
                                       id="poreview" 
                                       value="1"
                                       <?php echo (isset($formData['poreview']) && $formData['poreview']) ? 'checked' : ''; ?>>
                                <label for="poreview">PO Review</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" 
                                       name="bomentry" 
                                       id="bomentry" 
                                       value="1"
                                       <?php echo (isset($formData['bomentry']) && $formData['bomentry']) ? 'checked' : ''; ?>>
                                <label for="bomentry">BOM Entry</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" 
                                       name="clearforplanning" 
                                       id="clearforplanning" 
                                       value="1"
                                       <?php echo (isset($formData['clearforplanning']) && $formData['clearforplanning']) ? 'checked' : ''; ?>>
                                <label for="clearforplanning">Clear for Planning</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" 
                                       name="planningcomplete" 
                                       id="planningcomplete" 
                                       value="1"
                                       <?php echo (isset($formData['planningcomplete']) && $formData['planningcomplete']) ? 'checked' : ''; ?>>
                                <label for="planningcomplete">Planning Complete</label>
                            </div>
                        </div>
                    </div>

                    <!-- Special Flags -->
                    <div class="mb-4">
                        <div class="form-group-header">
                            <i class="bi bi-flag-fill text-warning me-1"></i>
                            Special Flags
                        </div>
                        <div class="checkbox-group">
                            <div class="checkbox-item" style="background: #fff3cd; border-color: #ffc107;">
                                <input type="checkbox" 
                                       name="expedite" 
                                       id="expedite" 
                                       value="1"
                                       <?php echo (isset($formData['expedite']) && $formData['expedite']) ? 'checked' : ''; ?>>
                                <label for="expedite">
                                    <i class="bi bi-lightning-fill text-danger me-1"></i>Expedite Requested
                                </label>
                            </div>
                            <div class="checkbox-item" style="background: #d1ecf1; border-color: #bee5eb;">
                                <input type="checkbox" 
                                       name="earlydelivery" 
                                       id="earlydelivery" 
                                       value="1"
                                       <?php echo (isset($formData['earlydelivery']) && $formData['earlydelivery']) ? 'checked' : ''; ?>>
                                <label for="earlydelivery">
                                    <i class="bi bi-clock-fill text-success me-1"></i>Early Delivery Authorized
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="d-flex gap-2 justify-content-end mt-5">
                        <a href="viewOrderSummary.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-create">
                            <i class="bi bi-check-circle me-1"></i>Create Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer spacing -->
    <div style="height: 100px;"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-focus on order number field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('ordernumber').focus();
            
            // Add animation to form elements
            const formElements = document.querySelectorAll('.form-body > *');
            formElements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    element.style.transition = 'all 0.5s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>