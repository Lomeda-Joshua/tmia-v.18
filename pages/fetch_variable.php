<?php
  session_start();
  
  //======= WEB PAGE LOAD ========
  if (isset($_SESSION['userid'])) {
    $array['userid'] = $_SESSION['userid'];
  } else {
    $array['userid'] = null;
  }

  if (isset($_SESSION['logname'])) {
    $array['logname'] = $_SESSION['logname'];
  } else {
    $array['logname'] = null;
  }

  if (isset($_SESSION['uname'])) {
    $array['uname'] = $_SESSION['uname'];
  } else {
    $array['uname'] = null;
  }

  if (isset($_SESSION['ulevel'])) {
    $array['ulevel'] = $_SESSION['ulevel'];
  } else {
    $array['ulevel'] = null;
  }

  if (isset($_SESSION['regdate'])) {
    $array['regdate'] = $_SESSION['regdate'];
  } else {
    $array['regdate'] = null;
  }

  if (isset($_SESSION['dealercode'])) {
    $array['dealercode'] = $_SESSION['dealercode'];
  } else {
    $array['dealercode'] = null;
  }

  if (isset($_SESSION['signin'])) {
    $array['signin'] = $_SESSION['signin'];
  } else {
    $array['signin'] = false;
  }

  if (isset($_SESSION['signout'])) {
    $array['signout'] = $_SESSION['signout'];
  } else {
    $array['signout'] = false;
  }
  echo json_encode($array);
?>
