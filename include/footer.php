    <footer class="footer">
<?php
require_once __DIR__ . '/company_setting.php';
?>
      <p class="mb-0">&copy; <span id="year"></span> <?php echo htmlspecialchars(company_setting_active_project_name(), ENT_QUOTES, 'UTF-8'); ?>. Secure certificate portal.</p>
      <script>
        document.getElementById('year').textContent = new Date().getFullYear();
      </script>
    </footer>
  </div>
</div>
<div id="appToastContainer" class="toast-container position-fixed top-0 end-0 p-3"></div>
