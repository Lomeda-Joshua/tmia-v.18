<?php
  session_start();
  ////// Transaction ////
  if(isset($_POST['insuranceno']) || !empty($_POST['insuranceno'])) {
    $_SESSION['insuranceno'] = $_POST['insuranceno'];
  } else {
    $_SESSION['insuranceno'] = "";
  }

  if(isset($_POST['cusno']) || !empty($_POST['cusno'])) {
    $_SESSION['cusno'] = $_POST['cusno'];
  } else {
    $_SESSION['cusno'] = "";
  }

  if(isset($_POST['vin']) || !empty($_POST['vin'])) {
    $_SESSION['vin'] = $_POST['vin'];
  } else {
    $_SESSION['vin'] = "";
  }
?>
