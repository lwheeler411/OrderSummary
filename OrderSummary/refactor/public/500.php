<?php
// /public/500.php
// 500 Error Page

http_response_code(500);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500 - Internal Server Error</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #ee5a6f 0%, #f29263 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-container {
            text-align: center;
            color: white;
            padding: 2rem;
            max-width: 600px;
        }
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            margin: 0;
            text-shadow: 3px 3px 6px rgba(0,0,0,0.2);
            animation: shake 0.5s;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
            20%, 40%, 60%, 80% { transform: translateX(10px); }
        }
        .error-message {
            font-size: 1.5rem;
            margin: 1rem 0;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
        }
        .error-description {
            font-size: 1rem;
            margin: 1rem 0 2rem;
            opacity: 0.9;
        }
        .btn-home {
            background: white;
            color: #ee5a6f;
            border: none;
            padding: 0.75rem 2rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 50px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            margin: 0.5rem;
        }
        .btn-home:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
            color: #f29263;
        }
        .icon-500 {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.8;
        }
        .support-info {
            margin-top: 2rem;
            padding: 1rem;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <i class="bi bi-exclamation-octagon icon-500"></i>
        <h1 class="error-code">500</h1>
        <h2 class="error-message">Internal Server Error</h2>
        <p class="error-description">
            Something went wrong on our server.<br>
            We apologize for the inconvenience. The error has been logged and our team will fix it as soon as possible.
        </p>
        <div>
            <a href="/viewOrderSummary.php" class="btn-home">
                <i class="bi bi-house-door me-2"></i>Return to Home
            </a>
            <a href="javascript:location.reload();" class="btn-home">
                <i class="bi bi-arrow-clockwise me-2"></i>Try Again
            </a>
        </div>
        <div class="support-info">
            <p class="mb-0">
                <i class="bi bi-info-circle me-1"></i>
                Error Code: <?php echo date('YmdHis'); ?>
            </p>
            <small>Please reference this code if contacting support.</small>
        </div>
    </div>
</body>
</html>