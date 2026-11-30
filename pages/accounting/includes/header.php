<?php
  session_start();
  // If the user is not logged in redirect to the error 401 page...
  if (!isset($_SESSION['signin'])) {
    header('Location: 401-error');
    exit;
  }

  // Get the current page name
  $current_page = pathinfo($_SERVER['PHP_SELF'], PATHINFO_FILENAME);

  if ($current_page == 'home') {
      $page_title = 'Home';
  } else if ($current_page == 'customer_list') {
      $page_title = 'Customer List';
  } else if ($current_page == 'vehicle_list') {
      $page_title = 'Vehicle List';
  } else if ($current_page == 'new_business') {
      $page_title = 'New Business Insurance';
  } else if ($current_page == 'new_business_modify') {
      $page_title = 'New Business Insurance Modify';
  } else if ($current_page == 'renewal_business') {
      $page_title = 'Renewal Business Insurance';
  } else if ($current_page == 'renewal_business_modify') {
      $page_title = 'Renewal Business Insurance Modify';
  }  else if ($current_page == 'user') {
      $page_title = 'User Accounts Maintenance';
  } else if ($current_page == 'user_account') {
      $page_title = 'User Accounts Settings';
  } else if ($current_page == 'nbrb_report') {
      $page_title = 'New Business / Renewal Business Report';
  } else if ($current_page == 'accounting') {
      $page_title = 'Accounting';
  }
