<?php
require_once dirname(__DIR__) . '/config/dbqry.php';
require_once dirname(__DIR__) . '/include/certificate.php';

certificate_ensure_schema();

$id = (int) ($_GET['id'] ?? 0);
$token = strtolower(trim((string) ($_GET['token'] ?? '')));
$tokenFormatOk = (bool) preg_match('/^[a-f0-9]{64}$/', $token);

$cert = $id > 0 ? db_row("SELECT id, name, status, applied_at, apply_token FROM certificates WHERE id = $id LIMIT 1") : null;
$isValid = false;
$tokenExpired = false;
$appliedAtText = '';

if ($cert) {
    $storedToken = (string) ($cert['apply_token'] ?? '');

    if ($tokenFormatOk && $storedToken !== '' && hash_equals($storedToken, $token)) {
        $applyingStatus = certificate_status_applying();
        db_query(
            "UPDATE certificates
             SET status = $applyingStatus, applied_at = NOW(), apply_token = NULL
             WHERE id = $id AND apply_token = '$token'"
        );
        $isValid = mysqli_affected_rows($conn) > 0;
    }

    if (!$isValid) {
        $tokenExpired = true;
        $appliedAt = (string) (db_row("SELECT applied_at FROM certificates WHERE id = $id LIMIT 1")['applied_at'] ?? '');
        if ($appliedAt !== '') {
            $appliedAtText = date('d-m-Y h:i A', strtotime($appliedAt));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Certificate Applying</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #f4f6f9;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
      color: #1e293b;
      padding: 20px;
    }
    .apply-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
      max-width: 460px;
      width: 100%;
      padding: 36px 28px;
      text-align: center;
    }
    .apply-icon {
      width: 64px;
      height: 64px;
      margin: 0 auto 18px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 30px;
      font-weight: bold;
    }
    .apply-icon.success {
      background: #e0f2fe;
      color: #0284c7;
    }
    .apply-icon.warning {
      background: #fef3c7;
      color: #d97706;
    }
    .apply-icon.error {
      background: #fee2e2;
      color: #dc2626;
    }
    .apply-title {
      margin: 0 0 10px;
      font-size: 20px;
      font-weight: 700;
      color: #0f172a;
    }
    .apply-desc {
      margin: 0 0 24px;
      font-size: 14px;
      line-height: 1.6;
      color: #64748b;
    }
    .apply-btn {
      display: inline-block;
      padding: 10px 24px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      background: #0d6efd;
      color: #ffffff;
    }
    .apply-btn:hover {
      background: #0b5ed7;
    }
    .apply-btn.secondary {
      background: #64748b;
    }
    .apply-btn.secondary:hover {
      background: #475569;
    }
  </style>
</head>
<body>
  <div class="apply-card">
    <?php if ($cert && $tokenExpired): ?>
      <div class="apply-icon warning">!</div>
      <h5 class="apply-title">Link Expired</h5>
      <p class="apply-desc">
        This applying link for certificate <strong><?php echo htmlspecialchars((string) $cert['name'], ENT_QUOTES, 'UTF-8'); ?></strong> has expired or has already been used<?php if ($appliedAtText !== ''): ?>. It was applied on <strong><?php echo htmlspecialchars($appliedAtText, ENT_QUOTES, 'UTF-8'); ?></strong><?php endif; ?>. You cannot apply again from the same email.
      </p>
      <a href="<?php echo htmlspecialchars($base_url . 'certificate/index.php', ENT_QUOTES, 'UTF-8'); ?>" class="apply-btn">Go to Certificates</a>
    <?php elseif ($isValid && $cert): ?>
      <div class="apply-icon success">&#10003;</div>
      <h5 class="apply-title">Status Updated to Applying</h5>
      <p class="apply-desc">
        Certificate <strong><?php echo htmlspecialchars((string) $cert['name'], ENT_QUOTES, 'UTF-8'); ?></strong> is now marked as <strong>Applying</strong>. You will no longer receive expiry reminder emails for this certificate.
      </p>
      <a href="<?php echo htmlspecialchars($base_url . 'certificate/index.php', ENT_QUOTES, 'UTF-8'); ?>" class="apply-btn">Go to Certificates</a>
    <?php else: ?>
      <div class="apply-icon error">&#10005;</div>
      <h5 class="apply-title">Invalid or Expired Link</h5>
      <p class="apply-desc">Unable to update certificate status. Please check the link or open the dashboard.</p>
      <a href="<?php echo htmlspecialchars($base_url . 'index.php', ENT_QUOTES, 'UTF-8'); ?>" class="apply-btn secondary">Go to Dashboard</a>
    <?php endif; ?>
  </div>
</body>
</html>
