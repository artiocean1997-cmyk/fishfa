<?php
if (!isset($base_url) || $base_url === '') {
  require_once dirname(__DIR__) . '/config/config.php';
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light" data-sidebar-size="expanded" dir="ltr">
<meta http-equiv="content-type" content="text/html;charset=UTF-8" />
<meta charset="UTF-8" />
<meta name="hosting-provider" content="Netlify">
<meta name="netlify-deploy" content="https://netlify.new/?utm_campaign=ai-legible&amp;utm_source=meta&amp;utm_medium=referral&amp;utm_id=4be51903-81f3-4958-9ebf-ad2cac13c711">
<?php
require_once __DIR__ . '/company_setting.php';
$activeLogoUrl = company_setting_active_logo_url();
?>
<link rel="icon" type="image/png" href="<?php echo htmlspecialchars($activeLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
<title><?php echo htmlspecialchars($page_title ?? APP_NAME); ?></title>
<meta name="description" content="<?php echo htmlspecialchars(company_setting_active_project_name(), ENT_QUOTES, 'UTF-8'); ?>">
<meta name="keywords" content="fishpa, certificate, fezzan">
<meta name="author" content="FEZZAN">
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Lexend+Deca:wght@300;400;500;600;700&amp;display=swap"
  rel="stylesheet">
<link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/index.css">
<link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/app.css">
<link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/style.css?v=52">
<?php if (!empty($extra_css) && is_array($extra_css)): ?>
  <?php foreach ($extra_css as $cssFile): ?>
    <link rel="stylesheet" href="<?php echo $base_url . htmlspecialchars($cssFile); ?>">
  <?php endforeach; ?>
<?php endif; ?>
</head>

<body<?php echo !empty($body_class) ? ' class="' . htmlspecialchars($body_class) . '"' : ''; ?>>
