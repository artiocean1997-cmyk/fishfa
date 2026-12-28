(function () {
  function getContainer() {
    let container = document.getElementById('appToastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'appToastContainer';
      container.className = 'toast-container position-fixed top-0 end-0 p-3';
      document.body.appendChild(container);
    }
    return container;
  }

  function escapeHtml(value) {
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  window.showAppToast = function (message, type) {
    const toastType = type === 'success' ? 'success' : 'danger';
    const toastId = 'appToast' + Date.now() + Math.floor(Math.random() * 1000);
    const container = getContainer();
    const closeClass = 'btn-close btn-close-white';

    container.insertAdjacentHTML(
      'beforeend',
      '<div id="' + toastId + '" class="toast app-toast app-toast-' + toastType + '" role="alert" aria-live="assertive" aria-atomic="true">' +
        '<div class="d-flex align-items-center">' +
          '<div class="toast-body">' + escapeHtml(message || '') + '</div>' +
          '<button type="button" class="' + closeClass + ' me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
        '</div>' +
      '</div>'
    );

    const toastEl = document.getElementById(toastId);
    const toast = bootstrap.Toast.getOrCreateInstance(toastEl, {
      delay: 3200,
      autohide: true
    });

    toastEl.addEventListener('hidden.bs.toast', function () {
      toastEl.remove();
    });

    toast.show();
  };
})();
