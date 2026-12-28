<?php
require_once __DIR__ . '/include/auth.php';
require_once __DIR__ . '/include/certificate.php';
require_once __DIR__ . '/include/company_setting.php';
require_login();
require_permission('dashboard', 'view');
certificate_ensure_schema();

$isAdmin = access_is_admin();
$isDepartmentHead = access_is_department_head();
$isOwnDataOnly = access_sees_own_data_only();
$showDashboardData = $isAdmin || $isDepartmentHead || $isOwnDataOnly;
$showStatusOverview = $isDepartmentHead || $isOwnDataOnly;
$pendingCertificates = [];
$totalDepartments = 0;
$totalEmployees = 0;
$totalPendingCertificates = 0;
$totalApprovedCertificates = 0;
$totalAllCertificates = 0;
$totalTodayExpireCertificates = 0;
$totalApplyingCertificates = 0;
$departmentChartLabels = [];
$departmentChartCounts = [];
$empChartLabels = [];
$empChartCounts = [];
$expiringCertificates = [];
$reminderDays = 0;

if ($showDashboardData) {
    $setting = company_setting_get();
    $reminderDays = (int) ($setting['expire_reminder_days'] ?? 0);
    $todayDate = date('Y-m-d');
    $reminderEndDate = date('Y-m-d', strtotime("+$reminderDays days"));

    $certificateScope = access_certificate_scope_sql('c.create_by', 'c.department_id');
    $departmentScope = access_department_filter_sql('d.id');
    $employeeScope = access_employee_scope_sql('u.id', 'u.department_id');

    $expiringCertificates = db_rows(
        "SELECT c.id, c.department_id, c.name, c.certificate_date, c.expiry_date, c.document, c.document_name, c.document_type, c.status, d.name AS department_name
         FROM certificates c
         LEFT JOIN departments d ON d.id = c.department_id
         WHERE c.expiry_date IS NOT NULL
           AND c.expiry_date != '0000-00-00'
           AND c.expiry_date >= '$todayDate'
           AND c.expiry_date <= '$reminderEndDate'
           $certificateScope
         ORDER BY c.expiry_date ASC, c.id DESC"
    );
    $pendingStatus = (int) certificate_status_pending();
    $approvedStatus = (int) certificate_status_active();

    $pendingCertificates = db_rows(
        "SELECT c.id, c.department_id, c.name, c.certificate_date, c.expiry_date, c.document, c.document_name, c.document_type, c.status, d.name AS department_name
         FROM certificates c
         LEFT JOIN departments d ON d.id = c.department_id
         WHERE c.status = $pendingStatus
           $certificateScope
         ORDER BY c.id DESC"
    );

    if (!$isOwnDataOnly) {
        $totalDepartments = (int) (db_row("SELECT COUNT(*) AS total FROM departments d WHERE 1=1 $departmentScope")['total'] ?? 0);
        $totalEmployees = (int) (db_row("SELECT COUNT(*) AS total FROM users u WHERE u.user_type = 'employee' $employeeScope")['total'] ?? 0);
    }
    $totalPendingCertificates = count($pendingCertificates);
    $totalApprovedCertificates = (int) (db_row("SELECT COUNT(*) AS total FROM certificates c WHERE c.status = $approvedStatus $certificateScope")['total'] ?? 0);
    $totalAllCertificates = (int) (db_row("SELECT COUNT(*) AS total FROM certificates c WHERE 1=1 $certificateScope")['total'] ?? 0);
    $applyingStatus = (int) certificate_status_applying();
    $totalApplyingCertificates = (int) (db_row("SELECT COUNT(*) AS total FROM certificates c WHERE c.status = $applyingStatus $certificateScope")['total'] ?? 0);
    $totalTodayExpireCertificates = (int) (db_row("SELECT COUNT(*) AS total FROM certificates c WHERE c.expiry_date = '$todayDate' $certificateScope")['total'] ?? 0);

    if (!$isOwnDataOnly) {
        $deptStats = db_rows(
            "SELECT d.name AS department_name, COUNT(c.id) AS total_certificates
             FROM departments d
             LEFT JOIN certificates c ON c.department_id = d.id
             WHERE 1=1 $departmentScope
             GROUP BY d.id, d.name
             ORDER BY total_certificates DESC, d.name ASC"
        );
        foreach ($deptStats as $deptStat) {
            $departmentChartLabels[] = (string) ($deptStat['department_name'] ?? 'Unknown');
            $departmentChartCounts[] = (int) ($deptStat['total_certificates'] ?? 0);
        }

        $empStats = db_rows(
            "SELECT d.name AS department_name, COUNT(u.id) AS total_employees
             FROM departments d
             LEFT JOIN users u ON u.department_id = d.id AND u.user_type = 'employee'
             WHERE 1=1 $departmentScope
             GROUP BY d.id, d.name
             ORDER BY total_employees DESC, d.name ASC"
        );
        foreach ($empStats as $empStat) {
            $empChartLabels[] = (string) ($empStat['department_name'] ?? 'Unknown');
            $empChartCounts[] = (int) ($empStat['total_employees'] ?? 0);
        }
    }
}

