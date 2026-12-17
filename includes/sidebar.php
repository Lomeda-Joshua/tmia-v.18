<?php
    // Get the current page name
    $current_page = pathinfo($_SERVER['PHP_SELF'], PATHINFO_FILENAME);
?>
<!-- Left side column. contains the sidebar -->
<aside class="main-sidebar">
    <!-- sidebar: style can be found in sidebar.less -->
    <section class="sidebar">
        <!-- Sidebar user panel -->
        <div class="user-panel">
        <div class="pull-left image">
            <img src="../assets/images/user.png" class="img-circle" alt="User Image">
        </div>
        <div class="pull-left info">
            <p><?php echo $_SESSION['logname']; ?></p>
            <a href="#"><i class="fa fa-circle text-success"></i> Online</a>
        </div>
        </div>

        <!-- sidebar menu: : style can be found in sidebar.less -->
        <ul class="sidebar-menu" id="mymenu">
            <li class="header"><b><font size="2px" face="arial black" color="white">MAIN NAVIGATION</font></b></li>
            <li class="<?php echo ($current_page == 'home') ? 'active' : ''; ?>"><a href="home"><i class="fa fa-dashboard"></i> <span>Dashboard</span></a></li>
            <li class="treeview <?php echo ($current_page == 'customer_list' || $current_page == 'vehicle_list' || $current_page == 'new_business' || $current_page == 'new_business_modify' || $current_page == 'renewal_business'  || $current_page == 'renewal_business_modify') ? 'active menu-open' : ''; ?>" hidden>
                <a href="#">
                <i class="fa fa-tasks"></i>
                <span>Transactions</span>
                <span class="pull-right-container">
                    <i class="fa-solid fa-angle-left pull-right"></i>
                </span>
                </a>
                <ul class="treeview-menu" id="mymenuchild0">
                    <li class="<?php echo ($current_page == 'new_business' || $current_page == 'new_business_modify') ? 'active' : ''; ?>" hidden><a href="new_business"><i class="fa-solid fa-car"></i> New Business Insurance</a></li>
                    <li class="<?php echo ($current_page == 'renewal_business' || $current_page == 'renewal_business_modify') ? 'active' : ''; ?>" hidden><a href="renewal_business"><i class="fa-solid fa-car-side"></i> Renewal Business Insurance</a></li>
                    <li class="<?php echo ($current_page == 'customer_list') ? 'active' : ''; ?>" hidden><a href="customer_list"><i class="fa fa-list-alt"></i> Customer List</a></li>
                    <li class="<?php echo ($current_page == 'vehicle_list') ? 'active' : ''; ?>" hidden><a href="vehicle_list"><i class="fa fa-list-alt"></i> Vehicle List</a></li>
                    <!-- <li class="<?php echo ($current_page == 'forecast_list_km') ? 'active' : ''; ?>" hidden><a href="forecast_list_km"><i class="fa fa-list-alt"></i> Forecast List (KM-Based)</a></li> -->
                    <!-- <li class="<?php echo ($current_page == 'forecast_list_1km') ? 'active' : ''; ?>" hidden><a href="new_business_1km"><i class="fa fa-list-alt"></i> Forecast List (1KM-Based)</a></li> -->
                </ul>
            </li>

          

            <li class="treeview <?php echo ($current_page == 'user' || $current_page == 'user_account') ? 'active menu-open' : ''; ?>" hidden>
                <a href="#">
                <i class="fa fa-gears"></i>
                <span>Settings</span>
                <span class="pull-right-container">
                    <i class="fa-solid fa-angle-left pull-right"></i>
                </span>
                </a>
                <ul class="treeview-menu" id="mymenuchild1">
                    <li class="<?php echo ($current_page == 'user') ? 'active' : ''; ?>" hidden><a href="user"><i class="fa fa-user"></i> <span>Users</span></a></li>
                    <li class="<?php echo ($current_page == 'user_account') ? 'active' : ''; ?>" hidden><a href="user_account"><i class="fa fa-user"></i> <span>Account</span></a></li>
                </ul>
            </li>

            <li class="treeview <?php echo ($current_page == 'nbrb_report') ? 'active menu-open' : ''; ?>" hidden>
                <a href="#">
                <i class="fa fa-book"></i>
                <span>Reports</span>
                <span class="pull-right-container">
                    <i class="fa-solid fa-angle-left pull-right"></i>
                </span>
                </a>
                <ul class="treeview-menu" id="mymenuchild2">
                    <li class="<?php echo ($current_page == 'nbrb_report') ? 'active' : ''; ?>" hidden><a href="nbrb_report"><i class="fa fa-file-text"></i> <span>New Business / Renewal Business Report</span></a></li>
                </ul>
            </li>


            <li hidden class="<?php echo ($current_page == 'accounting_page_index') ? 'active' : ''; ?>"><a href="accounting/accounting_page_index"><i class="fa fa-dashboard"></i> <span>Accounting</span></a></li>

            <!-- <li class="treeview <?php echo ($current_page == 'accounting_page_index') ? 'active menu-open' : ''; ?>">
                <a href="#">
                    <i class="fa fa-book"></i>
                    <span>Accounting</span>
                    <span class="pull-right-container">
                        <i class="fa-solid fa-angle-left pull-right"></i>
                    </span>
                </a>

                <ul class="treeview-menu" id="mymenuchild3">
                    <li class="<?php echo ($current_page == 'accounting_page_index') ? 'active' : ''; ?>"><a href="accounting/accounting_page_index"><i class="fa fa-file-text"></i> <span>Journal Entry</span></a></li>
                </ul>

            </li> -->
        </ul>
    </section>
    <!-- /.sidebar -->
</aside>
<!-- =============================================== -->