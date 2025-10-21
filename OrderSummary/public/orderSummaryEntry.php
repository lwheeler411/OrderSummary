<?php

if(isset($_POST['ordernumber'])){
	
	//$getYear = $_GET["year"];
	$serverName="m1.williams-pyro.com";
	$connectionOptions=array(
		"database"=>"M1_L1",
		"uid"=>"larry",
		"pwd"=>"!Nfr4r3d",
		"TrustServerCertificate"=>"yes"
	);
	$conn =sqlsrv_connect($serverName,$connectionOptions);
	if($conn===false){
		die(var_dump(sqlsrv_errors()));	
	}
	$tsql="insert into OrderSummary ([ordernumber],[poreview],[bomentry],[clearforplanning],[planningcomplete],[overallorderstatus],[notes])
  values
  (?,?,?,?,?,?,?)";
  $params =array(&$_POST['ordernumber'],&$_POST['poreview'],&$_POST['bomentry'],&$_POST['clearforplanning'],&$_POST['planningcomplete'],&$_POST['overallorderstatus'],&$_POST['notes']);
	
	$insert = sqlsrv_prepare($conn,$tsql,$params);
	if($insert===false)
	die(var_dump(sqlsrv_errors()));	
	if(sqlsrv_execute($insert)===false)
	die(var_dump(sqlsrv_errors()));
	sqlsrv_free_stmt($insert);	
	
	header('location: https://ordersummary.wmsrdm.com/ViewOrderSummary.php?ordernumber='.$_POST['ordernumber']);

	
}


?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sales Order Status</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous">
 	 <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css"> 
   <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  </head>
  <body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
      <div class="container">
      <img src="Logo.png" alt="WilliamsRDM" width="250px">
        <a class="navbar-brand" href="#">Dashboard</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
          <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <li class="nav-item">
              <a class="nav-link" aria-current="page" href="orderSummaryTable.php">Home</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" aria-current="page"  href="ordertrack.php">Order Tracker</a>
            </li>
           <!-- <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                Dropdown
              </a>
              <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="#">Action</a></li>
                <li><a class="dropdown-item" href="#">Another action</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="#">Something else here</a></li>
              </ul>
            </li>-->
				<li class="nav-item">
              <a class="nav-link active" aria-current="page"  href="orderSummaryEntry.php">Add New</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" aria-current="page"  href="intuitive.php">Intuitive Actuals</a>
            </li>
            
          </ul>
          <form class="d-flex" role="search" action="orderSummaryEntry.php" method="POST">
            <input class="form-control me-2" name="ordernumber" type="search" placeholder="Search Order Number" aria-label="Search">
            <button class="btn btn-outline-success" type="submit">Search</button>
          </form>
        </div>
      </div>
    </nav>
    <div class="container">
      <h1 id="larry">Create New PO to track</h1>
     <div class="row">
     <div class="col-lg-6 px-0">
  <form action="orderSummaryEntry.php" enctype="multipart/form-data" method="POST">
 <div class="mb-3">
    <label for="ordernumber" class="form-label">PO Number</label>
    <input type="text" name="ordernumber" class="form-control" id="ordernumber" aria-describedby="OrderNumberHelp">
    *For email requests use EmailRequest_MM/DD/YYYY where MM is the month, DD is the day and YYYY is the year.
  </div>
  <div class="mb-3">
    <label for="overallorderstatus" class="form-label">Overall Order Status</label>
    <input type="text" name="overallorderstatus" class="form-control" id="overallorderstatus" value="<?php echo $row['TestTools']; ?>">
  </div>
  <div class="mb-3">
    <label for="Notes" class="form-label">Notes</label>
    <input type="text" name="Notes" class="form-control" id="Debrief" value="<?php echo $row['Notes']; ?>">
  </div>
  <div class="mb-3">
  	<button type="submit" class="btn btn-primary">Submit</button>
  </div>
</form>
      </div>
    </div>
   
    </div>

    </div>
   
    </div>
<script src="https://code.jquery.com/jquery-3.7.1.js" integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
     <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
  </body>
</html>
