<?php
  session_start();
  // If the user is not logged in redirect to the error 401 page...
  if (!isset($_SESSION['signin'])) {
	header('Location: 401-error');
	exit;
  }
  
  $_SESSION['signout'] = true;
?>