?>
<!DOCTYPE html>
<html>
  <head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate"/>
    <meta http-equiv="Pragma" content="no-cache"/>
    <meta http-equiv="Expires" content="0"/>
    <title>TMI INSURANCE AGENCY SYSTEM | <?php echo $page_title; ?></title>

    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport"/>

    <!--============<******* PAGES FAVICON LOGO *******>============-->
    <link rel="apple-touch-icon" sizes="180x180" href="../../assets/images/favicon/apple-touch-icon.png"/>
    <link rel="icon" type="image/png" sizes="32x32" href="../../assets/images/favicon/favicon-32x32.png"/>
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/images/favicon/favicon-16x16.png"/>
    <link rel="manifest" href="../../assets/images/favicon/site.webmanifest"/>
    <link rel="mask-icon" href="../../assets/images/favicon/safari-pinned-tab.svg" color="#5bbad5"/>
    <meta name="msapplication-TileColor" content="#da532c"/>
    <meta name="msapplication-TileImage" content="/mstile-144x144.png">
    <meta name="theme-color" content="#ffffff"/>

    <!--============<******* CASCADING STYLE SHEETS (CSS) *******>============-->
        <!-- jQuery v3.7.1  -->
    <script type="text/javascript" src="../../plugins/jquery/dist/jquery.min.js"></script>
    <!-- jQuery-JSON v2.6.0 -->
    <script type="text/javascript" src="../../plugins/jquery-json/dist/jquery.json.min.js"></script>
    <!-- Bootstrap 3.3.6 -->
    <link rel="stylesheet" type="text/css" href="../../../plugins/bootstrap/css/bootstrap.min.css"/>
    <!-- Font Awesome -->
    <link rel="stylesheet" type="text/css" href="../../plugins/fontawesome/css/all.min.css"/>
    <!-- date range picker -->
    <link rel="stylesheet" type="text/css" href="../../plugins/daterangepicker/daterangepicker.css"/>
    <!-- bootstrap datepicker -->
    <link rel="stylesheet" type="text/css" href="../../plugins/datepicker/css/bootstrap-datepicker3.css"/>
    <!-- Bootstrap time Picker -->
    <link rel="stylesheet" type="text/css" href="../../plugins/timepicker/css/bootstrap-timepicker.min.css"/>
    <!-- Select2 -->
    <link rel="stylesheet" type="text/css" href="../../plugins/select2/select2.min.css"/>
    <!-- Theme style -->
    <link rel="stylesheet" type="text/css" href="../../assets/css/AdminLTE.min.css"/>
    <!-- AdminLTE Skins. Choose a skin from the css/skins folder instead of downloading all of them to reduce the load. -->
    <link rel="stylesheet" type="text/css" href="../../assets/css/skins/_all-skins.min.css"/>
    <!-- datatables -->
    <link rel="stylesheet" type="text/css" href="../../plugins/datatables/jquery.dataTables.min.css"/>
    <link rel="stylesheet" type="text/css" href="../../plugins/datatables/select.dataTables.min.css"/>
    <link rel="stylesheet" type="text/css" href="../../plugins/datatables/dataTables.checkboxes.css"/>
    <link rel="stylesheet" type="text/css" href="../../plugins/datatables/fixedColumns.dataTables.min.css"/>
    <link rel="stylesheet" type="text/css" href="../../plugins/datatables/extensions/Responsive/css/dataTables.responsive.css"/>
    <link rel="stylesheet" type="text/css" href="../../plugins/datatables/dataTables.buttons.min.css"/>
    <!-- SweetAlert style -->
    <link rel="stylesheet" type="text/css" href="../../plugins/sweetalert/sweetalert.css"/>
    <!-- Bootstrap-Toggle -->
    <link rel="stylesheet" type="text/css" href="../../plugins/bootstrap-toggle/css/bootstrap-toggle.min.css"/>
    <!-- File Upload -->
    <link rel="stylesheet" type="text/css" href="../../plugins/fileupload/css/fileinput.min.css" media="all"/>
    <!-- Bootstrap-icons -->
    <link rel="stylesheet" type="text/css" href="../../plugins/bootstrap-icons/font/bootstrap-icons.css" crossorigin="anonymous"/>
    <!-- iziModal CSS -->
    <link rel="stylesheet" type="text/css" href="../../plugins/izimodal/css/iziModal.min.css"/>
    <!-- Magnific-Popup -->
    <link rel="stylesheet" type="text/css" href="../../plugins/magnific-popup/dist/magnific-popup.css"/>
    <!-- Customized Style -->
    <link rel="stylesheet" type="text/css" href="../../assets/css/style.css"/>
  </head>
  <body class="hold-transition skin-black sidebar-mini <?php echo ($current_page == 'customer_list' || $current_page == 'vehicle_list' || $current_page == 'new_business' || $current_page == 'new_business_modify' || $current_page == 'renewal_business' || $current_page == 'renewal_business_modify' || $current_page == 'nbrb_report') ? 'sidebar-collapse' : ''; ?>" onload="StartTimers();">
    <!-- Site wrapper -->
    <div class="wrapper">
      <header class="main-header">
        <!-- Logo -->
        <a class="logo">
          <!-- mini logo for sidebar mini 50x50 pixels -->
          <span class="logo-mini"><IMG SRC="../../assets/images/logo-mini.png" style="width:50px;height:20px;"></span>
          <!-- logo for regular state and mobile devices -->
          <span class="logo-lg"><IMG SRC="../../assets/images/logo.png" style="width:100px;height:100px;"></span>
        </a>
        <!-- Header Navbar: style can be found in header.less -->
        <nav class="navbar navbar-static-top" style="background-color: #0f5132;">
          <!-- Sidebar toggle button-->
          <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
            <span class="sr-only">Toggle navigation</span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
          </a>

          <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">
              <!-- Notification Dropdown -->
              <!-- ================== NOTIFICATION DROPDOWN ================== -->
               <li class="dropdown notifications-menu">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown" id="notification-toggle">
                  <i class="fa-regular fa-bell fa-lg" id="notification-bell"></i>
                  <span class="label label-danger" id="notification-count">0</span>
                </a>
                
                <ul class="dropdown-menu">
                  <li class="header" id="notification-header">You have 0 notifications</li>
                  <li>
                    <ul class="menu" id="notification-menu">
                      <!-- Notifications will be dynamically inserted here -->
                    </ul>
                  </li>
                  <!-- <li class="footer"><a href="#">View all</a></li> -->
                </ul>

                <!-- Notification sound -->
                <audio id="notification-sound" preload="auto">
                  <source src="../../assets/sounds/bell-notification.wav" type="audio/mpeg">
                </audio>
              </li>
              <!-- User Account: style can be found in dropdown.less -->
              <li class="dropdown user user-menu">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                  <img src="../../assets/images/user.png" class="user-image" alt="User Image">
                  <span class="hidden-xs"><b><font size="2px" face="arial black"><?php echo $_SESSION['logname']; ?></font></b></span>
                </a>
                <ul class="dropdown-menu">
                  <!-- User image -->
                  <li class="user-header">
                    <img src="../../assets/images/user.png" class="img-circle" alt="User Image">
                    <p>
                      <?php if ($_SESSION['userid'] != null){ ?>
                        <b>ID No.:</b>
                        &nbsp;
                        <span id="userid" aria-label="User ID"><b><?php if ($_SESSION['userid'] != null){ echo $_SESSION['userid'];} ?></b></span>
                      <?php } ?>
                    </p>
                    <p>
                      <b><?php echo $_SESSION['logname']; ?></b>
                      <br>
                      <?php echo $_SESSION['ulevel']; ?>
                      <small><?php echo 'Member since ' . $_SESSION['regdate']; ?></small>
                    </p>
                  </li>
                  <!-- Menu Footer-->
                  <li class="user-footer">
                    <div class="pull-right">
                      <a class="btn btn-default btn-flat btnsignout"><i class="fa fa-sign-out"></i>Sign out</a>
                    </div>
                  </li>
                </ul>
              </li>
              <!-- Control Sidebar Toggle Button -->
              <!--
              <li>
                <a href="#" data-toggle="control-sidebar"><i class="fa fa-gears"></i></a>
              </li>
              -->
            </ul>
          </div>
        </nav>
      </header>
      <!-- =============================================== -->