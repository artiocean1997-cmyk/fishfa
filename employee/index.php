<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/employee.php';
require_once dirname(__DIR__) . '/include/role.php';
require_login();
require_permission('employee', 'view');

employee_ensure_schema();
role_ensure_schema();

$ownDataOnly = access_sees_own_data_only();
$canAdd = permission_can('employee', 'add') && !$ownDataOnly;
$departments = employee_active_departments();
$roles = role_active_list();
$lockEmployeeRole = access_is_department_head();
$lockedRole = $lockEmployeeRole ? employee_named_role(['Employee']) : ['id' => 0, 'name' => ''];

$page_title = ($ownDataOnly ? 'My Profile' : 'Employees') . ' | ' . APP_NAME;
$minimal_assets = true;
$keep_open = true;
$extra_css = [
    'assets/libs/datatables/dataTables.bootstrap5.min.css',
    'assets/libs/select2/select2.min.css',
    'assets/css/select2-theme.css?v=2',
];
include dirname(__DIR__) . '/include/main.php';
?>
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <h4 class="mb-1 fw-semibold"><?php echo $ownDataOnly ? 'My Profile' : 'Employees'; ?></h4>
          <p class="text-muted mb-0"><?php echo $ownDataOnly ? 'View your own employee details.' : 'Manage employee accounts and profile details.'; ?></p>
        </div>
        <?php if ($canAdd): ?>
        <button type="button" class="btn btn-primary" id="btnAddEmployee">
          <i data-lucide="plus" class="me-1 fs-16"></i> Add Employee
        </button>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0"><?php echo $ownDataOnly ? 'My Details' : 'Employee List'; ?></h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 module-table w-100" id="employeeTable">
              <thead>
                <tr>
                  <th style="width: 70px;">#</th>
                  <th style="width: 80px;">Photo</th>
                  <th>Name</th>
                  <th>Department</th>
                  <th>Role</th>
                  <th>Reporting To</th>
                  <th>Email</th>
                  <th>Username</th>
                  <th>Mobile</th>
                  <th style="width: 140px;">Status</th>
                  <th class="text-end" style="width: 140px;">Action</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="modal fade" id="employeeModal" tabindex="-1" aria-labelledby="employeeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="employeeModalLabel">Add Employee</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="employeeForm" novalidate enctype="multipart/form-data">
              <div class="modal-body">
                <input type="hidden" name="id" id="employeeId" value="0">
                <div class="row g-3">
                  <?php if (access_is_admin()): ?>
                    <div class="col-md-6">
                      <label class="form-label" for="employeeDepartment">Department <span class="text-danger">*</span></label>
                      <select class="form-select" name="department_id" id="employeeDepartment" required>
                        <option value="">Select department</option>
                        <?php foreach ($departments as $department): ?>
                          <option value="<?php echo (int) $department['id']; ?>"><?php echo htmlspecialchars((string) $department['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  <?php else: ?>
                    <input type="hidden" name="department_id" id="employeeDepartment" value="<?php echo (int) (access_current_profile()['department_id'] ?? 0); ?>">
                  <?php endif; ?>
                  <div class="col-md-6">
                    <?php if ($lockEmployeeRole): ?>
                      <label class="form-label" for="employeeRoleName">Role <span class="text-danger">*</span></label>
                      <input type="hidden" name="role_id" id="employeeRole" value="<?php echo (int) $lockedRole['id']; ?>">
                      <input type="text" class="form-control" id="employeeRoleName" value="<?php echo htmlspecialchars((string) ($lockedRole['name'] ?: 'Employee'), ENT_QUOTES, 'UTF-8'); ?>" readonly>
                    <?php else: ?>
                      <label class="form-label" for="employeeRole">Role <span class="text-danger">*</span></label>
                      <select class="form-select" name="role_id" id="employeeRole" required>
                        <option value="">Select role</option>
                        <?php foreach ($roles as $role): ?>
                          <option value="<?php echo (int) $role['id']; ?>"><?php echo htmlspecialchars((string) $role['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                      </select>
                    <?php endif; ?>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="employeeName">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" id="employeeName" maxlength="100" placeholder="Enter employee name" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="employeeEmail">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" name="email" id="employeeEmail" maxlength="100" placeholder="Enter email" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="employeeUsername">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="username" id="employeeUsername" maxlength="100" placeholder="Enter username" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="employeePassword">Password <span class="text-danger" id="employeePasswordRequired">*</span></label>
                    <div class="password-field">
                      <input type="password" class="form-control" name="password" id="employeePassword" maxlength="100" placeholder="Enter password" autocomplete="new-password">
                      <button type="button" class="password-eye-btn" id="toggleEmployeePassword" aria-label="Show password">
                        <i data-lucide="eye"></i>
                      </button>
                    </div>
                    <div class="form-text" id="employeePasswordFormat">Password must contain at least 1 uppercase, 1 lowercase, and 1 number.</div>
                    <div class="form-text d-none" id="employeePasswordHint">Leave blank to keep the current password.</div>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="employeeMobile">Mobile No</label>
                    <input type="text" class="form-control" name="mobile_no" id="employeeMobile" maxlength="10" minlength="10" placeholder="Enter mobile number">
                  </div>
                  <?php if (access_is_admin()): ?>
                    <div class="col-md-6">
                      <label class="form-label" for="employeeReportingTo">Reporting To</label>
                      <input type="hidden" name="parent_id" id="employeeReportingToId" value="">
                      <input type="text" class="form-control" id="employeeReportingTo" value="" placeholder="Auto selected" readonly>
                    </div>
                  <?php else: ?>
                    <input type="hidden" name="parent_id" id="employeeReportingToId" value="<?php echo (int) access_current_user_id(); ?>">
                  <?php endif; ?>
                  <div class="col-12">
                    <label class="form-label" for="employeeAddress">Address</label>
                    <textarea class="form-control" name="address" id="employeeAddress" rows="3" placeholder="Enter address"></textarea>
                  </div>
                  <div class="col-12">
                    <label class="form-label" for="employeePhoto">Profile Image</label>
                    <div class="d-flex align-items-center gap-3">
                      <div class="employee-photo-preview" id="employeePhotoPreviewWrap">
                        <img src="" alt="Profile preview" id="employeePhotoPreview" class="d-none">
                        <span id="employeePhotoPlaceholder">No image</span>
                      </div>
                      <div class="flex-grow-1">
                        <input type="file" class="form-control" name="profile_img" id="employeePhoto" accept="image/jpeg,image/png,image/gif,image/webp">
                        <div class="form-text">JPG, PNG, GIF, or WEBP. Image will be stored as WEBP.</div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="employeeSaveBtn">
                  <span id="employeeSaveText">Save</span>
                  <span id="employeeSaveLoader" class="spinner-border spinner-border-sm d-none"></span>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="modal fade" id="employeeDeleteModal" tabindex="-1" aria-labelledby="employeeDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="employeeDeleteModalLabel">Delete Employee</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p class="mb-0">Are you sure you want to delete <strong id="deleteEmployeeName"></strong>?</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger" id="confirmDeleteEmployee">Delete</button>
            </div>
          </div>
        </div>
      </div>
    </main>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<?php include dirname(__DIR__) . '/include/js.php'; ?>
<script src="<?php echo $base_url; ?>assets/libs/jquery/jquery.min.js"></script>
<script src="<?php echo $base_url; ?>assets/libs/select2/select2.min.js"></script>
<script src="<?php echo $base_url; ?>assets/libs/datatables/jquery.dataTables.min.js"></script>
<script src="<?php echo $base_url; ?>assets/libs/datatables/dataTables.bootstrap5.min.js"></script>
<script>
  $(function () {
    const storeUrl = 'store.php';
    const ajaxUrl = 'ajax.php';
    const modalEl = document.getElementById('employeeModal');
    const deleteModalEl = document.getElementById('employeeDeleteModal');
    const employeeModal = new bootstrap.Modal(modalEl);
    const deleteModal = new bootstrap.Modal(deleteModalEl);
    const form = document.getElementById('employeeForm');
    const idInput = document.getElementById('employeeId');
    const departmentInput = document.getElementById('employeeDepartment');
    const roleInput = document.getElementById('employeeRole');
    const reportingInput = document.getElementById('employeeReportingTo');
    const reportingIdInput = document.getElementById('employeeReportingToId');
    const nameInput = document.getElementById('employeeName');
    const emailInput = document.getElementById('employeeEmail');
    const usernameInput = document.getElementById('employeeUsername');
    const passwordInput = document.getElementById('employeePassword');
    const passwordToggle = document.getElementById('toggleEmployeePassword');
    const mobileInput = document.getElementById('employeeMobile');
    const addressInput = document.getElementById('employeeAddress');
    const photoInput = document.getElementById('employeePhoto');
    const photoPreview = document.getElementById('employeePhotoPreview');
    const photoPlaceholder = document.getElementById('employeePhotoPlaceholder');
    const saveBtn = document.getElementById('employeeSaveBtn');
    const saveText = document.getElementById('employeeSaveText');
    const saveLoader = document.getElementById('employeeSaveLoader');
    const modalTitle = document.getElementById('employeeModalLabel');
    const passwordRequired = document.getElementById('employeePasswordRequired');
    const passwordHint = document.getElementById('employeePasswordHint');
    const deleteName = document.getElementById('deleteEmployeeName');
    const confirmDeleteBtn = document.getElementById('confirmDeleteEmployee');
    let deleteId = 0;
    let openDepartmentOnShow = false;
    let skipDepartmentReporting = false;
    let originalDepartmentId = 0;
    let originalRoleId = 0;
    let originalParentId = 0;
    let originalParentName = '';
    const hasDepartmentSelect = departmentInput.tagName === 'SELECT';
    const hasRoleSelect = roleInput.tagName === 'SELECT';
    const roleNameInput = document.getElementById('employeeRoleName');
    const lockedRoleId = '<?php echo (int) $lockedRole['id']; ?>';
    const lockedRoleName = <?php echo json_encode((string) ($lockedRole['name'] ?: 'Employee')); ?>;
    const currentUserId = <?php echo (int) access_current_user_id(); ?>;

    function setLockedRole(id, name) {
      if (hasRoleSelect) {
        return;
      }
      roleInput.value = id ? String(id) : '';
      roleNameInput.value = name || '';
    }

    function initSelect2(selector, placeholder, allowClear) {
      const $el = $(selector);
      if ($el.hasClass('select2-hidden-accessible')) {
        $el.select2('destroy');
      }
      $el.select2({
        width: '100%',
        placeholder: placeholder,
        allowClear: !!allowClear,
        dropdownParent: $('#employeeModal'),
        minimumResultsForSearch: 0
      });
    }

    function initDepartmentSelect() {
      if (!hasDepartmentSelect) {
        return;
      }
      initSelect2('#employeeDepartment', 'Select department');
    }

    function initRoleSelect() {
      if (!hasRoleSelect) {
        return;
      }
      initSelect2('#employeeRole', 'Select role');
    }

    function setDepartmentValue(value) {
      if (!hasDepartmentSelect) {
        return;
      }
      $('#employeeDepartment').val(value ? String(value) : '').trigger('change');
    }

    function setRoleValue(value) {
      if (!hasRoleSelect) {
        return;
      }
      $('#employeeRole').val(value ? String(value) : '').trigger('change');
    }

    function reportingSelectValue(value) {
      if (value === 0 || value === '0') {
        return '0';
      }
      return value ? String(value) : '';
    }

    function setReportingValue(value, name) {
      if (!reportingInput) {
        return;
      }
      const currentValue = reportingSelectValue(value);
      reportingIdInput.value = currentValue;
      reportingInput.value = currentValue === '' ? '' : (name || '');
    }

    function focusDepartmentSelect() {
      if (!hasDepartmentSelect) {
        return;
      }
      $('#employeeDepartment').select2('open');
    }

    initDepartmentSelect();
    initRoleSelect();

    $('#employeeDepartment').on('change', function () {
      if (skipDepartmentReporting) {
        return;
      }

      const isEdit = parseInt(idInput.value, 10) > 0;
      if (isEdit && String(this.value) === String(originalDepartmentId)) {
        setReportingValue(originalParentId, originalParentName);
        setRoleValue(originalRoleId);
        return;
      }

      loadDepartmentDefaults(this.value);
    });

    modalEl.addEventListener('shown.bs.modal', function () {
      if (!openDepartmentOnShow) {
        return;
      }
      openDepartmentOnShow = false;
      focusDepartmentSelect();
    });

    const employeeTable = $('#employeeTable').DataTable({
      ajax: {
        url: ajaxUrl,
        dataSrc: 'data'
      },
      columns: [
        { data: null, defaultContent: '', orderable: false, searchable: false },
        { data: 'photo', orderable: false, searchable: false },
        { data: 'name' },
        { data: 'department' },
        { data: 'role' },
        { data: 'reporting_to' },
        { data: 'email' },
        { data: 'username', visible: false },
        { data: 'mobile_no' },
        { data: 'status', orderable: false, searchable: false },
        { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        { data: 'id', visible: false, searchable: false }
      ],
      order: [[11, 'desc']],
      pageLength: 10,
      searching: true,
      autoWidth: false,
      drawCallback: function () {
        const api = this.api();
        const start = api.page.info().start;
        api.column(0, { page: 'current' }).nodes().each(function (cell, i) {
          cell.innerHTML = start + i + 1;
        });
        if (window.lucide) {
          lucide.createIcons();
        }
      },
      language: {
        search: 'Filter:',
        searchPlaceholder: 'Search employee',
        emptyTable: 'No employees found. Click Add Employee to create one.',
        zeroRecords: 'No matching employees found.'
      }
    });

    employeeTable.on('draw', function () {
      if (window.lucide) {
        lucide.createIcons();
      }
    });

    function showToast(message, type) {
      if (window.showAppToast) {
        showAppToast(message, type);
      }
    }

    function setSaving(isSaving) {
      saveBtn.disabled = isSaving;
      saveText.classList.toggle('d-none', isSaving);
      saveLoader.classList.toggle('d-none', !isSaving);
    }

    function reloadTable() {
      employeeTable.ajax.reload(null, false);
    }

    function resetPhotoPreview() {
      photoPreview.src = '';
      photoPreview.classList.add('d-none');
      photoPlaceholder.classList.remove('d-none');
    }

    function showPhotoPreview(url) {
      if (!url) {
        resetPhotoPreview();
        return;
      }
      photoPreview.src = url;
      photoPreview.classList.remove('d-none');
      photoPlaceholder.classList.add('d-none');
    }

    function setPasswordVisible(visible) {
      passwordInput.type = visible ? 'text' : 'password';
      passwordToggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
      passwordToggle.innerHTML = visible
        ? '<i data-lucide="eye-off"></i>'
        : '<i data-lucide="eye"></i>';
      if (window.lucide) {
        lucide.createIcons();
      }
    }

    function setPasswordMode(isEdit) {
      passwordRequired.classList.toggle('d-none', isEdit);
      passwordHint.classList.toggle('d-none', !isEdit);
      passwordInput.placeholder = isEdit ? 'Enter new password' : 'Enter password';
      setPasswordVisible(false);
    }

    function fillDepartmentOptions(departments, selectedId) {
      const currentValue = selectedId ? String(selectedId) : '';
      departmentInput.innerHTML = '<option value="">Select department</option>';
      (departments || []).forEach(function (department) {
        const option = document.createElement('option');
        option.value = String(department.id);
        option.textContent = department.name;
        departmentInput.appendChild(option);
      });
      departmentInput.value = currentValue;
      setDepartmentValue(currentValue);
    }

    function fillRoleOptions(roles, selectedId) {
      const currentValue = selectedId ? String(selectedId) : '';
      roleInput.innerHTML = '<option value="">Select role</option>';
      (roles || []).forEach(function (role) {
        const option = document.createElement('option');
        option.value = String(role.id);
        option.textContent = role.name;
        roleInput.appendChild(option);
      });
      roleInput.value = currentValue;
      setRoleValue(currentValue);
    }

    function loadDepartments(selectedId) {
      if (!hasDepartmentSelect) {
        return $.Deferred().resolve().promise();
      }
      return $.ajax({
        url: ajaxUrl,
        method: 'GET',
        data: {
          action: 'departments',
          current_id: selectedId || 0
        },
        dataType: 'json'
      }).done(function (data) {
        if (data.status) {
          fillDepartmentOptions(data.data, selectedId);
        }
      });
    }

    function loadRoles(selectedId) {
      if (!hasRoleSelect) {
        return $.Deferred().resolve().promise();
      }
      return $.ajax({
        url: ajaxUrl,
        method: 'GET',
        data: {
          action: 'roles',
          current_id: selectedId || 0
        },
        dataType: 'json'
      }).done(function (data) {
        if (data.status) {
          fillRoleOptions(data.data, selectedId);
        }
      });
    }

    function loadDepartmentDefaults(departmentId) {
      if (!departmentId) {
        setReportingValue('');
        setRoleValue('');
        return $.Deferred().resolve().promise();
      }

      return $.ajax({
        url: ajaxUrl,
        method: 'GET',
        data: {
          action: 'reporting_default',
          department_id: departmentId,
          exclude_id: idInput.value || 0
        },
        dataType: 'json'
      }).done(function (data) {
        if (data.status && data.data) {
          setReportingValue(data.data.id, data.data.name || '');
        }
        if (data.status && data.role && parseInt(data.role.id, 10) > 0) {
          setRoleValue(data.role.id);
        }
      });
    }

    function resetForm() {
      form.reset();
      idInput.value = '0';
      setDepartmentValue('');
      setRoleValue('');
      setLockedRole(lockedRoleId, lockedRoleName);
      setReportingValue('');
      skipDepartmentReporting = false;
      originalDepartmentId = 0;
      originalRoleId = 0;
      originalParentId = 0;
      originalParentName = '';
      resetPhotoPreview();
      setPasswordMode(false);
    }

    passwordToggle.addEventListener('click', function () {
      setPasswordVisible(passwordInput.type === 'password');
    });

    $('#btnAddEmployee').on('click', function () {
      resetForm();
      modalTitle.textContent = 'Add Employee';
      skipDepartmentReporting = true;
      $.when(loadDepartments(0), loadRoles(0)).always(function () {
        skipDepartmentReporting = false;
        if (!hasDepartmentSelect) {
          loadDepartmentDefaults(departmentInput.value);
        }
        openDepartmentOnShow = true;
        employeeModal.show();
      });
    });

    $('#employeeTable').on('click', '.btn-edit-employee', function () {
      const id = $(this).data('id');
      resetForm();
      modalTitle.textContent = 'Edit Employee';
      setPasswordMode(true);

      $.ajax({
        url: ajaxUrl,
        method: 'GET',
        data: { action: 'get', id: id },
        dataType: 'json'
      })
        .done(function (data) {
          if (!data.status || !data.data) {
            showToast(data.message || 'Unable to load employee.', 'error');
            return;
          }

          const employee = data.data;
          idInput.value = employee.id;
          nameInput.value = employee.name || '';
          emailInput.value = employee.email || '';
          usernameInput.value = employee.username || '';
          mobileInput.value = employee.mobile_no || '';
          addressInput.value = employee.address || '';
          showPhotoPreview(employee.profile_url || '');
          originalDepartmentId = employee.department_id || 0;
          originalRoleId = employee.role_id || 0;
          if (parseInt(employee.id, 10) === currentUserId) {
            setLockedRole(employee.role_id, employee.role_name || '');
          }
          originalParentId = employee.parent_id || 0;
          originalParentName = employee.parent_name || '';
          setReportingValue(originalParentId, originalParentName);

          skipDepartmentReporting = true;
          $.when(
            loadDepartments(employee.department_id),
            loadRoles(employee.role_id)
          ).always(function () {
            skipDepartmentReporting = false;
            employeeModal.show();
            setTimeout(function () { nameInput.focus(); }, 200);
          });
        })
        .fail(function () {
          showToast('Unable to load employee right now.', 'error');
        });
    });

    photoInput.addEventListener('change', function () {
      const file = photoInput.files && photoInput.files[0];
      if (!file) {
        return;
      }
      const reader = new FileReader();
      reader.onload = function (e) {
        showPhotoPreview(e.target.result);
      };
      reader.readAsDataURL(file);
    });

    $('#employeeForm').on('submit', function (e) {
      e.preventDefault();

      const isEdit = parseInt(idInput.value, 10) > 0;
      const departmentId = departmentInput.value;
      const roleId = roleInput.value;
      const name = nameInput.value.trim();
      const email = emailInput.value.trim();
      const username = usernameInput.value.trim();
      const password = passwordInput.value;

      if (!departmentId || departmentId === '0') {
        showToast(hasDepartmentSelect ? 'Please select department.' : 'Your account is not assigned to a department.', 'error');
        focusDepartmentSelect();
        return;
      }
      if (!roleId || roleId === '0') {
        showToast(hasRoleSelect ? 'Please select role.' : 'Employee role is not available. Please contact admin.', 'error');
        if (hasRoleSelect) {
          $('#employeeRole').select2('open');
        }
        return;
      }
      if (!name) {
        showToast('Please enter employee name.', 'error');
        nameInput.focus();
        return;
      }
      if (!email) {
        showToast('Please enter email.', 'error');
        emailInput.focus();
        return;
      }
      if (!username) {
        showToast('Please enter username.', 'error');
        usernameInput.focus();
        return;
      }
      if (!isEdit && !password) {
        showToast('Please enter password.', 'error');
        passwordInput.focus();
        return;
      }
      if (password && password.length < 6) {
        showToast('Password must be at least 6 characters.', 'error');
        passwordInput.focus();
        return;
      }
      if (password && (!/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/[0-9]/.test(password))) {
        showToast('Password must contain at least 1 uppercase, 1 lowercase, and 1 number.', 'error');
        passwordInput.focus();
        return;
      }

      const formData = new FormData(form);
      formData.set('action', isEdit ? 'update' : 'add');
      formData.set('id', idInput.value);

      setSaving(true);
      $.ajax({
        url: storeUrl,
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json'
      })
        .done(function (data) {
          if (data.status) {
            employeeModal.hide();
            reloadTable();
            showToast(data.message || 'Employee saved successfully.', 'success');
            return;
          }
          showToast(data.message || 'Unable to save employee.', 'error');
        })
        .fail(function () {
          showToast('Unable to save employee right now.', 'error');
        })
        .always(function () {
          setSaving(false);
        });
    });

    $('#employeeTable').on('change', '.employee-status', function () {
      const toggle = this;
      const id = $(toggle).data('id');
      const status = toggle.checked ? '1' : '0';
      toggle.disabled = true;

      $.ajax({
        url: storeUrl,
        method: 'POST',
        data: {
          action: 'status',
          id: id,
          status: status
        },
        dataType: 'json'
      })
        .done(function (data) {
          if (!data.status) {
            toggle.checked = !toggle.checked;
            showToast(data.message || 'Unable to update status.', 'error');
            return;
          }
          showToast(data.message || 'Employee status updated successfully.', 'success');
        })
        .fail(function () {
          toggle.checked = !toggle.checked;
          showToast('Unable to update status right now.', 'error');
        })
        .always(function () {
          toggle.disabled = false;
        });
    });

    $('#employeeTable').on('click', '.btn-delete-employee', function () {
      deleteId = $(this).data('id');
      deleteName.textContent = $(this).data('name');
      deleteModal.show();
    });

    $('#confirmDeleteEmployee').on('click', function () {
      confirmDeleteBtn.disabled = true;
      $.ajax({
        url: storeUrl,
        method: 'POST',
        data: {
          action: 'delete',
          id: deleteId
        },
        dataType: 'json'
      })
        .done(function (data) {
          deleteModal.hide();
          if (data.status) {
            reloadTable();
            showToast(data.message || 'Employee deleted successfully.', 'success');
            return;
          }
          showToast(data.message || 'Unable to delete employee.', 'error');
        })
        .fail(function () {
          deleteModal.hide();
          showToast('Unable to delete employee right now.', 'error');
        })
        .always(function () {
          confirmDeleteBtn.disabled = false;
        });
    });
  });
</script>
</body>
</html>
