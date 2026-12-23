<!DOCTYPE html>
<?php
  session_start();
  $logname =  $_SESSION['logname'];
?>
<html>
  <head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate"/>
    <meta http-equiv="Pragma" content="no-cache"/>
    <meta http-equiv="Expires" content="0"/>
    <title>TMI INSURANCE AGENCY SYSTEM | Security Code</title>
  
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
            background: #eee;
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
            color: black;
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
            margin-top:-22px;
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
        .totp-logo {
            text-align: center;
            margin-bottom: 25px;
        }
        .totp-name {
            font-size: 18px;
            text-align: center;
            font-weight: 600;
        }
        .totp-item {
            border-radius: 4px;
            padding: 0;
            background: #fff;
            position: relative;
            margin: 10px auto 30px auto;
            width: 290px;
        }
        .totp-image {
            border-radius: 50%;
            position: absolute;
            left: -10px;
            top: -25px;
            background: #fff;
            padding: 5px;
            z-index: 10;
        }
        .totp-image>img {
            border-radius: 50%;
            width: 70px;
            height: 70px;
            vertical-align: middle;
            border: 0;
            overflow: clip;
        }
        .totp-credentials {
            margin-left: 70px;
        }
        .totp-credentials .form-control {
            border: 0;
        }
        button {
            background: white;
        }
        .text-muted {
            color: #a9a9a9;
        }
        .text-muted:hover {
            color: #777;
        }
        .help-block {
            color: #000;
            font-size: 16px;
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
                    <div class="totp-logo">
                        <IMG SRC="../assets/images/toyotalogo.png" style="width:340px;height:190px;">
                    </div>
                    <!-- User name -->
                    <div class="totp-name text-center" id="logname"><?= $logname ?></div>
                    <br>
                    <!-- START LOCK SCREEN ITEM -->
                    <div class="totp-item">
                        <!-- totp image -->
                        <div class="totp-image">
                            <img src="../assets/images/keycode.png" alt="User Image">
                        </div>
                        <!-- /.totp-image -->

                        <!-- totp credentials (contains the form) -->
                        <form class="totp-credentials" action="javascript:void(0);" method="POST">
                            <div class="input-group">
                                <input type="text" id="code" class="form-control text-center" placeholder="Security Code" autocomplete="off">
                                <input type="hidden" id="txtuname">
                                <div class="input-group-btn">
                                <button type="button" id="btnverify" class="btn"><i class="fa fa-arrow-right text-muted"></i></button>
                                </div>
                            </div>
                        </form>
                        <!-- /.totp credentials -->
                    </div>
                    <!-- /.totp-item -->
                    <div class="help-block text-center">
                        Enter the security code from your mobile authenticator app.
                    </div>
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
    <script type="text/javascript"  src="../assets/js/2fauthenticator_code.js"></script>
    <script type="text/javascript"  src="../assets/js/timeout.js"></script>
  </body>
</html>
