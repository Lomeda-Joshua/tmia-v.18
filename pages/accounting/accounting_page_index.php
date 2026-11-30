<?php
  include_once __DIR__ . '/includes/header.php';
  include_once __DIR__ . '/includes/sidebar.php';

?>
<!-- Customized Style -->
<link rel="stylesheet" type="text/css" href="../../assets/css/home.css" />

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header" style="padding-bottom:15px;">
    <h1>
      Journal Entry
    </h1>
    <ol class="breadcrumb">
      <li><a href="home" style="font-weight:800;"><i class="fa fa-dashboard"></i>Journal Entry</a></li>
      <li class="active">Dashboard</li>
    </ol>
  </section>
  <!-- ========================================================================================================== -->
  <!-- Main content -->
  <section class="content home">
    <!-- <div id='bg'> -->
    <!-- <IMG SRC="../assets/images/home/tmi<?php //echo strtolower($_SESSION['dealer']); ?>_building.png"> -->
    <!-- <IMG SRC="../assets/images/background.webp">
    </div> -->

    <!-- <div id='bg-logo'>
      <IMG SRC="../assets/images/logo.png">
    </div> -->

    <!--begin::Row-->
    <!-- <div class="box" style="padding: 5px 10px;">
      <div class="box-body" style="border: 1.5px solid #ddd; border-radius: 15px;">
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label>Date *</label>
              <div class="input-group date">
                <div class="input-group-addon">
                  <i class="fa fa-calendar"></i>
                </div>
                <input id="dpdate" type="text" class="form-control pull-right" required="required" data-error="Date is required.">
                <span class="input-group-btn">
                  <label id="btngo" type="button" class="btn btn-success">Go!</label>
                </span>
              </div>
              <div class="help-block with-errors"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Filter Charts View</label>
              <select id="cbofiltersc" class="form-control input-sm">
                <option Value="MONTH" seleted>MONTH</option>
                <option Value="YEAR">YEAR</option>
              </select>
              <div class="help-block with-errors"></div>
            </div>
          </div>
        </div>
        <br>
        <div class="row">
          <div class="col-md-12">
            <div class="box">
              <div class="box-header with-border">
                <h3 class="box-title">Call Status Total Counts</h3>
                <div class="box-tools pull-right">
                  <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
                </div>
              </div>
              <div class="box-footer" style="background-color: #f4f4f4;">
                <div class="row">
                  <div class="col-sm-3 col-xs-6" style="border-right: 1px solid #ddd;">
                    <div class="description-block border-right">
                      <span class="description-percentage text-yellow" style="font-weight: bold;" id="tpendingp" > 0%</span>
                      <h5 class="description-header" style="font-weight: bold;" id="tpending">0</h5>
                      <span class="description-text" style="font-weight: bold;">TOTAL PENDING</span>
                    </div>
                  </div>
                  <div class="col-sm-3 col-xs-6" style="border-right: 1px solid #ddd;">
                    <div class="description-block border-right">
                      <span class="description-percentage text-green" style="font-weight: bold;" id="tsuccessp"> 0%</span>
                      <h5 class="description-header" style="font-weight: bold;" id="tsuccess">0</h5>
                      <span class="description-text" style="font-weight: bold;">TOTAL SUCCESSFUL</span>
                    </div>
                  </div>
                  <div class="col-sm-3 col-xs-6" style="border-right: 1px solid #ddd;">
                    <div class="description-block border-right">
                      <span class="description-percentage text-red" style="font-weight: bold;" id="tunsuccessp"> 0%</span>
                      <h5 class="description-header" style="font-weight: bold;" id="tunsuccess">0</h5>
                      <span class="description-text" style="font-weight: bold;">TOTAL UNSUCCESSFUL</span>
                    </div>
                  </div>
                  <div class="col-sm-3 col-xs-6">
                    <div class="description-block">
                      <span class="description-percentage text-blue" style="font-weight: bold;" id="tcallstatusp"> 0%</span>
                      <h5 class="description-header" style="font-weight: bold;" id="tcallstatus">0</h5>
                      <span class="description-text" style="font-weight: bold;">TOTAL STATUS</span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-12">
            <div class="box">
              <div class="box-header with-border">
                <h3 class="box-title" id="boxtitle1">Monthly Recap Report - Summary</h3>
                <div class="box-tools pull-right">
                  <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
                </div>
              </div>
              <div class="box-body">
                <div class="row">
                  <div class="col-md-12">
                    <div class="col-md-5">
                      <p class="text-center">
                        <strong>Call Status Summary</strong>
                      </p>
                      <table id="table_callstatus" class="table table-striped table-bordered table-hover">
                        <thead>
                          <tr class="tableheader">
                            <th>Call Status</th>
                            <th>TODAY</th>
                            <th>MTD</th>
                            <th>YTD</th>
                          </tr>
                        </thead>
                        <tbody>
                        </tbody>
                      </table>
                    </div>
                    <div class="col-md-7" style="border-left: 1px solid #ddd;">
                      <p class="text-center">
                        <strong id="charttitle1">Daily Service Call Outcomes by Status – September 2025</strong>
                      </p>
                      <div id="chart-container">
                        <canvas id="Chart1"></canvas>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-12">
            <div class="box">
              <div class="box-header with-border">
                <h3 class="box-title" id="boxtitle2">Monthly Recap Report - Details</h3>
                <div class="box-tools pull-right">
                  <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
                </div>
              </div>
              <div class="box-body">
                <div class="row">
                  <div class="col-md-12">
                    <div class="col-md-5" style="border-right: 1px solid #ddd;">
                      <p class="text-center">
                        <strong>Call Status Summary Detail</strong>
                      </p>
                      <table id="table_callstatusdetail" class="table table-striped table-bordered table-hover">
                        <thead>
                          <tr class="tableheader">
                            <th>Call Status</th>
                            <th>Reason Description</th>
                            <th>Total Count</th>
                          </tr>
                        </thead>
                        <tfoot>
                          <tr>
                            <th colspan="2" style="text-align:right">Total:</th>
                            <th id="total-count" style="text-align:center">0</th>
                          </tr>
                        </tfoot>
                      </table>
                    </div>
                    <div class="col-md-7">
                      <p class="text-center">
                        <strong id="charttitle2">Call Reasons by Status (Stacked Breakdown) — September 2025</strong>
                      </p>
                      <div id="chart-container2">
                        <div class="chart-wrapper">
                          <canvas id="Chart2"></canvas>
                        </div>
                        <div id="legend-container"></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>     -->
    <!--end::Row-->

    <style>
      .panel-header{
        background-color: #0f5132;
      }
    </style>


    <!-- BIRTH DAY AND ANNIVERSARRY -->
    <div class="box">



      <div class="box-body dashboard-container">

      
        <div class="row">

          <div class="col-md-4">
            <div class="panel">
              <div class="panel-header">
                <h6 style="color:white"><i class="fa fa-university"></i> | CASH AND BANK BALANCES</h6>
              </div>

              <div class="table-responsive">
                <table id="birthTable" class="table table-hover w-100">
                  <thead>
                    <tr>
                      <th>Last transaction</th>
                      <th>Bank</th>
                      <th>Account held</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><span class="badge badge-muted">Mar 04, 2026</span></td>
                      <td>
                        <span class="client-name">STANDARD INSURANCE</span>
                        <span class="client-id">UID: 4402</span>
                      </td>
                      <td>45</td>
                    </tr>
                    <tr>
                      <td><span class="badge badge-muted">APR 12, 2026</span></td>
                      <td>
                        <span class="client-name">STRONGHOLD INSURANCE</span>
                        <span class="client-id">UID: 3912</span>
                      </td>
                      <td>32</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="col-md-4">
            <div class="panel">
              <div class="panel-header">
                <h6 style="color:white"><i class="fa fa-file-invoice-dollar"></i> | RECEIVABLES AGING</h6>
              </div>

              <div class="table-responsive">
                <table id="anniTable" class="table table-hover w-100">
                  <thead>
                    <tr>
                      <th>Client</th>
                      <th>Vehicle</th>
                      <th>Purchase Date</th>
                      <th>Years Owned</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>
                        <span class="client-name">Thomas Miller</span>
                        <span class="client-id">UID: 8821</span>
                      </td>
                      <td class="text-muted">2021 Toyota RAV4</td>
                      <td><span class="badge badge-muted">Mar 02, 2021</span></td>
                      <td><span class="badge badge-info">5 yrs</span></td>
                    </tr>
                    <tr>
                      <td>
                        <span class="client-name">Gregory House</span>
                        <span class="client-id">UID: 1042</span>
                      </td>
                      <td class="text-muted">2016 BMW X5</td>
                      <td><span class="badge badge-muted">Mar 22, 2016</span></td>
                      <td><span class="badge badge-info">10 yrs</span></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="col-md-4">
            <div class="panel">
              <div class="panel-header">
                <h6 style="color:white"><i class="fa fa-money-bill-wave"></i> | PAYABLES DUE</h6>
              </div>

              <div class="table-responsive">
                <table id="anniTable" class="table table-hover w-100">
                  <thead>
                    <tr>
                      <th>Client</th>
                      <th>Vehicle</th>
                      <th>Purchase Date</th>
                      <th>Years Owned</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>
                        <span class="client-name">Thomas Miller</span>
                        <span class="client-id">UID: 8821</span>
                      </td>
                      <td class="text-muted">2021 Toyota RAV4</td>
                      <td><span class="badge badge-muted">Mar 02, 2021</span></td>
                      <td><span class="badge badge-info">5 yrs</span></td>
                    </tr>
                    <tr>
                      <td>
                        <span class="client-name">Gregory House</span>
                        <span class="client-id">UID: 1042</span>
                      </td>
                      <td class="text-muted">2016 BMW X5</td>
                      <td><span class="badge badge-muted">Mar 22, 2016</span></td>
                      <td><span class="badge badge-info">10 yrs</span></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>


        <div class="row" hidden>

          <div class="col-md-4">
            <div class="panel">
              <div class="panel-header">
                <h6 style="color:white"><i class="fa fa-bank"></i> | Insurance Partners</h6>
              </div>

              <div class="table-responsive">
                <table id="birthTable" class="table table-hover w-100">
                  <thead>
                    <tr>
                      <th>Last transaction</th>
                      <th>Bank</th>
                      <th>Account held</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td><span class="badge badge-muted">Mar 04, 2026</span></td>
                      <td>
                        <span class="client-name">STANDARD INSURANCE</span>
                        <span class="client-id">UID: 4402</span>
                      </td>
                      <td>45</td>
                    </tr>
                    <tr>
                      <td><span class="badge badge-muted">APR 12, 2026</span></td>
                      <td>
                        <span class="client-name">STRONGHOLD INSURANCE</span>
                        <span class="client-id">UID: 3912</span>
                      </td>
                      <td>32</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="col-md-4">
            <div class="panel">
              <div class="panel-header">
                <h6 style="color:white"><i class="fa fa-car"></i> | Vehicle Purchase Anniversaries</h6>
              </div>

              <div class="table-responsive">
                <table id="anniTable" class="table table-hover w-100">
                  <thead>
                    <tr>
                      <th>Client</th>
                      <th>Vehicle</th>
                      <th>Purchase Date</th>
                      <th>Years Owned</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>
                        <span class="client-name">Thomas Miller</span>
                        <span class="client-id">UID: 8821</span>
                      </td>
                      <td class="text-muted">2021 Toyota RAV4</td>
                      <td><span class="badge badge-muted">Mar 02, 2021</span></td>
                      <td><span class="badge badge-info">5 yrs</span></td>
                    </tr>
                    <tr>
                      <td>
                        <span class="client-name">Gregory House</span>
                        <span class="client-id">UID: 1042</span>
                      </td>
                      <td class="text-muted">2016 BMW X5</td>
                      <td><span class="badge badge-muted">Mar 22, 2016</span></td>
                      <td><span class="badge badge-info">10 yrs</span></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="col-md-4">
            <div class="panel">
              <div class="panel-header">
                <h6 style="color:white"><i class="fa fa-car"></i> | Vehicle Purchase Anniversaries</h6>
              </div>

              <div class="table-responsive">
                <table id="anniTable" class="table table-hover w-100">
                  <thead>
                    <tr>
                      <th>Client</th>
                      <th>Vehicle</th>
                      <th>Purchase Date</th>
                      <th>Years Owned</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td>
                        <span class="client-name">Thomas Miller</span>
                        <span class="client-id">UID: 8821</span>
                      </td>
                      <td class="text-muted">2021 Toyota RAV4</td>
                      <td><span class="badge badge-muted">Mar 02, 2021</span></td>
                      <td><span class="badge badge-info">5 yrs</span></td>
                    </tr>
                    <tr>
                      <td>
                        <span class="client-name">Gregory House</span>
                        <span class="client-id">UID: 1042</span>
                      </td>
                      <td class="text-muted">2016 BMW X5</td>
                      <td><span class="badge badge-muted">Mar 22, 2016</span></td>
                      <td><span class="badge badge-info">10 yrs</span></td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

        </div>

            <!--begin::Row-->
            <div class="box-body" style="max-width:100%;">
              <table id="table_trans" class="table table-striped table-bordered table-hover">
                <thead>
                  <tr class="tableheader">
                    <th>No.</th>
                    <th>Insurance No.</th>
                    <th>Trans. Date & Time</th>
                    <th>Status</th>
                    <th>Customer No.</th>
                    <th>Customer Name</th>
                    <th>Contact No.</th>
                    <th>VIN</th>
                    <th>CS No. / Plate No.</th>
                    <th>Model</th>
                    <th>Variant</th>
                    <th>Insurance Partner</th>
                    <th>I.S.E</th>
                    <th>MP Name</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                </tbody>
              </table>
            </div>
            <!--end::Row-->

      </div>
    </div>

    <!-- MODAL PASSWORD EXPIRED -->
    <div id="modalpwdexpired" class="modal">
      <div class="modal-content pwd-content animate">
        <span class="close" title="Close Modal">&times;</span>
        <div class="logo">
          <img src="../../../assets/images/user.png" alt="">
        </div>
        <div id="user-name" class="text-center mt-4 name">
          System Administrator
        </div>
        <div class="text-center mt-4">
          Your password is already expired, please change your password now!
        </div>
        <form class="p-3 mt-3">
          <div class="form-field d-flex align-items-center">
            <span class="fas fa-key"></span>
            <input type="password" name="password" id="pwd" placeholder="Password" autocomplete="off">
            <span toggle="#pwd" class="toggle-password fas fa-eye"></span>
          </div>
          <div class="form-field d-flex align-items-center">
            <span class="fas fa-key"></span>
            <input type="password" name="Verify" id="verify" placeholder="Verify" autocomplete="off">
            <span toggle="#verify" class="toggle-verify fas fa-eye"></span>
          </div>
          <button type="button" class="btn btn-success mt-3" id="btnupdatepwd">Update</button>
        </form>
      </div>
    </div>
    <!-- END PASSWORD EXPIRED -->

    <!-- MODAL TIME OUT -->
    <div id="timeout" class="modal fade" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-warning modal-sm">
        <div class="modal-content">
          <div class="modal-header">
            <!--<button type="button" class="btn btn-outline close" data-dismiss="modal">×</button>-->
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">Session About To Timeout</h4>
          </div>
          <!--/modal-header-->
          <div class="modal-body">
            <p id="countdown"></p>
            <p>
              You will be automatically logged out in 30 seconds.<br>
              To remain logged in move your mouse over this window.
            </p>
          </div>
          <!--/modal-body-->
          <div class="modal-footer">
            <button type="button" class="btn btn-outline pull-right" data-dismiss="modal">Close</button>
          </div>
        </div>
        <!--/modal-content-->
      </div>
      <!-- /modal-dialog -->
    </div>
    <!-- END MODAL TIME OUT -->
  </section>
</div>
<!-- /.content-wrapper -->

<script src="includes/js/accounting_index.js"></script>

<?php include_once __DIR__ . '/includes/footer.php' ?>



