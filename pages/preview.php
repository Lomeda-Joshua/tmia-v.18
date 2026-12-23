<!DOCTYPE html>
<?php
  session_start();
	// If the user is not logged in redirect to the error 401 page...
	if (!isset($_SESSION['signin'])) {
		header('Location: 401-error');
		exit;
	}
?>
<html>
  <head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate"/>
    <meta http-equiv="Pragma" content="no-cache"/>
    <meta http-equiv="Expires" content="0"/>
    <title>TMI INSURANCE AGENCY SYSTEM | Preview</title>

    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport"/>

    <!--============<******* PAGES FAVICON LOGO *******>============-->
    <link rel="apple-touch-icon" sizes="180x180" href="../assets/images/favicon/apple-touch-icon.png"/>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon/favicon-32x32.png"/>
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/favicon/favicon-16x16.png"/>
    <link rel="manifest" href="../assets/images/favicon/site.webmanifest"/>
    <link rel="mask-icon" href="../assets/images/favicon/safari-pinned-tab.svg" color="#5bbad5"/>
    <meta name="msapplication-TileColor" content="#da532c"/>
    <meta name="msapplication-TileImage" content="/mstile-144x144.png">
    <meta name="theme-color" content="#ffffff"/>
    
    <!--============<******* CASCADING STYLE SHEETS (CSS) *******>============-->
    <!-- Bootstrap 3.3.6 -->
    <link rel="stylesheet" type="text/css" href="../plugins/bootstrap/css/bootstrap.min.css"/>
    <!-- Font Awesome -->
    <link rel="stylesheet" type="text/css" href="../plugins/font-awesome/css/font-awesome.min.css"/>
    <style type="text/css">
      html, body{
        width:100%;
        height:100%;
        overflow:hidden;
        margin:0px;   
      }
    </style>
  </head>
  <body style="margin: 0;" onload="StartTimers();">
    <!-- Site wrapper -->
    <div class="wrapper">
      <iframe src="preview_report.php" width="100%" height="675px"></iframe>
    </div>
    <!--============<******* JAVA SCRIPT (JS) *******>============-->
    <script type="text/javascript"></script>
    <!-- jQuery 2.2.3  -->
    <script type="text/javascript" src="../plugins/jQuery/jquery-2.2.3.min.js"></script>
    <!-- jQuery-JSON 2.6 -->
    <script type="text/javascript" src="../plugins/jQuery-json/dist/jquery.json.min.js"></script>
    <!-- Bootstrap 3.3.6 -->
    <script type="text/javascript" src="../plugins/bootstrap/js/bootstrap.min.js"></script>
    <!-- SlimScroll 1.3.0 -->
    <script type="text/javascript" src="../plugins/slimScroll/jquery.slimscroll.min.js"></script>
    <!-- FastClick -->
    <script type="text/javascript" src="../plugins/fastclick/fastclick.js"></script>
    <script type="text/javascript" src="../assets/js//timeout.js"></script>
  </body>
</html>
