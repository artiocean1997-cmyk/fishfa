<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/role.php';
require_login();
require_permission('role', 'view');

role_ensure_schema();

$roleId = (int) ($_GET['id'] ?? 0);
$role = role_find($roleId);

if (!$role) {
    header('Location: ' . $base_url . 'role/');
    exit;
}

$isSuper = (int) $role['is_super'] === 1;
$canEdit = permission_can('role', 'edit') && !$isSuper;
$modules = permission_modules();
$actions = permission_actions();
$matrix = permission_role_matrix($roleId);

$page_title = 'Role Permissions | ' . APP_NAME;
$minimal_assets = true;
$keep_open = true;
include dirname(__DIR__) . '/include/main.php';
?>
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <h4 class="mb-1 fw-semibold">Module Permissions</h4>
          <p class="text-muted mb-0">
            Set access for <strong><?php echo htmlspecialchars((string) $role['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
            <?php if ($isSuper): ?>
              <span class="badge text-bg-primary ms-1">All Access</span>
            <?php endif; ?>
          </p>
        </div>
        <a class="btn btn-light" href="<?php echo $base_url; ?>role/">
          <i data-lucide="arrow-left" class="me-1 fs-16"></i> Back to Roles
        </a>
      </div>

      <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
          <h5 class="card-title mb-0">Permission Matrix</h5>
          <?php if ($canEdit): ?>
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" id="permissionSelectAll">
            <label class="form-check-label" for="permissionSelectAll">Select all</label>
          </div>
          <?php endif; ?>
        </div>
        <div class="card-body">
          <?php if ($isSuper): ?>
            <div class="alert alert-info mb-4">Super Admin has full access to every module. These permissions cannot be changed.</div>
          <?php endif; ?>

          <form id="permissionForm">
            <input type="hidden" name="id" value="<?php echo (int) $role['id']; ?>">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0 permission-table">
                <thead>
                  <tr>
                    <th>Module</th>
                    <?php foreach ($actions as $actionKey => $actionLabel): ?>
                      <th class="text-center">
                        <div><?php echo htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if ($canEdit): ?>
                          <div class="form-check d-inline-flex justify-content-center mt-1 mb-0">
                            <input class="form-check-input permission-col-all" type="checkbox" data-action="<?php echo htmlspecialchars($actionKey, ENT_QUOTES, 'UTF-8'); ?>" title="Select all <?php echo htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8'); ?>">
                          </div>
                        <?php endif; ?>
                      </th>
                    <?php endforeach; ?>
                    <th class="text-center" style="width: 90px;">All</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($modules as $moduleKey => $module): ?>
                    <tr data-module="<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>">
                      <td>
                        <div class="fw-semibold"><?php echo htmlspecialchars($module['label'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <small class="text-muted"><?php echo htmlspecialchars($module['group'], ENT_QUOTES, 'UTF-8'); ?></small>
                      </td>
                      <?php foreach ($actions as $actionKey => $actionLabel): ?>
                        <?php $allowed = in_array($actionKey, $module['actions'], true); ?>
                        <td class="text-center">
                          <?php if ($allowed): ?>
                            <div class="form-check d-inline-flex justify-content-center mb-0">
                              <input
                                class="form-check-input permission-check"
                                type="checkbox"
                                name="permissions[<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>][<?php echo htmlspecialchars($actionKey, ENT_QUOTES, 'UTF-8'); ?>]"
                                value="1"
                                data-module="<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>"
                                data-action="<?php echo htmlspecialchars($actionKey, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo !empty($matrix[$moduleKey][$actionKey]) ? ' checked' : ''; ?>
                                <?php echo $canEdit ? '' : ' disabled'; ?>
                              >
                            </div>
                          <?php else: ?>
                            <span class="permission-na">-</span>
                          <?php endif; ?>
                        </td>
                      <?php endforeach; ?>
                      <td class="text-center">
                        <?php if ($canEdit): ?>
                          <div class="form-check d-inline-flex justify-content-center mb-0">
                            <input class="form-check-input permission-row-all" type="checkbox" data-module="<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>" title="Select all for this module">
                          </div>
                        <?php else: ?>
                          <span class="permission-na">-</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <?php if ($canEdit): ?>
            <div class="d-flex justify-content-end gap-2 mt-4">
              <a class="btn btn-light" href="<?php echo $base_url; ?>role/">Cancel</a>
              <button type="submit" class="btn btn-primary" id="permissionSaveBtn">
                <span id="permissionSaveText">Save Permissions</span>
                <span id="permissionSaveLoader" class="spinner-border spinner-border-sm d-none"></span>
              </button>
            </div>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </main>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<?php include dirname(__DIR__) . '/include/js.php'; ?>
<script src="<?php echo $base_url; ?>assets/libs/jquery/jquery.min.js"></script>
<script>
  $(function () {
    const canEdit = <?php echo $canEdit ? 'true' : 'false'; ?>;
    const saveBtn = document.getElementById('permissionSaveBtn');
    const saveText = document.getElementById('permissionSaveText');
    const saveLoader = document.getElementById('permissionSaveLoader');

    function showToast(message, type) {
      if (window.showAppToast) {
        showAppToast(message, type);
      }
    }

    function moduleChecks(module) {
      return $('.permission-check[data-module="' + module + '"]');
    }

    function actionChecks(action) {
      return $('.permission-check[data-action="' + action + '"]');
    }

    function syncRowState(module) {
      const checks = moduleChecks(module);
      const checked = checks.filter(':checked').length;
      const rowAll = $('.permission-row-all[data-module="' + module + '"]');
      rowAll.prop('checked', checks.length > 0 && checked === checks.length);
      rowAll.prop('indeterminate', checked > 0 && checked < checks.length);
    }

    function syncColState(action) {
      const checks = actionChecks(action);
      const checked = checks.filter(':checked').length;
      const colAll = $('.permission-col-all[data-action="' + action + '"]');
      colAll.prop('checked', checks.length > 0 && checked === checks.length);
      colAll.prop('indeterminate', checked > 0 && checked < checks.length);
    }

    function syncAllState() {
      const checks = $('.permission-check');
      const checked = checks.filter(':checked').length;
      const selectAll = $('#permissionSelectAll');
      selectAll.prop('checked', checks.length > 0 && checked === checks.length);
      selectAll.prop('indeterminate', checked > 0 && checked < checks.length);

      $('.permission-row-all').each(function () {
        syncRowState($(this).data('module'));
      });
      $('.permission-col-all').each(function () {
        syncColState($(this).data('action'));
      });
    }

    function applyViewRule(module) {
      const viewCheck = $('.permission-check[data-module="' + module + '"][data-action="view"]');
      const otherChecked = moduleChecks(module).filter('[data-action!="view"]:checked').length > 0;
      if (otherChecked) {
        viewCheck.prop('checked', true);
      }
    }

    if (canEdit) {
      syncAllState();

      $('#permissionSelectAll').on('change', function () {
        $('.permission-check').prop('checked', this.checked);
        syncAllState();
      });

      $('.permission-col-all').on('change', function () {
        const action = $(this).data('action');
        const checked = this.checked;
        actionChecks(action).each(function () {
          this.checked = checked;
          applyViewRule($(this).data('module'));
          if (action === 'view' && !checked) {
            moduleChecks($(this).data('module')).prop('checked', false);
          }
        });
        syncAllState();
      });

      $('.permission-row-all').on('change', function () {
        const module = $(this).data('module');
        moduleChecks(module).prop('checked', this.checked);
        syncAllState();
      });

      $('.permission-check').on('change', function () {
        const module = $(this).data('module');
        const action = $(this).data('action');
        if (action === 'view' && !this.checked) {
          moduleChecks(module).prop('checked', false);
        } else {
          applyViewRule(module);
        }
        syncAllState();
      });

      $('#permissionForm').on('submit', function (e) {
        e.preventDefault();

        const payload = $(this).serializeArray();
        payload.push({ name: 'action', value: 'permissions' });

        saveBtn.disabled = true;
        saveText.classList.add('d-none');
        saveLoader.classList.remove('d-none');

        $.ajax({
          url: 'store.php',
          method: 'POST',
          data: $.param(payload),
          dataType: 'json'
        })
          .done(function (data) {
            if (data.status) {
              showToast(data.message || 'Permissions saved successfully.', 'success');
              window.location.href = data.redirect || '<?php echo $base_url; ?>role/';
              return;
            }
            showToast(data.message || 'Unable to save permissions.', 'error');
            saveBtn.disabled = false;
            saveText.classList.remove('d-none');
            saveLoader.classList.add('d-none');
          })
          .fail(function () {
            showToast('Unable to save permissions right now.', 'error');
            saveBtn.disabled = false;
            saveText.classList.remove('d-none');
            saveLoader.classList.add('d-none');
          });
      });
    }
  });
</script>
</body>
</html>
