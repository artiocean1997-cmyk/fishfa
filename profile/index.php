<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/employee.php';
require_login();

employee_ensure_schema();

$userId = (int) ($_SESSION['user_id'] ?? 0);
$user = db_row(
    "SELECT u.id, u.name, u.username, u.email, u.mobile_no, u.address, u.profile_img, u.user_type, u.created_at,
            r.name AS role_name, d.name AS department_name
     FROM users u
     LEFT JOIN roles r ON r.id = u.role_id
     LEFT JOIN departments d ON d.id = u.department_id
     WHERE u.id = $userId
     LIMIT 1"
);

if (!$user) {
    header('Location: ' . $base_url . 'logout.php');
    exit;
}

$profileUrl = !empty($user['profile_img']) ? employee_upload_url($user['profile_img']) : '';
$roleName = trim((string) ($user['role_name'] ?? ''));
if ($roleName === '') {
    $roleName = (string) $user['user_type'] === 'admin' ? 'Admin' : '-';
}
$departmentName = trim((string) ($user['department_name'] ?? ''));

function profile_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$page_title = 'My Profile | ' . APP_NAME;
$minimal_assets = true;
$keep_open = true;
include dirname(__DIR__) . '/include/main.php';
?>
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <h4 class="mb-1 fw-semibold">My Profile</h4>
          <p class="text-muted mb-0">View and update your account details and password.</p>
        </div>
      </div>

      <div class="row g-4">
        <div class="col-lg-4">
          <div class="card h-100">
            <div class="card-body text-center py-4">
              <div class="employee-photo-preview mx-auto mb-3" style="width: 110px; height: 110px; border-radius: 50%;">
                <img src="<?php echo profile_e($profileUrl); ?>" alt="Profile" id="profileCardPhoto" class="<?php echo $profileUrl === '' ? 'd-none' : ''; ?>">
                <span id="profileCardPlaceholder" class="<?php echo $profileUrl !== '' ? 'd-none' : ''; ?>"><i data-lucide="user"></i></span>
              </div>
              <h5 class="fw-semibold mb-1" id="profileCardName"><?php echo profile_e($user['name']); ?></h5>
              <p class="text-muted mb-3" id="profileCardUsername">@<?php echo profile_e($user['username']); ?></p>
              <span class="badge bg-primary-subtle text-primary"><?php echo profile_e($roleName); ?></span>
            </div>
            <ul class="list-group list-group-flush">
              <li class="list-group-item d-flex justify-content-between gap-2">
                <span class="text-muted">Email</span>
                <span class="text-end text-break" id="profileCardEmail"><?php echo profile_e($user['email']); ?></span>
              </li>
              <?php if ($departmentName !== ''): ?>
              <li class="list-group-item d-flex justify-content-between gap-2">
                <span class="text-muted">Department</span>
                <span class="text-end"><?php echo profile_e($departmentName); ?></span>
              </li>
              <?php endif; ?>
              <li class="list-group-item d-flex justify-content-between gap-2">
                <span class="text-muted">Member Since</span>
                <span class="text-end"><?php echo !empty($user['created_at']) ? profile_e(date('d M Y', strtotime((string) $user['created_at']))) : '-'; ?></span>
              </li>
            </ul>
          </div>
        </div>

        <div class="col-lg-8">
          <div class="card mb-4">
            <div class="card-header">
              <h5 class="card-title mb-0">Edit Profile</h5>
            </div>
            <div class="card-body">
              <form id="profileForm" novalidate enctype="multipart/form-data">
                <input type="hidden" name="action" value="profile">
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label" for="profileName">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" id="profileName" maxlength="100" value="<?php echo profile_e($user['name']); ?>" placeholder="Enter name" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="profileEmail">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" name="email" id="profileEmail" maxlength="100" value="<?php echo profile_e($user['email']); ?>" placeholder="Enter email" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="profileUsername">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="username" id="profileUsername" maxlength="100" value="<?php echo profile_e($user['username']); ?>" placeholder="Enter username" autocomplete="username" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="profileMobile">Mobile No</label>
                    <input type="text" class="form-control" name="mobile_no" id="profileMobile" maxlength="10" value="<?php echo profile_e($user['mobile_no']); ?>" placeholder="Enter mobile number">
                  </div>
                  <div class="col-12">
                    <label class="form-label" for="profileAddress">Address</label>
                    <textarea class="form-control" name="address" id="profileAddress" rows="3" placeholder="Enter address"><?php echo profile_e($user['address']); ?></textarea>
                  </div>
                  <div class="col-12">
                    <label class="form-label" for="profilePhoto">Profile Image</label>
                    <div class="d-flex align-items-center gap-3">
                      <div class="employee-photo-preview">
                        <img src="<?php echo profile_e($profileUrl); ?>" alt="Profile preview" id="profilePhotoPreview" class="<?php echo $profileUrl === '' ? 'd-none' : ''; ?>">
                        <span id="profilePhotoPlaceholder" class="<?php echo $profileUrl !== '' ? 'd-none' : ''; ?>">No image</span>
                      </div>
                      <div class="flex-grow-1">
                        <input type="file" class="form-control" name="profile_img" id="profilePhoto" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="form-text">JPG, PNG, GIF, or WEBP. Image will be stored as WEBP.</div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="mt-4">
                  <button type="submit" class="btn btn-primary" id="profileSaveBtn">
                    <span id="profileSaveText">Update Profile</span>
                    <span id="profileSaveLoader" class="spinner-border spinner-border-sm d-none"></span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <div class="card" id="changePassword">
            <div class="card-header">
              <h5 class="card-title mb-0">Change Password</h5>
            </div>
            <div class="card-body">
              <form id="passwordForm" novalidate>
                <input type="hidden" name="action" value="password">
                <input type="text" name="username" value="<?php echo profile_e($user['username']); ?>" autocomplete="username" class="d-none" tabindex="-1" aria-hidden="true">
                <div class="row g-3">
                  <div class="col-md-4">
                    <label class="form-label" for="currentPassword">Current Password <span class="text-danger">*</span></label>
                    <div class="password-field">
                      <input type="password" class="form-control" name="current_password" id="currentPassword" maxlength="100" placeholder="Current password" autocomplete="current-password">
                      <button type="button" class="password-eye-btn" data-toggle-password="currentPassword" aria-label="Show password"><i data-lucide="eye"></i></button>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label" for="newPassword">New Password <span class="text-danger">*</span></label>
                    <div class="password-field">
                      <input type="password" class="form-control" name="new_password" id="newPassword" maxlength="100" placeholder="New password" autocomplete="new-password">
                      <button type="button" class="password-eye-btn" data-toggle-password="newPassword" aria-label="Show password"><i data-lucide="eye"></i></button>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label" for="confirmPassword">Confirm Password <span class="text-danger">*</span></label>
                    <div class="password-field">
                      <input type="password" class="form-control" name="confirm_password" id="confirmPassword" maxlength="100" placeholder="Confirm password" autocomplete="new-password">
                      <button type="button" class="password-eye-btn" data-toggle-password="confirmPassword" aria-label="Show password"><i data-lucide="eye"></i></button>
                    </div>
                  </div>
                  <div class="col-12">
                    <div class="form-text mt-0">Password must be at least 6 characters and contain at least 1 uppercase, 1 lowercase, and 1 number.</div>
                  </div>
                </div>
                <div class="mt-4">
                  <button type="submit" class="btn btn-primary" id="passwordSaveBtn">
                    <span id="passwordSaveText">Change Password</span>
                    <span id="passwordSaveLoader" class="spinner-border spinner-border-sm d-none"></span>
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </main>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<?php include dirname(__DIR__) . '/include/js.php'; ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const storeUrl = <?php echo json_encode($base_url . 'profile/store.php'); ?>;
    const profileForm = document.getElementById('profileForm');
    const passwordForm = document.getElementById('passwordForm');
    const nameInput = document.getElementById('profileName');
    const emailInput = document.getElementById('profileEmail');
    const usernameInput = document.getElementById('profileUsername');
    const mobileInput = document.getElementById('profileMobile');
    const photoInput = document.getElementById('profilePhoto');
    const photoPreview = document.getElementById('profilePhotoPreview');
    const photoPlaceholder = document.getElementById('profilePhotoPlaceholder');
    const currentPasswordInput = document.getElementById('currentPassword');
    const newPasswordInput = document.getElementById('newPassword');
    const confirmPasswordInput = document.getElementById('confirmPassword');

    function showToast(message, type) {
      if (window.showAppToast) {
        showAppToast(message, type);
      } else {
        alert(message);
      }
    }

    function setSaving(prefix, isSaving) {
      document.getElementById(prefix + 'SaveBtn').disabled = isSaving;
      document.getElementById(prefix + 'SaveText').classList.toggle('d-none', isSaving);
      document.getElementById(prefix + 'SaveLoader').classList.toggle('d-none', !isSaving);
    }

    function setImage(img, placeholder, url) {
      img.src = url || '';
      img.classList.toggle('d-none', !url);
      placeholder.classList.toggle('d-none', !!url);
    }

    function submitForm(form, prefix) {
      setSaving(prefix, true);
      return fetch(storeUrl, { method: 'POST', body: new FormData(form) })
        .then(function (response) { return response.json(); })
        .finally(function () { setSaving(prefix, false); });
    }

    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const input = document.getElementById(btn.getAttribute('data-toggle-password'));
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        btn.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        btn.innerHTML = visible ? '<i data-lucide="eye-off"></i>' : '<i data-lucide="eye"></i>';
        if (window.lucide) {
          lucide.createIcons();
        }
      });
    });

    mobileInput.addEventListener('input', function () {
      mobileInput.value = mobileInput.value.replace(/[^0-9]/g, '');
    });

    photoInput.addEventListener('change', function () {
      const file = photoInput.files && photoInput.files[0];
      if (!file) {
        return;
      }
      const reader = new FileReader();
      reader.onload = function (e) {
        setImage(photoPreview, photoPlaceholder, e.target.result);
      };
      reader.readAsDataURL(file);
    });

    profileForm.addEventListener('submit', function (e) {
      e.preventDefault();

      if (!nameInput.value.trim()) {
        showToast('Please enter your name.', 'error');
        nameInput.focus();
        return;
      }
      if (!emailInput.value.trim()) {
        showToast('Please enter email.', 'error');
        emailInput.focus();
        return;
      }
      if (!usernameInput.value.trim()) {
        showToast('Please enter username.', 'error');
        usernameInput.focus();
        return;
      }

      submitForm(profileForm, 'profile')
        .then(function (res) {
          if (!res || !res.status) {
            showToast((res && res.message) || 'Unable to update profile.', 'error');
            return;
          }
          showToast(res.message || 'Profile updated successfully.', 'success');
          setTimeout(function () { window.location.reload(); }, 700);
        })
        .catch(function () {
          showToast('Unable to update profile right now.', 'error');
        });
    });

    passwordForm.addEventListener('submit', function (e) {
      e.preventDefault();

      const currentPassword = currentPasswordInput.value;
      const newPassword = newPasswordInput.value;
      const confirmPassword = confirmPasswordInput.value;

      if (!currentPassword) {
        showToast('Please enter current password.', 'error');
        currentPasswordInput.focus();
        return;
      }
      if (!newPassword) {
        showToast('Please enter new password.', 'error');
        newPasswordInput.focus();
        return;
      }
      if (newPassword.length < 6) {
        showToast('Password must be at least 6 characters.', 'error');
        newPasswordInput.focus();
        return;
      }
      if (!/[A-Z]/.test(newPassword) || !/[a-z]/.test(newPassword) || !/[0-9]/.test(newPassword)) {
        showToast('Password must contain at least 1 uppercase, 1 lowercase, and 1 number.', 'error');
        newPasswordInput.focus();
        return;
      }
      if (newPassword !== confirmPassword) {
        showToast('New password and confirm password do not match.', 'error');
        confirmPasswordInput.focus();
        return;
      }

      submitForm(passwordForm, 'password')
        .then(function (res) {
          if (!res || !res.status) {
            showToast((res && res.message) || 'Unable to change password.', 'error');
            return;
          }
          passwordForm.reset();
          showToast(res.message || 'Password changed successfully.', 'success');
        })
        .catch(function () {
          showToast('Unable to change password right now.', 'error');
        });
    });
  });
</script>
