<?php
if (!isset($base_url) || $base_url === '') {
    require_once dirname(__DIR__) . '/config/config.php';
}
?>
 <!-- Core Libraries -->
 <script src="<?php echo $base_url; ?>assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="<?php echo $base_url; ?>assets/libs/lucide/umd/lucide.min.js"></script>
  
  <!-- Core Managers -->
  <script src="<?php echo $base_url; ?>assets/js/core/ThemeManager.js"></script>
  <script src="<?php echo $base_url; ?>assets/js/core/LayoutManager.js"></script>
  <script src="<?php echo $base_url; ?>assets/js/core/DirectionManager.js"></script>
  <script src="<?php echo $base_url; ?>assets/js/core/i18n.js"></script>
  
  <!-- Components -->
<?php if (empty($minimal_assets)): ?>
  <script src="<?php echo $base_url; ?>assets/js/components/world-clock.js"></script>  <script src="<?php echo $base_url; ?>assets/libs/apexcharts/apexcharts.min.js"></script>
  <script src="<?php echo $base_url; ?>assets/libs/swiper/swiper-bundle.min.js"></script>
  <script src="<?php echo $base_url; ?>assets/js/components/swiper.js"></script>
  <script src="<?php echo $base_url; ?>assets/js/pages/dashboard-job.js"></script>
<?php endif; ?>
  <script src="<?php echo $base_url; ?>assets/js/main.js"></script>
  <script src="<?php echo $base_url; ?>assets/js/app-toast.js?v=3"></script>
<?php if (empty($keep_open)): ?>
</body>
</html>
<?php endif; ?>
