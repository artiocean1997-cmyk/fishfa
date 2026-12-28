<?php
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isDepartmentPage = strpos($scriptName, '/department/') !== false;
$isEmployeePage = strpos($scriptName, '/employee/') !== false;
$isCertificatePage = strpos($scriptName, '/certificate/') !== false;
$isRolePage = strpos($scriptName, '/role/') !== false;
$isCompanySettingPage = strpos($scriptName, '/company-setting/') !== false;
$isProfilePage = strpos($scriptName, '/profile/') !== false;
$isAdminMenuActive = $isRolePage || $isCompanySettingPage;
$isDashboardPage = !$isDepartmentPage && !$isEmployeePage && !$isCertificatePage && !$isRolePage && !$isCompanySettingPage && !$isProfilePage && basename($scriptName) === 'index.php';

$canDashboard = permission_can('dashboard', 'view');
$canCertificate = permission_can('certificate', 'view');
$canDepartment = permission_can('department', 'view');
$canEmployee = permission_can('employee', 'view') && !access_sees_own_data_only();
$canRole = permission_can('role', 'view');
$canCompanySetting = access_is_admin() || $canRole;
$showMasters = $canDepartment || $canEmployee;
$showAdministration = $canRole || $canCompanySetting;
?>
<aside class="sidebar">
    <div class="sidebar-header d-flex align-items-center justify-content-between">
      <a class="d-flex align-items-center text-decoration-none sidebar-brand" href="<?php echo htmlspecialchars(permission_home_url(), ENT_QUOTES, 'UTF-8'); ?>">
        <?php
        require_once __DIR__ . '/company_setting.php';
        $sidebarLogoUrl = company_setting_active_logo_url();
        ?>
        <img src="<?php echo htmlspecialchars($sidebarLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="FEZZAN - New Geometry of Rubber" class="sidebar-brand-logo">
      </a>
    </div>
    <div class="sidebar-menu">
      <ul class="nav flex-column">

        <?php if ($canDashboard): ?>
        <li class="nav-item nav-category mb-2">
          <small class="text-uppercase text-muted fw-bold">Menu</small>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link<?php echo $isDashboardPage ? ' active' : ''; ?>" href="<?php echo $base_url; ?>index.php">
            <div class="d-flex align-items-center">
              <i data-lucide="layout-dashboard" class="nav-icon"></i>
              <span class="nav-text">Dashboard</span>
            </div>
          </a>
        </li>
        <?php endif; ?>

        <?php if ($canCertificate): ?>
        <li class="nav-item nav-category mb-2 mt-3">
          <small class="text-uppercase text-muted fw-bold">Certificates</small>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link<?php echo $isCertificatePage ? ' active' : ''; ?>" href="<?php echo $base_url; ?>certificate/">
            <div class="d-flex align-items-center">
              <i data-lucide="award" class="nav-icon"></i>
              <span class="nav-text">Certificate</span>
            </div>
          </a>
        </li>
        <?php endif; ?>

        <?php if ($showMasters): ?>
        <li class="nav-item nav-category mb-2 mt-3">
          <small class="text-uppercase text-muted fw-bold">Masters</small>
        </li>
        <?php if ($canDepartment): ?>
        <li class="nav-item mb-1">
          <a class="nav-link<?php echo $isDepartmentPage ? ' active' : ''; ?>" href="<?php echo $base_url; ?>department/">
            <div class="d-flex align-items-center">
              <i data-lucide="building-2" class="nav-icon"></i>
              <span class="nav-text">Department</span>
            </div>
          </a>
        </li>
        <?php endif; ?>
        <?php if ($canEmployee): ?>
        <li class="nav-item mb-1">
          <a class="nav-link<?php echo $isEmployeePage ? ' active' : ''; ?>" href="<?php echo $base_url; ?>employee/">
            <div class="d-flex align-items-center">
              <i data-lucide="users" class="nav-icon"></i>
              <span class="nav-text">Employee</span>
            </div>
          </a>
        </li>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($showAdministration): ?>
        <li class="nav-item nav-category mb-2 mt-3">
          <small class="text-uppercase text-muted fw-bold">Setting</small>
        </li>
        <li class="nav-item mb-1">
          <a class="nav-link<?php echo $isAdminMenuActive ? ' active' : ''; ?>" data-bs-toggle="collapse" href="#administrationMenu" role="button" aria-expanded="<?php echo $isAdminMenuActive ? 'true' : 'false'; ?>" aria-controls="administrationMenu">
            <div class="d-flex align-items-center justify-content-between w-100">
              <div class="d-flex align-items-center">
                <i data-lucide="settings" class="nav-icon"></i>
                <span class="nav-text">Administration</span>
              </div>
              <i data-lucide="chevron-down" style="width: 16px; height: 16px;"></i>
            </div>
          </a>
          <div class="collapse<?php echo $isAdminMenuActive ? ' show' : ''; ?>" id="administrationMenu">
            <ul class="nav flex-column ms-3 mt-1">
              <?php if ($canRole): ?>
              <li class="nav-item mb-1">
                <a class="nav-link<?php echo $isRolePage ? ' active' : ''; ?>" href="<?php echo $base_url; ?>role/">
                  <div class="d-flex align-items-center">
                    <i data-lucide="shield" class="nav-icon"></i>
                    <span class="nav-text">Role</span>
                  </div>
                </a>
              </li>
              <?php endif; ?>
              <?php if ($canCompanySetting): ?>
              <li class="nav-item mb-1">
                <a class="nav-link<?php echo $isCompanySettingPage ? ' active' : ''; ?>" href="<?php echo $base_url; ?>company-setting/">
                  <div class="d-flex align-items-center">
                    <i data-lucide="sliders" class="nav-icon"></i>
                    <span class="nav-text">Company Setting</span>
                  </div>
                </a>
              </li>
              <?php endif; ?>
            </ul>
          </div>
        </li>
        <?php endif; ?>

      </ul>
    </div>
  </aside>
