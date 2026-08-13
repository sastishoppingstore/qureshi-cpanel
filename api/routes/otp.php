<?php

function generateOtp(int $length = 6): string {
    $digits = '';
    for ($i = 0; $i < $length; $i++) {
        $digits .= random_int(0, 9);
    }
    return $digits;
}

function sendOtp(string $email, string $name = '', string $purpose = 'verification'): string {
    $db = getDb();
    $otp = generateOtp();

    $expiry = date('Y-m-d H:i:s', time() + 10 * 60);
    $stmt = $db->prepare("INSERT INTO otps (email, otp, purpose, expiresAt) VALUES (?, ?, ?, ?)");
    $stmt->execute([$email, $otp, $purpose, $expiry]);

    $appName = defined('SITE_NAME') ? SITE_NAME : 'Qureshi Job Hunter';
    $subject = 'Your OTP Code - ' . $appName;

    $html = "
    <div style='font-family:Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px;border:1px solid #e5e7eb;border-radius:12px'>
        <h2 style='color:#111827;margin-bottom:16px'>Your One-Time Password</h2>
        <p style='color:#4b5563'>Hello " . htmlspecialchars($name ?: $email) . ",</p>
        <p style='color:#4b5563'>Use the OTP below to complete your action. It expires in <strong>10 minutes</strong>.</p>
        <div style='background:#fef3c7;border-radius:8px;padding:16px;text-align:center;font-size:28px;font-weight:bold;letter-spacing:8px;color:#92400e'>" . $otp . "</div>
        <p style='color:#9ca3af;font-size:12px;margin-top:16px'>If you did not request this code, you can safely ignore this email.</p>
    </div>";

    require_once __DIR__ . '/../Mailer.php';
    $mailer = new Mailer();
    $mailer->send($email, $subject, $html);

    return $otp;
}

function verifyOtp(string $email, string $otp, string $purpose = 'verification'): bool {
    $db = getDb();
    $stmt = $db->prepare("SELECT id FROM otps WHERE email = ? AND otp = ? AND purpose = ? AND expiresAt > NOW() ORDER BY id DESC LIMIT 1");
    $stmt->execute([$email, $otp, $purpose]);
    $row = $stmt->fetch();

    if (!$row) {
        return false;
    }

    $del = $db->prepare("DELETE FROM otps WHERE id = ?");
    $del->execute([$row['id']]);

    return true;
}
