<?php
require_once __DIR__ . '/include/auth.php';
redirect_if_logged_in();

if (!empty($isLocal)) {
    $countRow = db_row('SELECT COUNT(*) AS total FROM users');
    $userCount = (int) ($countRow['total'] ?? 0);

    if ($userCount === 0) {
        $defaultPassword = db_escape(password_hash('admin123', PASSWORD_DEFAULT));
        $name = db_escape('Admin');
        $username = db_escape('admin');
        $email = db_escape('admin@fishpa.local');
        $userType = db_escape('admin');
        db_query("INSERT INTO users (name, username, email, password, user_type, status) VALUES ('$name', '$username', '$email', '$defaultPassword', '$userType', 1)");
    }
}

permission_ensure_schema();

$page_title = 'Login | ' . APP_NAME;
$body_class = 'login-page';
$minimal_assets = true;
$keep_open = true;
include __DIR__ . '/include/css.php';
?>
  <div class="login-stage">
    <div class="login-decor" aria-hidden="true">
      <span class="decor-item decor-fall-1"><span class="decor-gear decor-gear-lg"></span></span>
      <span class="decor-item decor-fall-2"><span class="decor-gear decor-gear-md"></span></span>
      <span class="decor-item decor-fall-3"><span class="decor-gear decor-gear-lg"></span></span>
      <span class="decor-item decor-fall-4"><span class="decor-gear decor-gear-sm"></span></span>
      <span class="decor-item decor-fall-5"><span class="decor-gear decor-gear-md"></span></span>
      <span class="decor-item decor-fall-6"><span class="decor-gear decor-gear-sm"></span></span>
      <span class="decor-item decor-fall-7"><span class="decor-gear decor-gear-xs"></span></span>
      <span class="decor-item decor-fall-8"><span class="decor-drop"></span></span>
      <span class="decor-item decor-fall-9"><span class="decor-drop"></span></span>
      <span class="decor-item decor-fall-10"><span class="decor-drop"></span></span>
      <span class="decor-item decor-fall-11"><span class="decor-drop"></span></span>
      <span class="decor-item decor-fall-12"><span class="decor-drop"></span></span>
      <span class="decor-item decor-fall-13"><span class="decor-drop"></span></span>
      <span class="decor-item decor-fall-14"><span class="decor-ring decor-ring-lg"></span></span>
      <span class="decor-item decor-fall-15"><span class="decor-ring decor-ring-sm"></span></span>
      <span class="decor-item decor-fall-16"><span class="decor-ring decor-ring-md"></span></span>
      <span class="decor-item decor-fall-17"><span class="decor-ring decor-ring-sm"></span></span>
      <span class="decor-item decor-fall-18"><span class="decor-dot"></span></span>
      <span class="decor-item decor-fall-19"><span class="decor-dot"></span></span>
      <span class="decor-item decor-fall-20"><span class="decor-dot"></span></span>
      <span class="decor-item decor-fall-21"><span class="decor-dot"></span></span>
      <span class="decor-item decor-fall-22"><span class="decor-drop"></span></span>
    </div>

    <div class="login-hub-card">
      <span class="hub-corner hub-corner-tl"></span>
      <span class="hub-corner hub-corner-tr"></span>
      <span class="hub-corner hub-corner-bl"></span>
      <span class="hub-corner hub-corner-br"></span>

      <div class="login-hub-head text-center">
        <?php
        require_once __DIR__ . '/include/company_setting.php';
        $loginLogoUrl = company_setting_active_logo_url();
        ?>
        <img src="<?php echo htmlspecialchars($loginLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars(company_setting_active_project_name(), ENT_QUOTES, 'UTF-8'); ?>" class="login-hub-logo">
        <h1 class="login-hub-title"><?php echo htmlspecialchars(company_setting_active_project_name(), ENT_QUOTES, 'UTF-8'); ?></h1>
        <p class="login-hub-subtitle mb-0">Secure certificate portal for FEZZAN.</p>
      </div>

      <form id="loginForm" novalidate>
        <div class="mb-3">
          <label class="form-label login-field-label" for="login">Username</label>
          <div class="login-field">
            <i data-lucide="shield" class="login-field-icon"></i>
            <input type="text" name="login" id="login" class="form-control" placeholder="Username" autocomplete="username" required>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label login-field-label" for="password">Password</label>
          <div class="login-field">
            <i data-lucide="lock" class="login-field-icon"></i>
            <input type="password" name="password" id="password" class="form-control" placeholder="Password" autocomplete="current-password" required>
            <button class="login-eye-btn" type="button" id="togglePassword" aria-label="Show password">
              <i data-lucide="eye"></i>
            </button>
          </div>
        </div>

        <div class="login-remember mb-4">
          <input class="form-check-input" type="checkbox" name="remember" id="rememberMe" value="1">
          <label class="form-check-label" for="rememberMe">Remember me</label>
        </div>

        <button type="submit" id="loginBtn" class="btn login-submit-btn w-100">
          <span id="loginText">VALIDATE &amp; INITIATE SESSION</span>
          <span id="loginLoader" class="spinner-border spinner-border-sm d-none"></span>
          <i data-lucide="zap" class="login-submit-icon"></i>
        </button>
      </form>

      <div class="login-hub-credit text-center">
        <span>DESIGNED &amp; DEVELOPED BY</span>
        <strong>OCEAN INFOTECH</strong>
      </div>
    </div>

    <p class="login-stage-copy mb-0">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(company_setting_active_project_name(), ENT_QUOTES, 'UTF-8'); ?>. Secure certificate portal.</p>
  </div>
<?php include __DIR__ . '/include/js.php'; ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('loginForm');
    const loginInput = document.getElementById('login');
    const passwordInput = document.getElementById('password');
    const rememberInput = document.getElementById('rememberMe');
    const button = document.getElementById('loginBtn');
    const text = document.getElementById('loginText');
    const loader = document.getElementById('loginLoader');
    const togglePassword = document.getElementById('togglePassword');

    function showLoginError(message) {
      if (window.showAppToast) {
        showAppToast(message, 'error');
      } else {
        alert(message);
      }
    }

    togglePassword.addEventListener('click', function () {
      const isHidden = passwordInput.type === 'password';
      passwordInput.type = isHidden ? 'text' : 'password';
      togglePassword.innerHTML = isHidden
        ? '<i data-lucide="eye-off"></i>'
        : '<i data-lucide="eye"></i>';
      if (window.lucide) {
        lucide.createIcons();
      }
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();

      const login = loginInput.value.trim();
      const password = passwordInput.value;

      if (!login || !password) {
        if (window.showAppToast) {
          showAppToast('Please enter credential ID and encryption key.', 'error');
        }
        return;
      }

      button.disabled = true;
      text.classList.add('d-none');
      loader.classList.remove('d-none');

      const formData = new FormData();
      formData.append('login', login);
      formData.append('password', password);
      formData.append('remember', rememberInput.checked ? '1' : '0');

      fetch('<?php echo $base_url; ?>loginaction.php', {
        method: 'POST',
        body: formData
      })
        .then(function (response) { return response.json(); })
        .then(function (data) {
          if (data.status) {
            window.location.href = data.redirect || '<?php echo $base_url; ?>index.php';
            return;
          }

          showLoginError(data.message || 'Invalid username or password.');
        })
        .catch(function () {
          showLoginError('Unable to login right now. Please try again.');
        })
        .finally(function () {
          button.disabled = false;
          text.classList.remove('d-none');
          loader.classList.add('d-none');
        });
    });
  });
</script>
</body>
</html>
