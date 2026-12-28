<?php
require_once dirname(__DIR__) . '/include/auth.php';
require_once dirname(__DIR__) . '/include/certificate.php';
require_login();
require_permission('certificate', 'view');

certificate_ensure_schema();

$canAdd = permission_can('certificate', 'add');
$ownDataOnly = access_sees_own_data_only();
$departments = certificate_active_departments();

$page_title = 'Certificates | ' . APP_NAME;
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
          <h4 class="mb-1 fw-semibold">Certificates</h4>
          <p class="text-muted mb-0"><?php echo $ownDataOnly ? 'View and manage certificates you created.' : 'Manage department certificates, dates, and documents.'; ?></p>
        </div>
        <?php if ($canAdd): ?>
        <button type="button" class="btn btn-primary" id="btnAddCertificate">
          <i data-lucide="plus" class="me-1 fs-16"></i> Add Certificate
        </button>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h5 class="card-title mb-0">Certificate List</h5>
          <div class="d-flex align-items-center gap-2">
            <label for="statusFilter" class="form-label mb-0 text-muted small">Status:</label>
            <select id="statusFilter" class="form-select form-select-sm" style="width: auto; min-width: 140px;">
              <option value="">All Status</option>
              <?php foreach (certificate_status_list() as $statusCode => $statusLabel): ?>
                <option value="<?php echo (int) $statusCode; ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 module-table w-100" id="certificateTable">
              <thead>
                <tr>
                  <th style="width: 70px;">#</th>
                  <th>Name</th>
                  <th>Department</th>
                  <th>Date</th>
                  <th>Expiry Date</th>
                  <th>No. of Employees</th>
                  <th>Document</th>
                  <th>Created By</th>
                  <th style="width: 180px;">Status</th>
                  <th class="text-end" style="width: 120px;">Action</th>
                </tr>
              </thead>
              <tbody></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="modal fade" id="certificateModal" tabindex="-1" aria-labelledby="certificateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="certificateModalLabel">Add Certificate</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="certificateForm" novalidate enctype="multipart/form-data">
              <div class="modal-body">
                <input type="hidden" name="id" id="certificateId" value="0">
                <div class="row g-3">
                  <?php if (access_is_admin()): ?>
                    <div class="col-md-6">
                      <label class="form-label" for="certificateDepartment">Department <span class="text-danger">*</span></label>
                      <select class="form-select" name="department_id" id="certificateDepartment" required>
                        <option value="">Select department</option>
                        <?php foreach ($departments as $department): ?>
                          <option value="<?php echo (int) $department['id']; ?>"><?php echo htmlspecialchars((string) $department['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  <?php else: ?>
                    <input type="hidden" name="department_id" id="certificateDepartment" value="<?php echo (int) (access_current_profile()['department_id'] ?? 0); ?>">
                  <?php endif; ?>
                  <div class="col-md-6">
                    <label class="form-label" for="certificateName">Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" id="certificateName" maxlength="150" placeholder="Enter certificate name" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="certificateDate">Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" name="certificate_date" id="certificateDate" value="<?php echo date('Y-m-d'); ?>" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="certificateExpiryDate">Expiry Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" name="expiry_date" id="certificateExpiryDate" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="certificateEmployees">Number of Employees <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="number_of_employees" id="certificateEmployees" inputmode="numeric" pattern="[0-9]*" maxlength="9" placeholder="Enter number of employees" autocomplete="off" required>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="certificateDocument">Document <span class="text-danger" id="certificateDocumentRequired">*</span></label>
                    <input type="file" class="form-control" name="document" id="certificateDocument" accept="application/pdf,image/jpeg,image/png,image/gif,image/webp,.pdf,.jpg,.jpeg,.png,.gif,.webp">
                    <div class="form-text">PDF or image. Maximum 5 MB. Images are stored as WEBP.</div>
                    <div class="form-text d-none" id="certificateDocumentHint">Leave blank to keep the current document.</div>
                    <div class="certificate-doc-preview mt-2 d-none" id="certificateDocPreview">
                      <a href="#" target="_blank" rel="noopener" id="certificateDocLink" class="certificate-doc-link">
                        <i data-lucide="file-text" id="certificateDocIcon"></i>
                        <span id="certificateDocName"></span>
                      </a>
                    </div>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="certificateSaveBtn">
                  <span id="certificateSaveText">Save</span>
                  <span id="certificateSaveLoader" class="spinner-border spinner-border-sm d-none"></span>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="modal fade" id="certificateDeleteModal" tabindex="-1" aria-labelledby="certificateDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="certificateDeleteModalLabel">Delete Certificate</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p class="mb-0">Are you sure you want to delete <strong id="deleteCertificateName"></strong>?</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger" id="confirmDeleteCertificate">Delete</button>
            </div>
          </div>
        </div>
      </div>

      <div class="modal fade" id="certificateApproveModal" tabindex="-1" aria-labelledby="certificateApproveModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="certificateApproveModalLabel">Approve Certificate</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p class="mb-0">Are you sure you want to approve <strong id="approveCertificateName"></strong>?</p>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-success" id="confirmApproveCertificate">Approve</button>
            </div>
          </div>
        </div>
      </div>
    </main>

      <div class="modal fade" id="renewCertificateModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form id="renewCertificateForm" enctype="multipart/form-data">
              <div class="modal-header">
                <h5 class="modal-title">Renew Certificate</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <input type="hidden" name="action" value="renew">
                <input type="hidden" name="id" id="renewCertificateId" value="0">
                <div class="mb-3">
                  <label class="form-label" for="renewCertificateName">Certificate Name <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="name" id="renewCertificateName" maxlength="150" required>
                </div>
                <div class="mb-3">
                  <label class="form-label" for="renewExpiryDate">Expiry Date <span class="text-danger">*</span></label>
                  <input type="date" class="form-control" name="expiry_date" id="renewExpiryDate" required>
                </div>
                <div class="mb-3">
                  <label class="form-label" for="renewEmployees">Number of Employees <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" name="number_of_employees" id="renewEmployees" inputmode="numeric" pattern="[0-9]*" maxlength="9" placeholder="Enter number of employees" autocomplete="off" required>
                </div>
                <div class="mb-0">
                  <label class="form-label" for="renewDocument">Upload Document (PDF or Image) <span class="text-danger">*</span></label>
                  <input type="file" class="form-control" name="document" id="renewDocument" accept=".pdf,image/*" required>
                  <div class="form-text">PDF or image. Maximum 5 MB.</div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="submitRenewCertificate">Renew &amp; Activate</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="modal fade" id="certificateHistoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Renew History - <span id="historyCertificateTitle"></span></h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Name</th>
                      <th class="text-nowrap">Expiry Date</th>
                      <th>No. of Employees</th>
                      <th>Document</th>
                      <th class="text-nowrap">Renewed On</th>
                    </tr>
                  </thead>
                  <tbody id="certificateHistoryBody"></tbody>
                </table>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
          </div>
        </div>
      </div>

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
    const maxFileSize = 5 * 1024 * 1024;
    const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    const allowedExt = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    const applyingStatus = <?php echo (int) certificate_status_applying(); ?>;
    const modalEl = document.getElementById('certificateModal');
    const deleteModalEl = document.getElementById('certificateDeleteModal');
    const approveModalEl = document.getElementById('certificateApproveModal');
    const certificateModal = new bootstrap.Modal(modalEl);
    const deleteModal = new bootstrap.Modal(deleteModalEl);
    const approveModal = new bootstrap.Modal(approveModalEl);
    const form = document.getElementById('certificateForm');
    const idInput = document.getElementById('certificateId');
    const departmentInput = document.getElementById('certificateDepartment');
    const nameInput = document.getElementById('certificateName');
    const dateInput = document.getElementById('certificateDate');
    const expiryInput = document.getElementById('certificateExpiryDate');
    const employeesInput = document.getElementById('certificateEmployees');
    const documentInput = document.getElementById('certificateDocument');
    const documentRequired = document.getElementById('certificateDocumentRequired');
    const documentHint = document.getElementById('certificateDocumentHint');
    const docPreview = document.getElementById('certificateDocPreview');
    const docLink = document.getElementById('certificateDocLink');
    const docName = document.getElementById('certificateDocName');
    const saveBtn = document.getElementById('certificateSaveBtn');
    const saveText = document.getElementById('certificateSaveText');
    const saveLoader = document.getElementById('certificateSaveLoader');
    const modalTitle = document.getElementById('certificateModalLabel');
    const deleteName = document.getElementById('deleteCertificateName');
    const confirmDeleteBtn = document.getElementById('confirmDeleteCertificate');
    const approveName = document.getElementById('approveCertificateName');
    const confirmApproveBtn = document.getElementById('confirmApproveCertificate');
    let deleteId = 0;
    let approveId = 0;
    let openDepartmentOnShow = false;
    let hasExistingDocument = false;
    let requireNewDocument = false;
    const hasDepartmentSelect = departmentInput.tagName === 'SELECT';

    function initDepartmentSelect() {
      if (!hasDepartmentSelect) {
        return;
      }
      const $department = $('#certificateDepartment');
      if ($department.hasClass('select2-hidden-accessible')) {
        $department.select2('destroy');
      }
      $department.select2({
        width: '100%',
        placeholder: 'Select department',
        allowClear: false,
        dropdownParent: $('#certificateModal'),
        minimumResultsForSearch: 0
      });
    }

    function setDepartmentValue(value) {
      if (!hasDepartmentSelect) {
        return;
      }
      $('#certificateDepartment').val(value ? String(value) : '').trigger('change');
    }

    function focusDepartmentSelect() {
      if (!hasDepartmentSelect) {
        return;
      }
      $('#certificateDepartment').select2('open');
    }

    initDepartmentSelect();

    modalEl.addEventListener('shown.bs.modal', function () {
      if (!openDepartmentOnShow) {
        return;
      }
      openDepartmentOnShow = false;
      focusDepartmentSelect();
    });

    const certificateTable = $('#certificateTable').DataTable({
      ajax: {
        url: ajaxUrl,
        data: function (d) {
          d.status = $('#statusFilter').val();
        },
        dataSrc: 'data'
      },
      columns: [
        { data: null, defaultContent: '', orderable: false, searchable: false },
        { data: 'name' },
        { data: 'department' },
        { data: 'certificate_date' },
        { data: 'expiry_date' },
        { data: 'number_of_employees' },
        { data: 'document', orderable: false, searchable: false },
        { data: 'created_by', visible: <?php echo $ownDataOnly ? 'false' : 'true'; ?> },
        { data: 'status', orderable: false, searchable: false },
        { data: 'action', orderable: false, searchable: false, className: 'text-end' },
        { data: 'id', visible: false, searchable: false }
      ],
      order: [[10, 'desc']],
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
        searchPlaceholder: 'Search certificate',
        emptyTable: 'No certificates found. Click Add Certificate to create one.',
        zeroRecords: 'No matching certificates found.'
      }
    });

    certificateTable.on('draw', function () {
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
      certificateTable.ajax.reload(null, false);
    }

    function fileExtension(name) {
      const parts = String(name || '').toLowerCase().split('.');
      return parts.length > 1 ? parts.pop() : '';
    }

    function isAllowedDocument(file) {
      if (!file) {
        return false;
      }
      const ext = fileExtension(file.name);
      return allowedExt.indexOf(ext) !== -1 && (file.type === '' || allowedTypes.indexOf(file.type) !== -1 || file.type === 'application/octet-stream');
    }

    function setDocumentMode(isEdit) {
      documentRequired.classList.toggle('d-none', isEdit);
      documentHint.classList.toggle('d-none', !isEdit);
    }

    function hideDocumentPreview() {
      docPreview.classList.add('d-none');
      docLink.setAttribute('href', '#');
      docName.textContent = '';
    }

    function showDocumentPreview(url, label, type) {
      if (!url && !label) {
        hideDocumentPreview();
        return;
      }
      docLink.setAttribute('href', url || '#');
      docName.textContent = label || (type === 'pdf' ? 'PDF document' : 'Image document');
      docPreview.classList.remove('d-none');
      const icon = docLink.querySelector('i');
      if (icon) {
        icon.setAttribute('data-lucide', type === 'pdf' ? 'file-text' : 'image');
      }
      if (window.lucide) {
        lucide.createIcons();
      }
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

    function resetForm() {
      form.reset();
      idInput.value = '0';
      setDepartmentValue('');
      hasExistingDocument = false;
      requireNewDocument = false;
      hideDocumentPreview();
      setDocumentMode(false);
    }

    $('#btnAddCertificate').on('click', function () {
      resetForm();
      modalTitle.textContent = 'Add Certificate';
      loadDepartments(0).always(function () {
        openDepartmentOnShow = true;
        certificateModal.show();
      });
    });

    $('#certificateTable').on('click', '.btn-edit-certificate', function () {
      const id = $(this).data('id');
      resetForm();
      modalTitle.textContent = 'Edit Certificate';
      setDocumentMode(true);

      $.ajax({
        url: ajaxUrl,
        method: 'GET',
        data: { action: 'get', id: id },
        dataType: 'json'
      })
        .done(function (data) {
          if (!data.status || !data.data) {
            showToast(data.message || 'Unable to load certificate.', 'error');
            return;
          }

          const certificate = data.data;
          idInput.value = certificate.id;
          nameInput.value = certificate.name || '';
          dateInput.value = certificate.certificate_date || '';
          expiryInput.value = certificate.expiry_date || '';
          requireNewDocument = Number(certificate.status) === applyingStatus;
          employeesInput.value = !requireNewDocument && certificate.number_of_employees != null ? String(certificate.number_of_employees) : '';
          hasExistingDocument = !!certificate.document_url;
          showDocumentPreview(certificate.document_url || '', certificate.document_name || '', certificate.document_type || '');
          setDocumentMode(!requireNewDocument);

          loadDepartments(certificate.department_id).always(function () {
            certificateModal.show();
            setTimeout(function () { nameInput.focus(); }, 200);
          });
        })
        .fail(function () {
          showToast('Unable to load certificate right now.', 'error');
        });
    });

    employeesInput.addEventListener('input', function () {
      const digits = employeesInput.value.replace(/\D/g, '');
      if (digits !== employeesInput.value) {
        employeesInput.value = digits;
      }
    });

    documentInput.addEventListener('change', function () {
      const file = documentInput.files && documentInput.files[0];
      if (!file) {
        return;
      }
      if (file.size > maxFileSize) {
        showToast('Document must be 5 MB or smaller.', 'error');
        documentInput.value = '';
        return;
      }
      if (!isAllowedDocument(file)) {
        showToast('Please upload a PDF, JPG, PNG, GIF, or WEBP file.', 'error');
        documentInput.value = '';
        return;
      }
      showDocumentPreview('', file.name, fileExtension(file.name) === 'pdf' ? 'pdf' : 'image');
      if (!hasExistingDocument) {
        docLink.setAttribute('href', '#');
      }
    });

    $('#certificateForm').on('submit', function (e) {
      e.preventDefault();

      const isEdit = parseInt(idInput.value, 10) > 0;
      const departmentId = departmentInput.value;
      const name = nameInput.value.trim();
      const certificateDate = dateInput.value;
      const expiryDate = expiryInput.value;
      const employees = employeesInput.value.trim();
      const file = documentInput.files && documentInput.files[0];

      if (!departmentId || departmentId === '0') {
        showToast(hasDepartmentSelect ? 'Please select department.' : 'Your account is not assigned to a department.', 'error');
        focusDepartmentSelect();
        return;
      }
      if (!name) {
        showToast('Please enter certificate name.', 'error');
        nameInput.focus();
        return;
      }
      if (!certificateDate) {
        showToast('Please select date.', 'error');
        dateInput.focus();
        return;
      }
      if (!expiryDate) {
        showToast('Please select expiry date.', 'error');
        expiryInput.focus();
        return;
      }
      if (expiryDate < certificateDate) {
        showToast('Expiry date cannot be earlier than date.', 'error');
        expiryInput.focus();
        return;
      }
      if (!/^\d+$/.test(employees)) {
        showToast('Please enter number of employees (numbers only).', 'error');
        employeesInput.focus();
        return;
      }
      if (!isEdit && !file) {
        showToast('Please upload a document.', 'error');
        documentInput.focus();
        return;
      }
      if (isEdit && !file && (requireNewDocument || !hasExistingDocument)) {
        showToast('Please upload a document.', 'error');
        documentInput.focus();
        return;
      }
      if (file && file.size > maxFileSize) {
        showToast('Document must be 5 MB or smaller.', 'error');
        documentInput.focus();
        return;
      }
      if (file && !isAllowedDocument(file)) {
        showToast('Please upload a PDF, JPG, PNG, GIF, or WEBP file.', 'error');
        documentInput.focus();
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
            certificateModal.hide();
            reloadTable();
            showToast(data.message || 'Certificate saved successfully.', 'success');
            return;
          }
          showToast(data.message || 'Unable to save certificate.', 'error');
        })
        .fail(function () {
          showToast('Unable to save certificate right now.', 'error');
        })
        .always(function () {
          setSaving(false);
        });
    });

    $('#statusFilter').on('change', function () {
      certificateTable.ajax.reload();
    });

    const renewModalEl = document.getElementById('renewCertificateModal');
    const renewModal = renewModalEl ? new bootstrap.Modal(renewModalEl) : null;
    const renewForm = document.getElementById('renewCertificateForm');
    const renewIdInput = document.getElementById('renewCertificateId');
    const renewNameInput = document.getElementById('renewCertificateName');
    const renewExpiryInput = document.getElementById('renewExpiryDate');
    const renewEmployeesInput = document.getElementById('renewEmployees');
    const renewDocInput = document.getElementById('renewDocument');
    const renewSubmitBtn = document.getElementById('submitRenewCertificate');

    $('#certificateTable').on('click', '.btn-renew-certificate', function () {
      if (!renewModal) {
        return;
      }
      renewIdInput.value = $(this).data('id') || 0;
      renewNameInput.value = $(this).data('name') || '';
      renewExpiryInput.value = '';
      const currentEmployees = $(this).attr('data-employees');
      renewEmployeesInput.value = currentEmployees !== undefined ? currentEmployees : '';
      renewDocInput.value = '';
      renewModal.show();
    });

    renewEmployeesInput.addEventListener('input', function () {
      const digits = renewEmployeesInput.value.replace(/\D/g, '');
      if (digits !== renewEmployeesInput.value) {
        renewEmployeesInput.value = digits;
      }
    });

    const historyModalEl = document.getElementById('certificateHistoryModal');
    const historyModal = historyModalEl ? new bootstrap.Modal(historyModalEl) : null;
    const historyTitleEl = document.getElementById('historyCertificateTitle');
    const historyBodyEl = document.getElementById('certificateHistoryBody');

    $('#certificateTable').on('click', '.btn-history-certificate', function () {
      if (!historyModal) {
        return;
      }
      var id = $(this).data('id');
      var name = $(this).data('name') || '';
      historyTitleEl.textContent = name;
      historyBodyEl.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Loading...</td></tr>';
      historyModal.show();

      $.getJSON(ajaxUrl, { action: 'history', id: id })
        .done(function (res) {
          if (!res || !res.status || !res.data || !res.data.length) {
            historyBodyEl.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">No renew history found.</td></tr>';
            return;
          }
          var html = '';
          res.data.forEach(function (item) {
            var docHtml = item.document_url
              ? '<a href="' + item.document_url + '" target="_blank" rel="noopener">' + (item.document_name || 'View Document') + '</a>'
              : '-';
            html += '<tr>'
              + '<td>' + item.sr + '</td>'
              + '<td>' + $('<div>').text(item.name).html() + '</td>'
              + '<td class="text-nowrap">' + $('<div>').text(item.expiry_date).html() + '</td>'
              + '<td>' + $('<div>').text(item.number_of_employees).html() + '</td>'
              + '<td class="text-break">' + docHtml + '</td>'
              + '<td class="text-nowrap">' + $('<div>').text(item.renewed_on).html() + '</td>'
              + '</tr>';
          });
          historyBodyEl.innerHTML = html;
        })
        .fail(function () {
          historyBodyEl.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-3">Failed to load renew history.</td></tr>';
        });
    });

    if (renewForm) {
      renewForm.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!/^\d+$/.test(renewEmployeesInput.value.trim())) {
          alert('Please enter number of employees (numbers only).');
          renewEmployeesInput.focus();
          return;
        }
        const renewFile = renewDocInput.files && renewDocInput.files[0];
        if (!renewFile) {
          alert('Please upload a document.');
          renewDocInput.focus();
          return;
        }
        if (renewFile.size > maxFileSize) {
          alert('Document must be 5 MB or smaller.');
          renewDocInput.focus();
          return;
        }
        if (!isAllowedDocument(renewFile)) {
          alert('Please upload a PDF, JPG, PNG, GIF, or WEBP file.');
          renewDocInput.focus();
          return;
        }
        renewSubmitBtn.disabled = true;

        $.ajax({
          url: storeUrl,
          method: 'POST',
          data: new FormData(renewForm),
          processData: false,
          contentType: false,
          dataType: 'json'
        }).done(function (res) {
          renewSubmitBtn.disabled = false;
          if (res && res.status) {
            renewModal.hide();
            certificateTable.ajax.reload(null, false);
            if (typeof showAppToast === 'function') {
              showAppToast(res.message || 'Certificate renewed successfully.', 'success');
            }
          } else {
            alert((res && res.message) ? res.message : 'Unable to renew certificate.');
          }
        }).fail(function () {
          renewSubmitBtn.disabled = false;
          alert('Something went wrong while renewing the certificate.');
        });
      });
    }

    $('#certificateTable').on('click', '.btn-approve-certificate', function () {
      approveId = $(this).data('id');
      approveName.textContent = $(this).data('name');
      approveModal.show();
    });

    $('#confirmApproveCertificate').on('click', function () {
      confirmApproveBtn.disabled = true;
      $.ajax({
        url: storeUrl,
        method: 'POST',
        data: {
          action: 'approve',
          id: approveId
        },
        dataType: 'json'
      })
        .done(function (data) {
          approveModal.hide();
          if (data.status) {
            reloadTable();
            showToast(data.message || 'Certificate approved successfully.', 'success');
            return;
          }
          showToast(data.message || 'Unable to approve certificate.', 'error');
        })
        .fail(function () {
          approveModal.hide();
          showToast('Unable to approve certificate right now.', 'error');
        })
        .always(function () {
          confirmApproveBtn.disabled = false;
        });
    });

    $('#certificateTable').on('click', '.btn-delete-certificate', function () {
      deleteId = $(this).data('id');
      deleteName.textContent = $(this).data('name');
      deleteModal.show();
    });

    $('#confirmDeleteCertificate').on('click', function () {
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
            showToast(data.message || 'Certificate deleted successfully.', 'success');
            return;
          }
          showToast(data.message || 'Unable to delete certificate.', 'error');
        })
        .fail(function () {
          deleteModal.hide();
          showToast('Unable to delete certificate right now.', 'error');
        })
        .always(function () {
          confirmDeleteBtn.disabled = false;
        });
    });
  });
</script>
</body>
</html>
