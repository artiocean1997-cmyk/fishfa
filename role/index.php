<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/role.php';
require_login();
require_permission('role', 'view');

role_ensure_schema();

$canAdd = permission_can('role', 'add');
$canEdit = permission_can('role', 'edit');

$page_title = 'Roles | ' . APP_NAME;
$minimal_assets = true;
$keep_open = true;
$extra_css = [
    'assets/libs/datatables/dataTables.bootstrap5.min.css',
];
include dirname(__DIR__) . '/include/main.php';
?>
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <h4 class="mb-1 fw-semibold">Roles</h4>
          <p class="text-muted mb-0">Create roles and set module-wise permissions.</p>
        </div>
        <?php if ($canAdd): ?>
        <button type="button" class="btn btn-primary" id="btnAddRole">
          <i data-lucide="plus" class="me-1 fs-16"></i> Add Role
        </button>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">Role List</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 module-table w-100" id="roleTable">
              <thead>
                <tr>
                  <th style="width: 70px;">#</th>
                  <th>Name</th>
                  <th style="width: 140px;">Users</th>
                  <th style="width: 140px;">Status</th>
                  <th class="text-end" style="width: 180px;">Action</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="roleModalLabel">Add Role</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="roleForm" novalidate>
              <div class="modal-body">
                <input type="hidden" name="id" id="roleId" value="0">
                <div class="mb-0">
                  <label class="form-label" for="roleName">Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="name" id="roleName" maxlength="150" placeholder="Enter role name" required>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="roleSaveBtn">
                  <span id="roleSaveText">Save</span>
                  <span id="roleSaveLoader" class="spinner-border spinner-border-sm d-none"></span>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="modal fade" id="roleDeleteModal" tabindex="-1" aria-labelledby="roleDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="roleDeleteModalLabel">Delete Role</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p class="mb-0">Are you sure you want to delete <strong id="deleteRoleName"></strong>?</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger" id="confirmDeleteRole">Delete</button>
            </div>
          </div>
        </div>
      </div>
    </main>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<?php include dirname(__DIR__) . '/include/js.php'; ?>
<script src="<?php echo $base_url; ?>assets/libs/jquery/jquery.min.js"></script>
<script src="<?php echo $base_url; ?>assets/libs/datatables/jquery.dataTables.min.js"></script>
<script src="<?php echo $base_url; ?>assets/libs/datatables/dataTables.bootstrap5.min.js"></script>
<script>
  $(function () {
    const storeUrl = 'store.php';
    const modalEl = document.getElementById('roleModal');
    const deleteModalEl = document.getElementById('roleDeleteModal');
    const roleModal = modalEl ? new bootstrap.Modal(modalEl) : null;
    const deleteModal = new bootstrap.Modal(deleteModalEl);
    const form = document.getElementById('roleForm');
    const idInput = document.getElementById('roleId');
    const nameInput = document.getElementById('roleName');
    const saveBtn = document.getElementById('roleSaveBtn');
    const saveText = document.getElementById('roleSaveText');
    const saveLoader = document.getElementById('roleSaveLoader');
    const modalTitle = document.getElementById('roleModalLabel');
    const deleteName = document.getElementById('deleteRoleName');
    const confirmDeleteBtn = document.getElementById('confirmDeleteRole');
    let deleteId = 0;

    const roleTable = $('#roleTable').DataTable({
      ajax: {
        url: 'ajax.php',
        dataSrc: 'data'
      },
      columns: [
        { data: null, defaultContent: '', orderable: false, searchable: false },
        { data: 'name' },
        { data: 'users', orderable: false, searchable: false },
        { data: 'status', orderable: false, searchable: false },
        { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        { data: 'id', visible: false, searchable: false }
      ],
      order: [[5, 'desc']],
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
        searchPlaceholder: 'Search role',
        emptyTable: 'No roles found. Click Add Role to create one.',
        zeroRecords: 'No matching roles found.'
      }
    });

    roleTable.on('draw', function () {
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
      if (!saveBtn) {
        return;
      }
      saveBtn.disabled = isSaving;
      saveText.classList.toggle('d-none', isSaving);
      saveLoader.classList.toggle('d-none', !isSaving);
    }

    function postStore(payload) {
      return $.ajax({
        url: storeUrl,
        method: 'POST',
        data: payload,
        dataType: 'json'
      });
    }

    function reloadTable() {
      roleTable.ajax.reload(null, false);
    }

    $('#btnAddRole').on('click', function () {
      if (!form || !roleModal) {
        return;
      }
      form.reset();
      idInput.value = '0';
      modalTitle.textContent = 'Add Role';
      roleModal.show();
      setTimeout(function () { nameInput.focus(); }, 200);
    });

    $('#roleTable').on('click', '.btn-edit-role', function () {
      if (!form || !roleModal) {
        return;
      }
      form.reset();
      idInput.value = $(this).data('id');
      nameInput.value = $(this).data('name');
      modalTitle.textContent = 'Edit Role';
      roleModal.show();
      setTimeout(function () { nameInput.focus(); }, 200);
    });

    $('#roleForm').on('submit', function (e) {
      e.preventDefault();

      const name = nameInput.value.trim();
      if (!name) {
        showToast('Please enter role name.', 'error');
        nameInput.focus();
        return;
      }

      setSaving(true);
      postStore({
        action: parseInt(idInput.value, 10) > 0 ? 'update' : 'add',
        id: idInput.value,
        name: name
      })
        .done(function (data) {
          if (data.status) {
            roleModal.hide();
            reloadTable();
            showToast(data.message || 'Role saved successfully.', 'success');
            if (data.redirect) {
              window.location.href = data.redirect;
            }
            return;
          }
          showToast(data.message || 'Unable to save role.', 'error');
        })
        .fail(function () {
          showToast('Unable to save role right now.', 'error');
        })
        .always(function () {
          setSaving(false);
        });
    });

    $('#roleTable').on('change', '.role-status', function () {
      const toggle = this;
      const id = $(toggle).data('id');
      const status = toggle.checked ? '1' : '0';
      toggle.disabled = true;

      postStore({
        action: 'status',
        id: id,
        status: status
      })
        .done(function (data) {
          if (!data.status) {
            toggle.checked = !toggle.checked;
            showToast(data.message || 'Unable to update status.', 'error');
            return;
          }
          showToast(data.message || 'Role status updated successfully.', 'success');
        })
        .fail(function () {
          toggle.checked = !toggle.checked;
          showToast('Unable to update status right now.', 'error');
        })
        .always(function () {
          toggle.disabled = false;
        });
    });

    $('#roleTable').on('click', '.btn-delete-role', function () {
      deleteId = $(this).data('id');
      deleteName.textContent = $(this).data('name');
      deleteModal.show();
    });

    $('#confirmDeleteRole').on('click', function () {
      confirmDeleteBtn.disabled = true;
      postStore({
        action: 'delete',
        id: deleteId
      })
        .done(function (data) {
          deleteModal.hide();
          if (data.status) {
            reloadTable();
            showToast(data.message || 'Role deleted successfully.', 'success');
            return;
          }
          showToast(data.message || 'Unable to delete role.', 'error');
        })
        .fail(function () {
          deleteModal.hide();
          showToast('Unable to delete role right now.', 'error');
        })
        .always(function () {
          confirmDeleteBtn.disabled = false;
        });
    });
  });
</script>
</body>
</html>