include 'include/main.php';
?>
      <!-- Row 1: Top Statistics Cards -->
      <?php
      $approvalRate = $totalAllCertificates > 0 ? round(($totalApprovedCertificates / $totalAllCertificates) * 100) : 0;
      $statCards = [
          [
              'tone' => 'primary',
              'label' => 'Total Departments',
              'value' => $totalDepartments,
              'icon' => 'building-2',
              'hint_icon' => 'layers',
              'hint' => 'Active departments',
              'sparkline' => 'sparkline-jobs',
              'url' => 'department/index.php',
              'module' => 'department',
          ],
          [
              'tone' => 'success',
              'label' => 'Total Employees',
              'value' => $totalEmployees,
              'icon' => 'users',
              'hint_icon' => 'user-check',
              'hint' => $isDepartmentHead ? 'Employees in your department' : 'Registered employees',
              'sparkline' => 'sparkline-applications',
              'url' => 'employee/index.php',
              'module' => 'employee',
          ],
          [
              'tone' => 'teal',
              'label' => 'Total Certificates',
              'value' => $totalAllCertificates,
              'icon' => 'files',
              'hint_icon' => 'file-stack',
              'hint' => $isOwnDataOnly ? 'Your certificates' : ($isDepartmentHead ? 'Certificates in your department' : 'All certificates'),
              'sparkline' => 'sparkline-total-certificates',
              'url' => 'certificate/index.php',
              'module' => 'certificate',
          ],
          [
              'tone' => 'violet',
              'label' => 'Approved Certificates',
              'value' => $totalApprovedCertificates,
              'icon' => 'badge-check',
              'hint_icon' => 'trending-up',
              'hint' => $approvalRate . '% approval rate',
              'sparkline' => 'sparkline-hired',
              'url' => 'certificate/index.php',
              'module' => 'certificate',
          ],
          [
              'tone' => 'warning',
              'label' => 'Pending Certificates',
              'value' => $totalPendingCertificates,
              'icon' => 'clock',
              'hint_icon' => 'hourglass',
              'hint' => 'Awaiting approval',
              'sparkline' => 'sparkline-interviews',
              'url' => 'certificate/index.php',
              'module' => 'certificate',
          ],
          [
              'tone' => 'danger',
              'label' => 'Today Expire Certificates',
              'value' => $totalTodayExpireCertificates,
              'icon' => 'calendar-x',
              'hint_icon' => 'alarm-clock',
              'hint' => 'Expiring on ' . date('d M Y'),
              'sparkline' => 'sparkline-today-expire',
              'url' => 'certificate/index.php',
              'module' => 'certificate',
          ],
          [
              'tone' => 'info',
              'label' => 'Applying Certificates',
              'value' => $totalApplyingCertificates,
              'icon' => 'refresh-cw',
              'hint_icon' => 'send',
              'hint' => 'Applied for renewal',
              'sparkline' => 'sparkline-applying',
              'url' => 'certificate/index.php',
              'module' => 'certificate',
          ],
      ];
      if ($isDepartmentHead) {
          $statCards = array_values(array_filter($statCards, function ($card) {
              return $card['module'] !== 'department';
          }));
      } elseif ($isOwnDataOnly) {
          $statCards = array_values(array_filter($statCards, function ($card) {
              return $card['module'] === 'certificate';
          }));
      }
      $statCardCol = count($statCards) % 3 === 0 ? 'col-sm-6 col-xl-4' : 'col-sm-6 col-xl-3';
      ?>
      <div class="row g-4 mb-4">
        <?php foreach ($statCards as $statCard) { ?>
        <div class="<?php echo $statCardCol; ?>">
          <div class="card h-100 dash-stat-card dash-tone-<?php echo $statCard['tone']; ?>">
            <div class="card-body">
              <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div>
                  <p class="dash-stat-label mb-1"><?php echo htmlspecialchars($statCard['label'], ENT_QUOTES, 'UTF-8'); ?></p>
                  <h3 class="dash-stat-value mb-0"><span class="counter-value"><?php echo number_format($statCard['value']); ?></span></h3>
                </div>
                <div class="dash-stat-icon">
                  <i data-lucide="<?php echo $statCard['icon']; ?>"></i>
                </div>
              </div>
              <div class="d-flex align-items-end justify-content-between gap-2">
                <span class="dash-stat-hint">
                  <i data-lucide="<?php echo $statCard['hint_icon']; ?>"></i>
                  <?php echo htmlspecialchars($statCard['hint'], ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <div id="<?php echo $statCard['sparkline']; ?>"></div>
              </div>
            </div>
            <?php if ($showDashboardData && permission_can($statCard['module'], 'view')) { ?>
              <a href="<?php echo htmlspecialchars($base_url . $statCard['url'], ENT_QUOTES, 'UTF-8'); ?>" class="stretched-link" aria-label="<?php echo htmlspecialchars($statCard['label'], ENT_QUOTES, 'UTF-8'); ?>"></a>
            <?php } ?>
          </div>
        </div>
        <?php } ?>
      </div>

      <?php if ($showDashboardData && !empty($pendingCertificates)) { ?>
      <!-- Pending Certificates (Admin) -->
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="card dash-table-card dash-tone-warning">
            <div class="card-header dash-table-header">
              <div class="d-flex align-items-center gap-3">
                <div class="dash-table-icon">
                  <i data-lucide="file-clock"></i>
                </div>
                <div>
                  <div class="d-flex align-items-center gap-2">
                    <h6 class="mb-0">Pending Certificates</h6>
                    <span class="dash-count-pill"><?php echo count($pendingCertificates); ?></span>
                  </div>
                  <p class="dash-table-subtitle mb-0"><?php echo $isOwnDataOnly ? 'Your certificates waiting for approval' : 'Certificates waiting for your review &amp; approval'; ?></p>
                </div>
              </div>
              <a href="<?php echo htmlspecialchars($base_url . 'certificate/index.php', ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-sm dash-view-all">
                View All <i data-lucide="arrow-right"></i>
              </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                  <table class="table align-middle mb-0 dash-table" id="pendingCertificatesTable">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Certificate Name</th>
                        <th>Department</th>
                        <th>Certificate Date</th>
                        <th>Expiry Date</th>
                        <th>Document</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $today = date('Y-m-d');
                      foreach ($pendingCertificates as $index => $cert) {
                          $certName = (string) ($cert['name'] ?? '');
                          $deptName = (string) ($cert['department_name'] ?? '');
                          $certDate = (string) ($cert['certificate_date'] ?? '');
                          $expiryDate = (string) ($cert['expiry_date'] ?? '');
                          $docUrl = certificate_upload_url($cert['document'] ?? '');
                          $docName = (string) ($cert['document_name'] ?? '');
                          $docType = (string) ($cert['document_type'] ?? '');
                          $isExpired = $expiryDate !== '' && $expiryDate !== '0000-00-00' && $expiryDate < $today;
                      ?>
                      <tr>
                        <td><span class="dash-row-index"><?php echo $index + 1; ?></span></td>
                        <td>
                          <div class="dash-cert-name">
                            <span class="dash-cert-avatar"><i data-lucide="award"></i></span>
                            <span><?php echo htmlspecialchars($certName !== '' ? $certName : '-', ENT_QUOTES, 'UTF-8'); ?></span>
                          </div>
                        </td>
                        <td><span class="dash-dept-pill"><i data-lucide="building-2"></i><?php echo htmlspecialchars($deptName !== '' ? $deptName : '-', ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><span class="dash-date"><i data-lucide="calendar-days"></i><?php echo htmlspecialchars(certificate_format_date($certDate), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                          <span class="dash-date"><i data-lucide="calendar-x"></i><?php echo htmlspecialchars(certificate_format_date($expiryDate), ENT_QUOTES, 'UTF-8'); ?></span>
                          <?php if ($isExpired) { ?>
                            <span class="dash-days-pill is-danger ms-1">Expired</span>
                          <?php } ?>
                        </td>
                        <td>
                          <?php if ($docUrl !== '') {
                              $label = $docName !== '' ? $docName : ($docType === 'pdf' ? 'PDF' : 'Image');
                              $icon = $docType === 'pdf' ? 'file-text' : 'image';
                          ?>
                            <a class="certificate-doc-link dash-doc-chip" href="<?php echo htmlspecialchars($docUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" title="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>">
                              <i data-lucide="<?php echo $icon; ?>"></i>
                              <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                          <?php } else { ?>
                            <span class="dash-muted-dash">&mdash;</span>
                          <?php } ?>
                        </td>
                        <td>
                          <div class="certificate-pending-cell">
                            <?php echo certificate_status_badge(certificate_status_pending()); ?>
                            <?php if (permission_can('certificate', 'status')) { ?>
                              <button type="button" class="btn btn-sm btn-approve-certificate dash-approve-btn" data-id="<?php echo (int) $cert['id']; ?>" data-name="<?php echo htmlspecialchars($certName, ENT_QUOTES, 'UTF-8'); ?>" title="Approve">
                                <i data-lucide="check"></i> Approve
                              </button>
                            <?php } ?>
                          </div>
                        </td>
                      </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
                <div id="pendingCertificatesPagination" class="mt-3 d-flex justify-content-end"></div>
            </div>
          </div>
        </div>
      </div>
      <?php } ?>

      <?php if ($showDashboardData && !empty($expiringCertificates)) { ?>
      <!-- Expiring Soon Certificates (Admin) -->
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="card dash-table-card dash-tone-danger">
            <div class="card-header dash-table-header">
              <div class="d-flex align-items-center gap-3">
                <div class="dash-table-icon">
                  <i data-lucide="bell-ring"></i>
                </div>
                <div>
                  <div class="d-flex align-items-center flex-wrap gap-2">
                    <h6 class="mb-0">Expiring Soon Certificates</h6>
                    <span class="dash-count-pill"><?php echo count($expiringCertificates); ?></span>
                    <span class="dash-window-pill"><i data-lucide="alarm-clock"></i>Within <?php echo $reminderDays; ?> days</span>
                  </div>
                  <p class="dash-table-subtitle mb-0">Renew these certificates before they expire</p>
                </div>
              </div>
              <a href="<?php echo htmlspecialchars($base_url . 'certificate/index.php', ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-sm dash-view-all">
                View All <i data-lucide="arrow-right"></i>
              </a>
            </div>
            <div class="card-body">
              <?php if (empty($expiringCertificates)) { ?>
                <div class="dash-empty-state">
                  <div class="dash-empty-icon"><i data-lucide="shield-check"></i></div>
                  <p class="mb-0">No certificates expiring within <?php echo $reminderDays; ?> days.</p>
                </div>
              <?php } else { ?>
                <div class="table-responsive">
                  <table class="table align-middle mb-0 dash-table" id="expiringCertificatesTable">
                    <thead>
                      <tr>
                        <th>#</th>
                        <th>Certificate Name</th>
                        <th>Department</th>
                        <th>Certificate Date</th>
                        <th>Expiry Date</th>
                        <th>Document</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php
                      $todayTs = strtotime(date('Y-m-d'));
                      foreach ($expiringCertificates as $index => $cert) {
                          $certName = (string) ($cert['name'] ?? '');
                          $deptName = (string) ($cert['department_name'] ?? '');
                          $certDate = (string) ($cert['certificate_date'] ?? '');
                          $expiryDate = (string) ($cert['expiry_date'] ?? '');
                          $docUrl = certificate_upload_url($cert['document'] ?? '');
                          $docName = (string) ($cert['document_name'] ?? '');
                          $docType = (string) ($cert['document_type'] ?? '');
                          $daysLeft = (int) round((strtotime($expiryDate) - $todayTs) / 86400);
                          $certStatus = certificate_normalize_status($cert['status'] ?? 0);
                          $urgency = $daysLeft <= 3 ? 'is-danger' : ($daysLeft <= 7 ? 'is-orange' : 'is-warning');
                      ?>
                      <tr class="dash-urgency-row <?php echo $urgency; ?>">
                        <td><span class="dash-row-index"><?php echo $index + 1; ?></span></td>
                        <td>
                          <div class="dash-cert-name">
                            <span class="dash-cert-avatar"><i data-lucide="award"></i></span>
                            <span><?php echo htmlspecialchars($certName !== '' ? $certName : '-', ENT_QUOTES, 'UTF-8'); ?></span>
                          </div>
                        </td>
                        <td><span class="dash-dept-pill"><i data-lucide="building-2"></i><?php echo htmlspecialchars($deptName !== '' ? $deptName : '-', ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td><span class="dash-date"><i data-lucide="calendar-days"></i><?php echo htmlspecialchars(certificate_format_date($certDate), ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td>
                          <span class="dash-date"><i data-lucide="calendar-x"></i><?php echo htmlspecialchars(certificate_format_date($expiryDate), ENT_QUOTES, 'UTF-8'); ?></span>
                          <span class="dash-days-pill <?php echo $urgency; ?> ms-1"><i data-lucide="hourglass"></i><?php echo $daysLeft === 0 ? 'Today' : ($daysLeft === 1 ? '1 day left' : $daysLeft . ' days left'); ?></span>
                        </td>
                        <td>
                          <?php if ($docUrl !== '') {
                              $label = $docName !== '' ? $docName : ($docType === 'pdf' ? 'PDF' : 'Image');
                              $icon = $docType === 'pdf' ? 'file-text' : 'image';
                          ?>
                            <a class="certificate-doc-link dash-doc-chip" href="<?php echo htmlspecialchars($docUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" title="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>">
                              <i data-lucide="<?php echo $icon; ?>"></i>
                              <span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                          <?php } else { ?>
                            <span class="dash-muted-dash">&mdash;</span>
                          <?php } ?>
                        </td>
                        <td><?php echo certificate_status_badge($certStatus); ?></td>
                      </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
                <div id="expiringCertificatesPagination" class="mt-3 d-flex justify-content-end"></div>
              <?php } ?>
            </div>
          </div>
        </div>
      </div>
      <?php } ?>

      <?php if (!$isDepartmentHead && !$isOwnDataOnly) { ?>
      <!-- Row 2: Analytics Charts -->
      <div class="row g-4 mb-4">
        <!-- Department Wise Certificates -->
        <div class="col-xl-6">
          <div class="card h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center pb-2">
              <h6>Department Wise Certificates</h6>
            </div>
            <div class="card-body">
              <?php if (empty($departmentChartLabels)) { ?>
                <div class="text-muted text-center py-4">No department certificate data found.</div>
              <?php } else { ?>
                <div class="row align-items-center g-4">
                  <div class="col-md-5">
                    <div id="department-certificates-chart"></div>
                  </div>
                  <div class="col-md-7">
                    <div class="d-flex flex-column gap-3 dept-cert-legend-scroll">
                      <?php
                      $deptColors = ['#0f5e74', '#198754', '#ffc107', '#0dcaf0', '#dc3545', '#6f42c1', '#fd7e14', '#20c997'];
                      $totalDeptCerts = array_sum($departmentChartCounts);
                      foreach ($departmentChartLabels as $i => $deptLabel) {
                          $count = $departmentChartCounts[$i] ?? 0;
                          $pct = $totalDeptCerts > 0 ? round(($count / $totalDeptCerts) * 100) : 0;
                          $color = $deptColors[$i % count($deptColors)];
                      ?>
                      <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                          <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background-color: <?php echo $color; ?>;"></span>
                          <span class="text-dark fw-medium"><?php echo htmlspecialchars($deptLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="text-end">
                          <span class="fw-bold text-dark"><?php echo number_format($count); ?></span>
                          <span class="text-muted ms-1">(<?php echo $pct; ?>%)</span>
                        </div>
                      </div>
                      <?php } ?>
                    </div>
                  </div>
                </div>
              <?php } ?>
            </div>
          </div>
        </div>

        <!-- Department Wise Employees -->
        <div class="col-xl-6">
          <div class="card h-100">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center pb-2">
              <div class="d-flex align-items-center gap-2">
                <h6 class="mb-0">Department Wise Employees</h6>
                <span class="badge text-bg-light border text-dark"><?php echo number_format($totalEmployees); ?> Total</span>
              </div>
              <a href="<?php echo htmlspecialchars($base_url . 'employee/index.php', ENT_QUOTES, 'UTF-8'); ?>" class="fw-semibold text-decoration-none fs-14" style="color: #2e8599;">View Report</a>
            </div>
            <div class="card-body d-flex flex-column">
              <?php if (empty($empChartLabels)) { ?>
                <div class="text-muted text-center py-4">No department employee data found.</div>
              <?php } else {
                  $empTopLabel = $empChartLabels[0] ?? '-';
                  $empTopCount = $empChartCounts[0] ?? 0;
                  $empDeptCount = count($empChartLabels);
                  $empAvg = $empDeptCount > 0 ? round(array_sum($empChartCounts) / $empDeptCount, 1) : 0;
                  $empEmptyDepts = count(array_filter($empChartCounts, function ($c) { return (int) $c === 0; }));
              ?>
                <div class="row g-2 mb-3">
                  <div class="col-4">
                    <div class="rounded-3 p-2 px-3 h-100" style="background: linear-gradient(135deg, rgba(46,133,153,.12), rgba(46,133,153,.04));">
                      <div class="text-muted fs-12 fw-medium">Top Department</div>
                      <div class="fw-bold text-dark text-truncate" title="<?php echo htmlspecialchars($empTopLabel, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($empTopLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                      <div class="fs-12" style="color: #2e8599;"><?php echo number_format($empTopCount); ?> employees</div>
                    </div>
                  </div>
                  <div class="col-4">
                    <div class="rounded-3 p-2 px-3 h-100" style="background: linear-gradient(135deg, rgba(111,66,193,.12), rgba(111,66,193,.04));">
                      <div class="text-muted fs-12 fw-medium">Avg / Department</div>
                      <div class="fw-bold text-dark"><?php echo $empAvg; ?></div>
                      <div class="fs-12" style="color: #6f42c1;"><?php echo number_format($empDeptCount); ?> departments</div>
                    </div>
                  </div>
                  <div class="col-4">
                    <div class="rounded-3 p-2 px-3 h-100" style="background: linear-gradient(135deg, rgba(253,126,20,.12), rgba(253,126,20,.04));">
                      <div class="text-muted fs-12 fw-medium">No Employees</div>
                      <div class="fw-bold text-dark"><?php echo number_format($empEmptyDepts); ?></div>
                      <div class="fs-12" style="color: #fd7e14;">empty departments</div>
                    </div>
                  </div>
                </div>
                <?php if ($empDeptCount > 6) { ?>
                  <div class="dept-emp-search mb-3">
                    <i data-lucide="search"></i>
                    <input type="text" class="form-control form-control-sm" id="deptEmpSearch" placeholder="Search department..." autocomplete="off">
                  </div>
                <?php } ?>
                <div class="dept-emp-list" id="deptEmpList">
                  <?php
                  $empPalette = ['#2e8599', '#6f42c1', '#fd7e14', '#20c997', '#0d9bd1', '#dc3545', '#e0a800', '#198754'];
                  $empLightPalette = ['#7fd0e0', '#b69cf7', '#ffbe85', '#86ecd0', '#8fd8f5', '#f59aa4', '#ffdc73', '#7ddba4'];
                  $empTotalForPct = array_sum($empChartCounts);
                  $empMaxCount = max(1, (int) max($empChartCounts));
                  foreach ($empChartLabels as $i => $empLabel) {
                      $empCount = (int) ($empChartCounts[$i] ?? 0);
                      $empPct = $empTotalForPct > 0 ? round(($empCount / $empTotalForPct) * 100, 1) : 0;
                      $empWidth = $empCount > 0 ? max(4, round(($empCount / $empMaxCount) * 100)) : 0;
                      $empMain = $empPalette[$i % count($empPalette)];
                      $empLight = $empLightPalette[$i % count($empLightPalette)];
                      $empWords = preg_split('/[^A-Za-z0-9]+/', $empLabel, -1, PREG_SPLIT_NO_EMPTY);
                      $empInitials = strtoupper(substr($empWords[0] ?? '?', 0, 1) . (isset($empWords[1]) ? substr($empWords[1], 0, 1) : substr($empWords[0] ?? '', 1, 1)));
                      $empRank = $i + 1;
                  ?>
                  <div class="dept-emp-row<?php echo $empCount === 0 ? ' is-empty' : ''; ?>" data-name="<?php echo htmlspecialchars(strtolower($empLabel), ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="dept-emp-avatar" style="background-color: <?php echo $empMain; ?>1a; color: <?php echo $empMain; ?>;">
                      <?php echo htmlspecialchars($empInitials, ENT_QUOTES, 'UTF-8'); ?>
                      <?php if ($empRank <= 3 && $empCount > 0) { ?>
                        <span class="dept-emp-rank"><?php echo $empRank; ?></span>
                      <?php } ?>
                    </div>
                    <div class="flex-grow-1 min-w-0">
                      <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                        <span class="dept-emp-name text-truncate" title="<?php echo htmlspecialchars($empLabel, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($empLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="dept-emp-count text-nowrap">
                          <?php if ($empCount === 0) { ?>
                            <span class="badge rounded-pill bg-light text-muted border fw-medium">No staff</span>
                          <?php } else { ?>
                            <strong><?php echo number_format($empCount); ?></strong>
                            <small><?php echo $empPct; ?>%</small>
                          <?php } ?>
                        </span>
                      </div>
                      <div class="dept-emp-track">
                        <div class="dept-emp-fill" style="width: <?php echo $empWidth; ?>%; background: linear-gradient(90deg, <?php echo $empLight; ?>, <?php echo $empMain; ?>); animation-delay: <?php echo min($i, 15) * 60; ?>ms;"></div>
                      </div>
                    </div>
                  </div>
                  <?php } ?>
                  <div class="text-muted text-center fs-13 py-4 d-none" id="deptEmpNoMatch">No department matches your search.</div>
                </div>
                <?php if ($empDeptCount > 8) { ?>
                  <div class="text-muted fs-12 text-center mt-2 pt-2 border-top">
                    Showing all <?php echo number_format($empDeptCount); ?> departments &middot; scroll for more
                  </div>
                <?php } ?>
              <?php } ?>
            </div>
          </div>
        </div>
      </div>
      <?php } ?>

      <?php if ($showStatusOverview) { ?>
      <!-- Row 3: Status Overview -->
      <?php
      $statusOverview = [
          ['label' => 'Approved', 'value' => $totalApprovedCertificates, 'color' => '#7c3aed', 'icon' => 'badge-check'],
          ['label' => 'Pending', 'value' => $totalPendingCertificates, 'color' => '#f59e0b', 'icon' => 'clock'],
          ['label' => 'Today Expire', 'value' => $totalTodayExpireCertificates, 'color' => '#ef4444', 'icon' => 'calendar-x'],
          ['label' => 'Applying', 'value' => $totalApplyingCertificates, 'color' => '#0ea5e9', 'icon' => 'refresh-cw'],
      ];
      ?>
      <div class="row g-4 mb-4">
        <div class="col-12">
          <div class="card h-100 dash-table-card dash-tone-violet">
            <div class="card-header dash-table-header">
              <div class="d-flex align-items-center gap-3">
                <div class="dash-table-icon">
                  <i data-lucide="pie-chart"></i>
                </div>
                <div>
                  <h6 class="mb-0">Status Overview</h6>
                  <p class="dash-table-subtitle mb-0">Current share of each certificate status</p>
                </div>
              </div>
            </div>
            <div class="card-body">
              <div class="row g-4 align-items-center">
                <div class="col-md-5">
                  <div id="certificate-status-chart"></div>
                </div>
                <div class="col-md-7">
                  <div class="status-overview-list">
                    <?php foreach ($statusOverview as $statusItem) {
                        $statusPercent = $totalAllCertificates > 0 ? round(($statusItem['value'] / $totalAllCertificates) * 100) : 0;
                    ?>
                    <div class="status-overview-item" style="--status-c: <?php echo $statusItem['color']; ?>;">
                      <span class="status-overview-icon"><i data-lucide="<?php echo $statusItem['icon']; ?>"></i></span>
                      <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <span class="status-overview-label"><?php echo htmlspecialchars($statusItem['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                          <span class="status-overview-value"><?php echo (int) $statusItem['value']; ?> <small><?php echo $statusPercent; ?>%</small></span>
                        </div>
                        <div class="status-overview-track"><span style="width: <?php echo $statusPercent; ?>%;"></span></div>
                      </div>
                    </div>
                    <?php } ?>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php } ?>
    </main>

<?php if ($showDashboardData && !empty($expiringCertificates)) { ?>
<div class="modal fade" id="expiringCertificatesModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <h5 class="modal-title mb-0">Expiring Soon Certificates</h5>
          <span class="badge text-bg-danger"><?php echo count($expiringCertificates); ?></span>
          <span class="badge text-bg-light border text-dark">Within <?php echo $reminderDays; ?> days</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>Certificate Name</th>
                <th>Department</th>
                <th>Expiry Date</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $todayTsPopup = strtotime(date('Y-m-d'));
              foreach ($expiringCertificates as $idx => $cert) {
                  $cName = (string) ($cert['name'] ?? '');
                  $dName = (string) ($cert['department_name'] ?? '');
                  $eDate = (string) ($cert['expiry_date'] ?? '');
                  $dLeft = (int) round((strtotime($eDate) - $todayTsPopup) / 86400);
                  $cStatus = certificate_normalize_status($cert['status'] ?? 0);
              ?>
              <tr>
                <td><?php echo $idx + 1; ?></td>
                <td class="fw-medium"><?php echo htmlspecialchars($cName !== '' ? $cName : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($dName !== '' ? $dName : '-', ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                  <?php echo htmlspecialchars(certificate_format_date($eDate), ENT_QUOTES, 'UTF-8'); ?>
                  <span class="badge text-bg-warning ms-1"><?php echo $dLeft === 0 ? 'Today' : ($dLeft . ' days left'); ?></span>
                </td>
                <td><?php echo certificate_status_badge($cStatus); ?></td>
              </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <a href="<?php echo htmlspecialchars($base_url . 'certificate/index.php', ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-outline-primary">View All Certificates</a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
<?php } ?>

<?php if ($showDashboardData && permission_can('certificate', 'status')) { ?>
<div class="modal fade" id="approveCertificateModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Approve Certificate</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0">Are you sure you want to approve <strong id="approveCertificateName">this certificate</strong>?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" id="confirmApproveCertificate">Approve</button>
      </div>
    </div>
  </div>
</div>
<?php } ?>
<?php include 'include/footer.php'; ?>
<?php include 'include/js.php'; ?>
<?php if ($showDashboardData) { ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    function initTablePagination(tableId, paginationId, perPage) {
      var table = document.getElementById(tableId);
      var pagination = document.getElementById(paginationId);
      if (!table || !pagination) {
        return;
      }

      var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
      var totalPages = Math.ceil(rows.length / perPage);
      if (totalPages <= 1) {
        pagination.innerHTML = '';
        return;
      }

      var currentPage = 1;

      function renderPage(page) {
        currentPage = page;
        var start = (page - 1) * perPage;
        var end = start + perPage;

        rows.forEach(function (row, idx) {
          row.style.display = (idx >= start && idx < end) ? '' : 'none';
        });

        var html = '<nav><ul class="pagination pagination-sm mb-0">';
        html += '<li class="page-item' + (currentPage === 1 ? ' disabled' : '') + '"><a class="page-link" href="#" data-page="' + (currentPage - 1) + '">Prev</a></li>';
        for (var p = 1; p <= totalPages; p++) {
          html += '<li class="page-item' + (p === currentPage ? ' active' : '') + '"><a class="page-link" href="#" data-page="' + p + '">' + p + '</a></li>';
        }
        html += '<li class="page-item' + (currentPage === totalPages ? ' disabled' : '') + '"><a class="page-link" href="#" data-page="' + (currentPage + 1) + '">Next</a></li>';
        html += '</ul></nav>';
        pagination.innerHTML = html;
      }

      pagination.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-page]');
        if (!link) {
          return;
        }
        e.preventDefault();
        var targetPage = parseInt(link.getAttribute('data-page'), 10);
        if (targetPage >= 1 && targetPage <= totalPages && targetPage !== currentPage) {
          renderPage(targetPage);
        }
      });

      renderPage(1);
    }

    initTablePagination('pendingCertificatesTable', 'pendingCertificatesPagination', 5);
    initTablePagination('expiringCertificatesTable', 'expiringCertificatesPagination', 5);

    var expiringModalEl = document.getElementById('expiringCertificatesModal');
    if (expiringModalEl && typeof bootstrap !== 'undefined') {
      new bootstrap.Modal(expiringModalEl).show();
    }

    var deptChartEl = document.querySelector('#department-certificates-chart');
    if (deptChartEl && typeof ApexCharts !== 'undefined') {
      var deptChart = new ApexCharts(deptChartEl, {
        chart: {
          type: 'donut',
          height: 260
        },
        series: <?php echo json_encode($departmentChartCounts); ?>,
        labels: <?php echo json_encode($departmentChartLabels); ?>,
        colors: ['#0f5e74', '#198754', '#ffc107', '#0dcaf0', '#dc3545', '#6f42c1', '#fd7e14', '#20c997'],
        legend: {
          show: false
        },
        dataLabels: {
          enabled: false
        },
        plotOptions: {
          pie: {
            donut: {
              size: '68%',
              labels: {
                show: true,
                total: {
                  show: true,
                  label: 'Total',
                  formatter: function (w) {
                    return w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0);
                  }
                }
              }
            }
          }
        }
      });
      deptChart.render();
    }

    <?php if ($showStatusOverview) { ?>
    var statusChartEl = document.querySelector('#certificate-status-chart');
    if (statusChartEl && typeof ApexCharts !== 'undefined') {
      var statusTotal = <?php echo (int) $totalAllCertificates; ?>;
      new ApexCharts(statusChartEl, {
        chart: {
          type: 'donut',
          height: 250,
          fontFamily: 'inherit',
          animations: { enabled: true, easing: 'easeinout', speed: 800 }
        },
        series: <?php echo json_encode(array_map(function ($item) { return (int) $item['value']; }, $statusOverview)); ?>,
        labels: <?php echo json_encode(array_column($statusOverview, 'label')); ?>,
        colors: <?php echo json_encode(array_column($statusOverview, 'color')); ?>,
        stroke: { width: 4, colors: ['#fff'] },
        legend: { show: false },
        dataLabels: { enabled: false },
        tooltip: {
          y: {
            formatter: function (val) {
              return val + (val === 1 ? ' certificate' : ' certificates');
            }
          }
        },
        plotOptions: {
          pie: {
            expandOnClick: true,
            donut: {
              size: '72%',
              labels: {
                show: true,
                name: { fontSize: '13px', color: '#667085', offsetY: 18 },
                value: { fontSize: '28px', fontWeight: 800, color: '#101828', offsetY: -14 },
                total: {
                  show: true,
                  showAlways: true,
                  label: 'Total',
                  fontSize: '13px',
                  color: '#667085',
                  formatter: function () {
                    return statusTotal;
                  }
                }
              }
            }
          }
        }
      }).render();
    }
    <?php } ?>

    var deptEmpSearch = document.getElementById('deptEmpSearch');
    if (deptEmpSearch) {
      var deptEmpRows = Array.prototype.slice.call(document.querySelectorAll('#deptEmpList .dept-emp-row'));
      var deptEmpNoMatch = document.getElementById('deptEmpNoMatch');
      deptEmpSearch.addEventListener('input', function () {
        var term = deptEmpSearch.value.trim().toLowerCase();
        var visible = 0;
        deptEmpRows.forEach(function (row) {
          var match = term === '' || row.getAttribute('data-name').indexOf(term) !== -1;
          row.classList.toggle('d-none', !match);
          if (match) {
            visible++;
          }
        });
        if (deptEmpNoMatch) {
          deptEmpNoMatch.classList.toggle('d-none', visible > 0);
        }
      });
    }

    <?php if (permission_can('certificate', 'status')) { ?>
    var storeUrl = <?php echo json_encode($base_url . 'certificate/store.php'); ?>;
    var approveModalEl = document.getElementById('approveCertificateModal');
    var approveModal = approveModalEl ? new bootstrap.Modal(approveModalEl) : null;
    var approveNameEl = document.getElementById('approveCertificateName');
    var confirmApproveBtn = document.getElementById('confirmApproveCertificate');
    var approveId = 0;

    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.btn-approve-certificate');
      if (!btn || !approveModal) {
        return;
      }

      approveId = btn.getAttribute('data-id');
      if (approveNameEl) {
        approveNameEl.textContent = btn.getAttribute('data-name') || 'this certificate';
      }
      approveModal.show();
    });

    if (confirmApproveBtn) {
      confirmApproveBtn.addEventListener('click', function () {
        if (!approveId) {
          return;
        }
        confirmApproveBtn.disabled = true;
        var formData = new FormData();
        formData.append('action', 'approve');
        formData.append('id', approveId);

        fetch(storeUrl, {
          method: 'POST',
          body: formData
        })
          .then(function (response) {
            return response.json();
          })
          .then(function (res) {
            if (res && res.status) {
              approveModal.hide();
              window.location.reload();
            } else {
              alert((res && res.message) ? res.message : 'Unable to approve certificate.');
              confirmApproveBtn.disabled = false;
            }
          })
          .catch(function () {
            alert('Something went wrong while approving the certificate.');
            confirmApproveBtn.disabled = false;
          });
      });
    }
    <?php } ?>
  });
</script>
<?php } ?>