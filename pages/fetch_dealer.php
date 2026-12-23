<?php
  session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}

  require_once("../config/dbcontroller.php");
  $db_handle = new DBController();

  $query ="SELECT * FROM dealer_information";
	$data = $db_handle->FetchQuery($query);
?>
    <option value="">PLEASE SELECT</option>
<?php
  if(!empty($data)){
  	foreach($data as $dealer) {
?>
    <option value="<?php echo $dealer["Dealer_ID"]; ?>"><?php echo $dealer["Dealer_Name"]; ?></option>
<?php
  	}
  }
?>
