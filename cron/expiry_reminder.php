<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/dbqry.php';
require_once dirname(__DIR__) . '/include/company_setting.php';
require_once dirname(__DIR__) . '/include/certificate.php';

header('Content-Type: application/json');

certificate_ensure_schema();
$setting = company_setting_get();

db_query(
    "CREATE TABLE IF NOT EXISTS expiry_reminder_logs (
        id INT(11) NOT NULL AUTO_INCREMENT,
        certificate_id INT(11) NOT NULL DEFAULT 0,
        certificate_name VARCHAR(150) DEFAULT '',
        recipient_emails TEXT,
        subject VARCHAR(255) DEFAULT '',
        status TINYINT(4) NOT NULL DEFAULT 0,
        error_message TEXT,
        sent_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY certificate_id (certificate_id),
        KEY sent_at (sent_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
);

$reminderDays = (int) ($setting['expire_reminder_days'] ?? 0);
$todayDate = date('Y-m-d');
$reminderEndDate = date('Y-m-d', strtotime("+$reminderDays days"));

$applyingStatus = certificate_status_applying();
$expiringCertificates = db_rows(
    "SELECT c.id, c.name, c.certificate_date, c.expiry_date, c.status, c.create_by,
            d.name AS department_name,
            cu.email AS creator_email, cu.name AS creator_name
     FROM certificates c
     LEFT JOIN departments d ON d.id = c.department_id
     LEFT JOIN users cu ON cu.id = c.create_by
     WHERE c.expiry_date IS NOT NULL
       AND c.expiry_date != '0000-00-00'
       AND c.expiry_date >= '$todayDate'
       AND c.expiry_date <= '$reminderEndDate'
       AND c.status != $applyingStatus
       AND c.applied_at IS NULL
     ORDER BY c.expiry_date ASC, c.id DESC"
);

if (empty($expiringCertificates)) {
    echo json_encode([
        'status' => true,
        'reminder_days' => $reminderDays,
        'expiring_count' => 0,
        'sent' => false,
        'message' => "No certificates expiring within $reminderDays days.",
    ]);
    exit;
}

$adminRows = db_rows(
    "SELECT u.email, u.name
     FROM users u
     INNER JOIN roles r ON r.id = u.role_id
     WHERE u.status = 1 AND r.is_super = 1 AND u.email IS NOT NULL AND u.email != ''"
);

// Temporary fixed recipient list
$recipients = [
    'arti.ocean1997@gmail.com',
    'artiolakiya007@gmail.com',
];

$fromAddress = trim((string) ($setting['mail_from_address'] ?? ''));
$fromName = trim((string) ($setting['mail_from_name'] ?? ''));
$projectName = trim((string) ($setting['project_name'] ?? 'Fishfa Certificate'));
if ($fromName === '') {
    $fromName = $projectName !== '' ? $projectName : 'Fishfa Certificate';
}
if ($fromAddress === '' && !empty($setting['smtp_username'])) {
    $fromAddress = trim((string) $setting['smtp_username']);
}
if (empty($recipients) && $fromAddress !== '' && filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
    $recipients[] = $fromAddress;
}

if (empty($recipients)) {
    echo json_encode([
        'status' => false,
        'reminder_days' => $reminderDays,
        'expiring_count' => count($expiringCertificates),
        'sent' => false,
        'message' => 'No valid recipient email found.',
    ]);
    exit;
}

$todayTs = strtotime($todayDate);

function cron_send_smtp_mail($host, $port, $encryption, $username, $password, $fromEmail, $fromName, array $toList, $subject, $htmlBody, &$errorOut)
{
    $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . (int) $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15);
    if (!$fp) {
        $errorOut = "SMTP connect failed: $errstr ($errno)";
        return false;
    }

    $read = function () use ($fp) {
        $data = '';
        while ($line = fgets($fp, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $cmd = function ($command) use ($fp, $read) {
        fwrite($fp, $command . "\r\n");
        return $read();
    };

    $read();
    $cmd('EHLO localhost');
    if ($encryption === 'tls') {
        $cmd('STARTTLS');
        @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $cmd('EHLO localhost');
    }

    if ($username !== '' && $password !== '') {
        $cmd('AUTH LOGIN');
        $cmd(base64_encode($username));
        $authResp = $cmd(base64_encode($password));
        if (strpos($authResp, '235') !== 0) {
            $errorOut = 'SMTP authentication failed: ' . trim($authResp);
            fclose($fp);
            return false;
        }
    }

    $cmd('MAIL FROM:<' . $fromEmail . '>');
    foreach ($toList as $to) {
        $cmd('RCPT TO:<' . $to . '>');
    }
    $cmd('DATA');

    $headers = "MIME-Version: 1.0\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "From: " . $fromName . " <" . $fromEmail . ">\r\n"
        . "To: " . implode(', ', $toList) . "\r\n"
        . "Subject: " . $subject . "\r\n\r\n";

    fwrite($fp, $headers . $htmlBody . "\r\n.\r\n");
    $dataResp = $read();
    $cmd('QUIT');
    fclose($fp);

    if (strpos($dataResp, '250') !== 0) {
        $errorOut = 'SMTP send failed: ' . trim($dataResp);
        return false;
    }

    return true;
}

$smtpHost = trim((string) ($setting['smtp_host'] ?? ''));
$smtpPort = (int) ($setting['smtp_port'] ?? 587);
$smtpEncryption = trim((string) ($setting['smtp_encryption'] ?? 'tls'));
$smtpUsername = trim((string) ($setting['smtp_username'] ?? ''));
$smtpPassword = (string) ($setting['smtp_password'] ?? '');

$sentCount = 0;
$errorMsg = '';
$applyUrl = $base_url . 'certificate/index.php';
$brandTitle = htmlspecialchars($projectName !== '' ? $projectName : 'Fishfa Certificate', ENT_QUOTES, 'UTF-8');

foreach ($expiringCertificates as $cert) {
    $certId = (int) ($cert['id'] ?? 0);
    $applyToken = bin2hex(random_bytes(32));
    db_query("UPDATE certificates SET apply_token = '$applyToken' WHERE id = $certId");
    $applyUrl = $base_url . 'certificate/apply.php?id=' . $certId . '&token=' . $applyToken;
    $cName = (string) ($cert['name'] ?? '-');
    $dName = (string) ($cert['department_name'] ?? '-');
    $cDate = certificate_format_date((string) ($cert['certificate_date'] ?? ''));
    $eDate = (string) ($cert['expiry_date'] ?? '');
    $eDateFormatted = certificate_format_date($eDate);
    $dLeft = (int) round((strtotime($eDate) - $todayTs) / 86400);
    $daysText = $dLeft === 0 ? 'Today' : ($dLeft . ' days left');
    $cStatus = certificate_normalize_status($cert['status'] ?? 0);
    $statusLabel = $cStatus === certificate_status_active() ? 'Approved' : ($cStatus === certificate_status_inactive() ? 'Inactive' : 'Pending');

    $subject = ($projectName !== '' ? $projectName : 'Certificate') . ' - Expiry Reminder | ' . $cName;

    $htmlBody = '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#f4f6f9;font-family:Arial,sans-serif;color:#212529;">'
        . '<div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:28px;">'
        . '<div style="text-align:center;border-bottom:2px solid #0d6efd;padding-bottom:14px;margin-bottom:20px;">'
        . '<h2 style="margin:0;color:#0d6efd;font-size:20px;letter-spacing:0.5px;">' . $brandTitle . '</h2>'
        . '</div>'
        . '<p style="margin:0 0 8px;font-size:15px;font-weight:bold;">Hello,</p>'
        . '<p style="margin:0 0 20px;font-size:13px;color:#4b5563;line-height:1.5;">This is an expiry reminder for the certificate below. Please review and take action before it expires.</p>'
        . '<table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:20px;">'
        . '<tr><td style="padding:10px 8px;border-bottom:1px solid #f1f5f9;color:#6b7280;">Certificate Name</td><td style="padding:10px 8px;border-bottom:1px solid #f1f5f9;text-align:right;font-weight:bold;">' . htmlspecialchars($cName, ENT_QUOTES, 'UTF-8') . '</td></tr>'
        . '<tr><td style="padding:10px 8px;border-bottom:1px solid #f1f5f9;color:#6b7280;">Department</td><td style="padding:10px 8px;border-bottom:1px solid #f1f5f9;text-align:right;font-weight:bold;">' . htmlspecialchars($dName, ENT_QUOTES, 'UTF-8') . '</td></tr>'
        . '<tr><td style="padding:10px 8px;border-bottom:1px solid #f1f5f9;color:#6b7280;">Certificate Date</td><td style="padding:10px 8px;border-bottom:1px solid #f1f5f9;text-align:right;font-weight:bold;">' . htmlspecialchars($cDate, ENT_QUOTES, 'UTF-8') . '</td></tr>'
        . '<tr style="background:#f8fafc;"><td style="padding:12px 8px;color:#0d6efd;font-weight:bold;">Expiry Date</td><td style="padding:12px 8px;text-align:right;color:#0d6efd;font-weight:bold;">' . htmlspecialchars($eDateFormatted, ENT_QUOTES, 'UTF-8') . ' (' . $daysText . ')</td></tr>'
        . '</table>'
        . '<div style="text-align:center;margin:24px 0;">'
        . '<a href="' . htmlspecialchars($applyUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#0d6efd;color:#ffffff;text-decoration:none;padding:10px 24px;border-radius:6px;font-size:13px;font-weight:bold;">Applying</a>'
        . '</div>'
        . '<div style="text-align:center;border-top:1px solid #e5e7eb;padding-top:14px;font-size:11px;color:#9ca3af;">'
        . $brandTitle . ' &bull; Automated Expiry Reminder'
        . '</div>'
        . '</div>'
        . '</body></html>';

    $sent = false;
    if ($smtpHost !== '') {
        $sent = cron_send_smtp_mail(
            $smtpHost,
            $smtpPort,
            $smtpEncryption,
            $smtpUsername,
            $smtpPassword,
            $fromAddress !== '' ? $fromAddress : $smtpUsername,
            $fromName,
            $recipients,
            $subject,
            $htmlBody,
            $errorMsg
        );
    } else {
        $headers = "MIME-Version: 1.0\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "From: " . $fromName . " <" . ($fromAddress !== '' ? $fromAddress : 'noreply@localhost') . ">\r\n";
        $sent = @mail(implode(', ', $recipients), $subject, $htmlBody, $headers);
        if (!$sent) {
            $errorMsg = 'PHP mail() failed to send.';
        }
    }

    if ($sent) {
        $sentCount++;
    }

    $logCertNameEsc = db_escape($cName);
    $logRecipientsEsc = db_escape(implode(', ', $recipients));
    $logSubjectEsc = db_escape($subject);
    $logStatus = $sent ? 1 : 0;
    $logErrorEsc = db_escape($sent ? '' : $errorMsg);

    db_query(
        "INSERT INTO expiry_reminder_logs (certificate_id, certificate_name, recipient_emails, subject, status, error_message)
         VALUES ($certId, '$logCertNameEsc', '$logRecipientsEsc', '$logSubjectEsc', $logStatus, '$logErrorEsc')"
    );
}

echo json_encode([
    'status' => $sentCount > 0,
    'reminder_days' => $reminderDays,
    'expiring_count' => count($expiringCertificates),
    'emails_sent' => $sentCount,
    'recipients' => $recipients,
    'message' => $sentCount > 0 ? "$sentCount expiry reminder email(s) sent successfully." : $errorMsg,
]);
