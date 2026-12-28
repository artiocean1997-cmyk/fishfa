<?php
require_once __DIR__ . '/include/auth.php';
require_login();

$page_title = 'Access Denied | ' . APP_NAME;
$minimal_assets = true;
include 'include/main.php';
?>
      <div class="card">
        <div class="card-body text-center py-5">
          <div class="avatar avatar-lg bg-danger-subtle mx-auto mb-3">
            <i data-lucide="shield-off"></i>
          </div>
          <h4 class="fw-semibold mb-2">Access Denied</h4>
          <p class="text-muted mb-4">You do not have permission to open this module. Please contact admin.</p>
          <?php if (permission_home_url() !== $base_url . 'access-denied.php'): ?>
            <a class="btn btn-primary" href="<?php echo htmlspecialchars(permission_home_url(), ENT_QUOTES, 'UTF-8'); ?>">Go to Home</a>
          <?php else: ?>
            <a class="btn btn-light" href="<?php echo $base_url; ?>logout.php">Logout</a>
          <?php endif; ?>
        </div>
      </div>
    </main>
<?php include 'include/footer.php'; ?>
<?php include 'include/js.php'; ?>
