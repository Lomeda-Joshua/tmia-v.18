<?php
    // Get the current page name
    $current_page = pathinfo($_SERVER['PHP_SELF'], PATHINFO_FILENAME);
?>
<!-- Left side column. contains the sidebar -->
<aside class="main-sidebar" style="background-color:#0f5132">
    <!-- sidebar: style can be found in sidebar.less -->
    <section class="sidebar">
        <!-- Sidebar user panel -->
        <div class="user-panel">
        <div class="pull-left image">
            <img src="../../assets/images/user.png" class="img-circle" alt="User Image">
        </div>
        <div class="pull-left info">
            <p><?php echo $_SESSION['logname']; ?></p>
            <a href="#"><i class="fa fa-circle text-success"></i> Online</a>
        </div>
        </div>

        <!-- sidebar menu: : style can be found in sidebar.less -->
        <ul class="sidebar-menu" id="mymenu">
            <li class="header" style="text-transform:uppercase;"><b><font size="1.5px" face="arial black" color="white" >Accounting</font></b></li>
            <li class="<?php echo ($current_page == 'home') ? 'active' : ''; ?>"><a href="../home"><i class="fa fa-undo"></i> <span>Back to Insurance</span></a></li>
        
            <!-- Accounting quickbooks -->
            <li class="treeview <?php echo $current_page == 'accounting_page_index' ? 'active menu-open' : ''; ?>">
                <a href="accounting_page_index">
                    <i class="fa fa-paperclip"></i>
                    <span>Journal Entry</span>
                    <span class="pull-right-container">
                </a>
            </li>


            <li class="treeview <?php echo $current_page == 'customer_list' ? 'active menu-open' : ''; ?>">
                <a href="customer_list"><i class="fa fa-user"></i><span>Customer list</span><span class="pull-right-container"></a>
            </li>

            <!-- <li class="treeview <?php echo $current_page == 'banks_balances' ? 'active menu-open' : ''; ?>">
                <a href="customer_list"><i class="fa fa-bank"></i><span> Banks & Balances</span><span class="pull-right-container"></a>
            </li> -->

            <!-- <li class="treeview <?php echo $current_page == 'banks_balances' ? 'active menu-open' : ''; ?>">
                <a href="customer_list"><i class="fa fa-bank"></i><span> Banks & Balances</span><span class="pull-right-container"></a>
            </li> -->



        </ul>
    </section>
    <!-- /.sidebar -->
</aside>
<!-- =============================================== -->