<!DOCTYPE html>
<?php
  session_start();

  require_once("../config/newdbcontroller.php");
  $db_handle = new DBController();
  $conn = $db_handle->openConnection();

  require_once '../plugins/Google2FA/vendor/autoload.php';
  use Sonata\GoogleAuthenticator\GoogleAuthenticator;
  use Sonata\GoogleAuthenticator\GoogleQrUrl;

  $userid =  $_SESSION['uid2fa'];
  $secret = null;

  if (isset($userid)) {
    // Prepare our SQL, preparing the SQL statement will prevent SQL injection.
    $stmt = $conn->prepare("SELECT Google2FAKey FROM user WHERE User_ID = :userid");
    $stmt->execute(['userid' => $userid]);

    // Account exists, now we verify the google 2FA.
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $secret = $row['Google2FAKey'];
    } 

    if (empty($secret)) {
        
        $ga = new GoogleAuthenticator();
        $secret = $ga->generateSecret(); // In real apps, save this per user

    }

    $qrCodeUrl = GoogleQrUrl::generate('Toyota Makati, Inc.', $secret, 'MRSCMF System');
    // $qrCodeUrl = GoogleQrUrl::generate('Toyota Bicutan Parañaque', $secret, 'MRSCMF System');
  }

  $stmt = null;
?>
<html>
  <head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate"/>
    <meta http-equiv="Pragma" content="no-cache"/>
    <meta http-equiv="Expires" content="0"/>
    <title>TMI INSURANCE AGENCY SYSTEM | Two-Factor Authentication (2FA)</title>
  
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
    <link rel="stylesheet" type="text/css" href="../plugins/fontawesome/css/all.min.css"/>
    <!-- Theme style -->
    <link rel="stylesheet" type="text/css" href="../assets/css/AdminLTE.min.css"/>
    <!-- SweetAlert -->
    <link rel="stylesheet" type="text/css" href="../plugins/sweetalert/sweetalert.css">
    <!-- Customized Style -->
    <style>
        body {
            background: #f5f6fa;
            margin: 0;
            padding: 0;
            color: #000;
        }
        .container {
            max-width: 500px;
            margin: 40px auto;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 13px 13px 20px #cbced1, -13px -13px 20px #fff;
        }
        h2 {
            margin-bottom: 10px;
            font-weight: bold;
        }
        .qrcode {
            text-align: center;
            margin: 20px 0;
        }
        .secret {
            background:#dfdfdf;
            padding: 10px;
            font-weight: bold;
            font-size: 16px;
            border-radius: 5px;
            margin: 10px 0;
            word-break: break-all;
        }
        form {
            margin-top: 20px;
        }
        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            background: #2e86de;
            color: white;
            padding: 10px 20px;
            font-size: 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        p {
            font-size: 16px;
        }
        /* The Close Button (x) */
        .close {
            float:right;
            position:relative;
            margin-top:-20px;
            margin-right:-17px;
            cursor: pointer;
            font-weight: bold;
            color: #000;
            font-size: 35px;
            line-height: 1;
            text-shadow: 0 1px 0 #fff;
            opacity: .2;
        }
        .close:hover,
        .close:focus {
            color: black;
            cursor: pointer;
            opacity: 1;
        }
        .secret {
            position: relative;
            text-align: center;
            font-size: 18px;
        }
        .toggle-secret {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
  </head>
  <body class="hold-transition skin-green sidebar-collapse" onload="StartTimers();">
    <!-- Site wrapper -->
    <div class="wrapper">
        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <!-- ========================================================================================================== -->
            <!-- Main content -->
            <section class="content">
                <div class="container">
                    <span class="close">&times;</span>
                    <h2 class="text-center">Two-Factor Authentication (2FA) Setup</h2>
                    <p>Scan the QR code with your Authenticator app:</p>
                    <div class="qrcode">
                        <img src="<?= $qrCodeUrl ?>" alt="QR Code">
                    </div>
                    <div class="text-center">
                        <button id="btncreate" class="btn btn-warning btn-xs" type="button">Refresh QRCode</button>
                    </div>
                    <br>
                    <p>Or enter this secret manually:</p>
                    <div class="secret">
                        <label id="secret" class="text-center"><?= $secret ?></label>
                        <span toggle="#secret" class="toggle-secret fas fa-eye"></span>
                    </div>
                    <form>
                        <label for="code">Enter the code from your app:</label>
                        <input class="text-center" type="text" name="code" id="code" autocomplete="off" required>
                        <div class="text-center">
                            <button id="btnverify" class="btn btn-sx" type="button">Verify</button>
                        </div>
                    </form>
                    <br>
                    <footer class="main-footer text-center">
                        <strong>Copyright &copy; <script>document.write(new Date().getFullYear());</script> <a href="http://toyotamakati.com.ph/" target="_blank">Toyota Makati, Inc</a>.</strong> All rights reserved.
                        <!-- <strong>Copyright &copy; <script>document.write(new Date().getFullYear());</script> <a href="http://toyotabicutan.com.ph/" target="_blank">Toyota Bicutan Parañaque</a>.</strong> All rights reserved. -->
                        <div class="hidden-xs">
                            <b>Version</b> 0.0.1
                        </div>
                    </footer>
                </div>
            </section>
        </div>
        <!-- /.content-wrapper -->
    </div>
    <!-- ./wrapper -->
    <!-- ========================================================================================================== -->
    
    <!--============<******* JAVA SCRIPT (JS) *******>============-->
    <!-- jQuery v3.7.1  -->
    <script type="text/javascript" src="../plugins/jquery/dist/jquery.min.js"></script>
    <!-- Bootstrap 3.3.6 -->
    <script type="text/javascript" src="../plugins/bootstrap/js/bootstrap.min.js"></script>
    <!-- SweetAlert -->
    <script type="text/javascript" src="../plugins/sweetalert/sweetalert.min.js"></script>
    <!-- Bootstrap-notify -->
    <script type="text/javascript" src="../plugins/bootstrap-notify/bootstrap-notify.min.js"></script>
    <!-- Customized Java Script -->
    <script type="text/javascript" src="../assets/js/2fauthenticator.js"></script>
    <script type="text/javascript" src="../assets/js/timeout.js"></script>
    <script>
        const Open2FAFROM = "<?php echo $_SESSION['Open2FAFROM']; ?>";
    </script>
  </body>
</html>