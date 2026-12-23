<?php
  session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}
  
  $logname = $_SESSION['logname'];
  $loguname = $_SESSION['uname'];
  session_unset();
  session_destroy();
 
  session_start();
  $_SESSION['logname'] = $logname;
  $_SESSION['loguname'] = $loguname;
?>
