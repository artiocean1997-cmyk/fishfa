<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/company_setting.php';

require_login();
if (!access_is_admin() && !permission_can('role', 'view')) {
  header('Location: ' . $base_url . 'access-denied.php');
  exit;
}

$setting = company_setting_get();
$logoUrl = company_setting_logo_url($setting['logo'] ?? '');

$page_title = 'Dashboard';
include dirname(__DIR__) . '/include/main.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h4 class="mb-1 fw-bold text-dark">Company Setting</h4>
    <p class="text-muted mb-0">Manage project name, phone number, logo, and expiry reminder days.</p>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h6 class="mb-0">General Settings</h6>
  </div>
  <div class="card-body">
    <form id="companySettingForm" enctype="multipart/form-data">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="projectName">Project Name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" name="project_name" id="projectName" maxlength="150" value="<?php echo htmlspecialchars((string) ($setting['project_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter project name" required>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="phoneNumber">Phone Number</label>
          <input type="text" class="form-control" name="phone_number" id="phoneNumber" maxlength="30" value="<?php echo htmlspecialchars((string) ($setting['phone_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter phone number">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="expireReminderDays">Expire Reminder Send (Days) <span class="text-danger">*</span></label>
          <input type="number" class="form-control" name="expire_reminder_days" id="expireReminderDays" min="0" step="1" inputmode="numeric" value="<?php echo (int) ($setting['expire_reminder_days'] ?? 0); ?>" placeholder="Enter days (e.g. 15)" oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
          <div class="form-text">Only integer values are allowed.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="companyLogo">Upload Logo</label>
          <input type="file" class="form-control" name="logo" id="companyLogo" accept="image/*">
          <?php if ($logoUrl !== ''): ?>
            <div class="mt-2">
              <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Company Logo" style="max-height: 60px; border-radius: 6px; border: 1px solid #dee2e6; padding: 4px;">
            </div>
          <?php endif; ?>
        </div>
      </div>

      <hr class="my-4">
      <h6 class="mb-3">Email Credentials (SMTP)</h6>
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label" for="smtpHost">SMTP Host</label>
          <input type="text" class="form-control" name="smtp_host" id="smtpHost" maxlength="150" value="<?php echo htmlspecialchars((string) ($setting['smtp_host'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. smtp.gmail.com">
        </div>
        <div class="col-md-3">
          <label class="form-label" for="smtpPort">SMTP Port</label>
          <input type="number" class="form-control" name="smtp_port" id="smtpPort" min="1" step="1" value="<?php echo (int) ($setting['smtp_port'] ?? 587); ?>" placeholder="587" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
        </div>
        <div class="col-md-3">
          <label class="form-label" for="smtpEncryption">Encryption</label>
          <?php $enc = (string) ($setting['smtp_encryption'] ?? 'tls'); ?>
          <select class="form-select" name="smtp_encryption" id="smtpEncryption">
            <option value="tls" <?php echo $enc === 'tls' ? 'selected' : ''; ?>>TLS</option>
            <option value="ssl" <?php echo $enc === 'ssl' ? 'selected' : ''; ?>>SSL</option>
            <option value="none" <?php echo $enc === 'none' ? 'selected' : ''; ?>>None</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label" for="smtpUsername">SMTP Username</label>
          <input type="text" class="form-control" name="smtp_username" id="smtpUsername" maxlength="150" value="<?php echo htmlspecialchars((string) ($setting['smtp_username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter SMTP username / email">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="smtpPassword">SMTP Password</label>
          <input type="password" class="form-control" name="smtp_password" id="smtpPassword" maxlength="255" value="<?php echo htmlspecialchars((string) ($setting['smtp_password'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter SMTP password / app password">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="mailFromAddress">From Email</label>
          <input type="email" class="form-control" name="mail_from_address" id="mailFromAddress" maxlength="150" value="<?php echo htmlspecialchars((string) ($setting['mail_from_address'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. noreply@company.com">
        </div>
        <div class="col-md-4">
          <label class="form-label" for="mailFromName">From Name</label>
          <input type="text" class="form-control" name="mail_from_name" id="mailFromName" maxlength="150" value="<?php echo htmlspecialchars((string) ($setting['mail_from_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Fishfa Certificate">
        </div>
      </div>

      <div class="mt-4">
        <button type="submit" class="btn btn-primary" id="saveCompanySettingBtn">Save Settings</button>
      </div>
    </form>
  </div>
</div>
</main>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<?php include dirname(__DIR__) . '/include/js.php'; ?>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('companySettingForm');
    var saveBtn = document.getElementById('saveCompanySettingBtn');
    var storeUrl = <?php echo json_encode($base_url . 'company-setting/store.php'); ?>;

    if (!form) {
      return;
    }

    form.addEventListener('submit', function(e) {
      e.preventDefault();
      saveBtn.disabled = true;

      var formData = new FormData(form);
      fetch(storeUrl, {
          method: 'POST',
          body: formData
        })
        .then(function(response) {
          return response.json();
        })
        .then(function(res) {
          saveBtn.disabled = false;
          if (res && res.status) {
            if (typeof showAppToast === 'function') {
              showAppToast(res.message || 'Company settings saved.', 'success');
            } else {
              alert(res.message || 'Company settings saved.');
            }
            setTimeout(function() {
              window.location.reload();
            }, 600);
          } else {
            var errMsg = (res && res.message) ? res.message : 'Unable to save settings.';
            if (typeof showAppToast === 'function') {
              showAppToast(errMsg, 'danger');
            } else {
              alert(errMsg);
            }
          }
        })
        .catch(function() {
          saveBtn.disabled = false;
          alert('Something went wrong while saving settings.');
        });
    });
  });
</script>