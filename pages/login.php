<!DOCTYPE html>
<?php session_start(); ?>
<html>
  <head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate"/>
    <meta http-equiv="Pragma" content="no-cache"/>
    <meta http-equiv="Expires" content="0"/>
    <title>TMI INSURANCE AGENCY SYSTEM | Log in</title>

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
    <!-- iCheck -->
    <link rel="stylesheet" type="text/css" href="../plugins/iCheck/skins/flat/blue.css"/>
    <!-- SweetAlert style -->
    <link rel="stylesheet" type="text/css" href="../plugins/sweetalert/sweetalert.css"/>
    <!-- Customized Style -->
    <link rel="stylesheet" type="text/css" href="../assets/css/login.css"/>
  </head>
  <body>
    <div class="main">
      <div class="container center-box">
        <!-- Header -->
        <div class="row text-center">
          <!-- <h1 data-shadow='TMIA System'>TMIA System</h1> -->
          <div class="wave-container">
              <h3 class="animate-charcter">TMIA</h3>
              <div id=flip>
                <div class="flip-inner">
                  <div>T O Y O T A</div>
                  <div>M A K A T I</div>
                  <div>A N D</div>
                  <div>B I C U T A N</div>
                  <div>I N S U R A N C E</div>
                  <div>A G E N C Y</div>
                </div>
              </div>
              <h1 class="wave-text">
                <span>S</span><span>y</span><span>s</span><span>t</span><span>e</span><span>m</span>
              </h1>
          </div>
        </div>

        <!-- Profile Image -->
        <div class="row">
          <div class="center-block">
            <img class="profile-img" src="../assets/images/user.png" alt="User">
          </div>
        </div>

        <!-- Form + Logo -->
        <div class="row cellcenter">
          <div class="col-md-6 login-form">
            <form action="javascript:void(0);" method="POST">
              <fieldset>
                <p><span class="fa fa-user"></span><input type="text" id="txtuname" placeholder="Username" required autofocus></p>
                <p><span class="fa fa-lock"></span><input type="password" id="txtpword" placeholder="Password" required></p>
                <center>
                  <div>
                    <span><input type="submit" value="Log In" id="btnlogin"></span>
                  </div>
                </center>
              </fieldset>
            </form>
          </div>

          <div class="col-md-6 login-logo">
            <img class="login-img" src="../assets/images/logo.png" alt="Logo">
          </div>
        </div>
      </div>

      <!-- Modal Recover Account -->
      <div id="modalrecover" class="modal fade" role="dialog">
        <div class="modal-dialog modal-sm">
          <div class="modal-content">
            <div class="modal-header text-center">
              <button type="button" class="close" data-dismiss="modal" style="color:white;"><p><strong>×</strong></p></button>
              <h3 class="modal-title"><strong>ACCOUNT RECOVERY</strong></h3>
            </div>
            <!--/modal-header-->
            <div class="modal-body">
              <div class="pad" id="infopanel">
                <div class="form-horizontal">
                  <div class="controls">
                    <div class="row">
                      <div class="col-md-12">
                        <div class="col-md-12">
                          <div class="form-group">
                            <label for="txtrecemailaddress" style="color:gray;">Recovery E-Mail Address *</label>
                            <div class="input-group">
                              <span class="input-group-addon">
                                <i class="fa fa-envelope"></i>
                              </span>
                              <input type="text" id="txtrecemailaddress" class="form-control input-sm" placeholder="Enter Email Address." required="required" data-error="Email Address is required.">
                            </div>
                            <div class="help-block with-errors"></div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <!--/pad-->
            </div>
            <!--/modal-body-->
            <div class="modal-footer">
              <button type="submit" class="btn btn-success" id="btnrecback"><i class="fa fa-arrow-circle-left"></i> Back to Login</button>
              <button type="submit" class="btn btn-success" id="btnrecsubmit"><i class="fa fa-send"></i> Submit</button>
            </div>
          </div>
          <!--/modal-content-->
        </div>
        <!-- /modal-dialog -->
      </div>
      <!-- END Modal Recover Account -->
    </div>

    <!--============<******* JAVA SCRIPT (JS) *******>============-->
    <!-- jQuery v3.7.1 -->
    <script type="text/javascript" src="../plugins/jquery/dist/jquery.min.js"></script>
    <!-- Bootstrap 3.3.6 -->
    <script type="text/javascript" src="../plugins/bootstrap/js/bootstrap.min.js"></script>
    <!-- iCheck -->
    <script type="text/javascript" src="../plugins/iCheck/icheck.min.js"></script>
    <!-- SweetAlert -->
    <script type="text/javascript" src="../plugins/sweetalert/sweetalert.min.js"></script>
    <!-- Bootstrap-notify -->
    <script type="text/javascript" src="../plugins/bootstrap-notify/bootstrap-notify.min.js"></script>
    <!-- Customized Java Script -->
    <script type="text/javascript" src="../assets/js/login.js"></script>
    <script type="text/javascript" src="../assets/js/validator.js"></script>
    <script type="text/javascript" src="../assets/js/initializevalidity.js"></script>
  </body>
</html>
