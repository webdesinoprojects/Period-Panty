<?php $link = $this->setting_model->get_all_setting();?>
<header class="main-header"> 
  <!-- Logo --> 
  <a href="<?php echo base_url('admin/dashboard'); ?>" class="logo" style="background-color:#1e282c;"> 

    <center>
      <?php if($link[0]->logo ){ ?>
      <img src="<?php echo base_url('uploads/').$link[0]->logo ?>" style="width:60px">
    <?php } else{  ?>
      <?php echo $link[0]->title ;  ?>
    <?php } ?>
    </center>  
 
</a>

  <nav class="navbar navbar-static-top"> 
    <!-- Sidebar toggle button--> 
    <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button"> <span class="sr-only">Toggle navigation</span> </a> 
    <!-- Navbar Right Menu -->
    <div class="navbar-custom-menu">
      <ul class="nav navbar-nav">
        <?php $catalogue_update_warning = $this->session->userdata('ADMIN_ID') ? $this->site_refresh_model->get_update_warning() : NULL; ?>
        <?php if ($catalogue_update_warning) { ?>
        <li class="dropdown notifications-menu">
          <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-label="Catalogue update pending" title="Catalogue update pending">
            <i class="fa fa-exclamation-triangle text-yellow" aria-hidden="true"></i>
            <span class="hidden-xs">Catalogue update pending</span>
          </a>
          <ul class="dropdown-menu">
            <li class="header"><strong>Catalogue update pending</strong></li>
            <li><div style="padding:12px;white-space:normal;overflow-wrap:anywhere;">
              The latest catalogue changes could not be applied. Previously saved data is still being served; admin and payments remain available.
              <p style="margin-top:8px;"><strong>Step:</strong> <code><?php echo html_escape($catalogue_update_warning['migration']); ?></code><br>
              <strong>Last attempt:</strong> <?php echo html_escape($catalogue_update_warning['time']); ?></p>
              Check the server error log for <code>DEXTE catalogue update failed</code>. Correct the underlying data and reload to retry.
            </div></li>
          </ul>
        </li>
        <?php } ?>
        <!-- Notifications: style can be found in dropdown.less --> 
        <!--   <li class="dropdown notifications-menu">
					<a href="#" class="dropdown-toggle" data-toggle="dropdown">
					  <i class="fa fa-bell-o"></i>
					  <span class="label label-warning">10</span>
					</a>

				  </li> --> 
        <!-- Tasks: style can be found in dropdown.less --> 
        <!-- User Account: style can be found in dropdown.less -->
        <li class="dropdown user user-menu"> <a href="#" class="dropdown-toggle" data-toggle="dropdown">
            <!-- Brand monogram in place of the stock AdminLTE cartoon avatar.
                 Inline SVG so it needs no asset and inherits the palette. -->
            <span class="user-image dx-avatar" aria-hidden="true">D</span>
            <span class="hidden-xs">Welcome Admin</span> </a>
          <ul class="dropdown-menu">
            <!-- User image -->
            <li class="user-header">
              <span class="dx-avatar dx-avatar-lg" aria-hidden="true">D</span>
              <p class="dx-avatar-name">DEXTE Admin</p>
            </li>
            <!-- Menu Body --> <!-- Menu Footer-->
            <li class="user-footer">
              <!--<div class="pull-left"> <a href="<?php echo base_url('admin/change_password'); ?>" class="btn btn-default btn-flat">Change Password</a> </div>-->
              <div class="pull-right"> <a href="<?php echo base_url('admin/logout'); ?>" class="btn btn-default btn-flat">Sign out</a> </div>
            </li>
          </ul>
        </li>
        <!-- Control Sidebar Toggle Button -->
      </ul>
    </div>
  </nav>
</header>
