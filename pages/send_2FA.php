<?php
    session_start();

    if (isset($_POST['Open2FAFROM']) || !empty($_POST['Open2FAFROM'])) {
      $_SESSION['Open2FAFROM'] = $_POST['Open2FAFROM'];
    } else {
      $_SESSION['Open2FAFROM'] = '';
    }

    if(isset($_POST['uid2fa']) || !empty($_POST['uid2fa'])) {
      $_SESSION['uid2fa'] = $_POST['uid2fa'];
    } else {
      $_SESSION['uid2fa'] = '';
    }
?>
