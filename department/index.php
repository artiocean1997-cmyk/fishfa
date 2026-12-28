<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/department.php';
require_login();
require_permission('department', 'view');

department_ensure_table();

$canAdd = permission_can('department', 'add');

$page_title = 'Departments | ' . APP_NAME;
$minimal_assets = true;
$keep_open = true;
$extra_css = [
    'assets/libs/datatables/dataTables.bootstrap5.min.css',
];
include dirname(__DIR__) . '/include/main.php';
?>
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
          <h4 class="mb-1 fw-semibold">Departments</h4>
          <p class="text-muted mb-0">Manage department master records.</p>
        </div>
        <?php if ($canAdd): ?>
        <button type="button" class="btn btn-primary" id="btnAddDepartment">
          <i data-lucide="plus" class="me-1 fs-16"></i> Add Department
        </button>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">Department List</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 module-table w-100" id="departmentTable">
              <thead>
                <tr>
                  <th style="width: 70px;">#</th>
                  <th>Name</th>
                  <th style="width: 140px;">Status</th>
                  <th class="text-end" style="width: 140px;">Action</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="modal fade" id="departmentModal" tabindex="-1" aria-labelledby="departmentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="departmentModalLabel">Add Department</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="departmentForm" novalidate>
              <div class="modal-body">
                <input type="hidden" name="id" id="departmentId" value="0">
                <div class="mb-0">
                  <label class="form-label" for="departmentName">Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="name" id="departmentName" maxlength="150" placeholder="Enter department name" required>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="departmentSaveBtn">
                  <span id="departmentSaveText">Save</span>
                  <span id="departmentSaveLoader" class="spinner-border spinner-border-sm d-none"></span>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="modal fade" id="departmentDeleteModal" tabindex="-1" aria-labelledby="departmentDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="departmentDeleteModalLabel">Delete Department</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p class="mb-0">Are you sure you want to delete <strong id="deleteDepartmentName"></strong>?</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger" id="confirmDeleteDepartment">Delete</button>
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
    const modalEl = document.getElementById('departmentModal');
    const deleteModalEl = document.getElementById('departmentDeleteModal');
    const departmentModal = new bootstrap.Modal(modalEl);
    const deleteModal = new bootstrap.Modal(deleteModalEl);
    const form = document.getElementById('departmentForm');
    const idInput = document.getElementById('departmentId');
    const nameInput = document.getElementById('departmentName');
    const saveBtn = document.getElementById('departmentSaveBtn');
    const saveText = document.getElementById('departmentSaveText');
    const saveLoader = document.getElementById('departmentSaveLoader');
    const modalTitle = document.getElementById('departmentModalLabel');
    const deleteName = document.getElementById('deleteDepartmentName');
    const confirmDeleteBtn = document.getElementById('confirmDeleteDepartment');
    let deleteId = 0;

    const departmentTable = $('#departmentTable').DataTable({
      ajax: {
        url: 'ajax.php',
        dataSrc: 'data'
      },
      columns: [
        { data: null, defaultContent: '', orderable: false, searchable: false },
        { data: 'name' },
        { data: 'status', orderable: false, searchable: false },
        { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        { data: 'id', visible: false, searchable: false }
      ],
      order: [[4, 'desc']],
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
        searchPlaceholder: 'Search department',
        emptyTable: 'No departments found. Click Add Department to create one.',
        zeroRecords: 'No matching departments found.'
      }
    });

    departmentTable.on('draw', function () {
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

    function postStore(payload) {
      return $.ajax({
        url: storeUrl,
        method: 'POST',
        data: payload,
        dataType: 'json'
      });
    }

    function reloadTable() {
      departmentTable.ajax.reload(null, false);
    }

    $('#btnAddDepartment').on('click', function () {
      form.reset();
      idInput.value = '0';
      modalTitle.textContent = 'Add Department';
      departmentModal.show();
      setTimeout(function () { nameInput.focus(); }, 200);
    });

    $('#departmentTable').on('click', '.btn-edit-department', function () {
      form.reset();
      idInput.value = $(this).data('id');
      nameInput.value = $(this).data('name');
      modalTitle.textContent = 'Edit Department';
      departmentModal.show();
      setTimeout(function () { nameInput.focus(); }, 200);
    });

    $('#departmentForm').on('submit', function (e) {
      e.preventDefault();

      const name = nameInput.value.trim();
      if (!name) {
        showToast('Please enter department name.', 'error');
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
            departmentModal.hide();
            reloadTable();
            showToast(data.message || 'Department saved successfully.', 'success');
            return;
          }
          showToast(data.message || 'Unable to save department.', 'error');
        })
        .fail(function () {
          showToast('Unable to save department right now.', 'error');
        })
        .always(function () {
          setSaving(false);
        });
    });

    $('#departmentTable').on('change', '.department-status', function () {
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
          showToast(data.message || 'Department status updated successfully.', 'success');
        })
        .fail(function () {
          toggle.checked = !toggle.checked;
          showToast('Unable to update status right now.', 'error');
        })
        .always(function () {
          toggle.disabled = false;
        });
    });

    $('#departmentTable').on('click', '.btn-delete-department', function () {
      deleteId = $(this).data('id');
      deleteName.textContent = $(this).data('name');
      deleteModal.show();
    });

    $('#confirmDeleteDepartment').on('click', function () {
      confirmDeleteBtn.disabled = true;
      postStore({
        action: 'delete',
        id: deleteId
      })
        .done(function (data) {
          deleteModal.hide();
          if (data.status) {
            reloadTable();
            showToast(data.message || 'Department deleted successfully.', 'success');
            return;
          }
          showToast(data.message || 'Unable to delete department.', 'error');
        })
        .fail(function () {
          deleteModal.hide();
          showToast('Unable to delete department right now.', 'error');
        })
        .always(function () {
          confirmDeleteBtn.disabled = false;
        });
    });
  });
</script>
</body>
</html>
