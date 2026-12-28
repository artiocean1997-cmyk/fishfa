    <footer class="footer">
      <?php
      require_once __DIR__ . '/company_setting.php';
      ?>
      <p class="mb-0">&copy; <span id="year"></span> Fishfa Rubbers. All Rights Reserved. | Developed by <a href="https://www.oceaninfotech.co.in/" target="_blank">Ocean Infotech</a></p>
      <script>
        document.getElementById('year').textContent = new Date().getFullYear();
      </script>
    </footer>
    </div>
    </div>
    <div id="appToastContainer" class="toast-container position-fixed top-0 end-0 p-3"></div>