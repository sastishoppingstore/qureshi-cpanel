<?php

function handleGetProfile(): void {
    $user = requireAuth();
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user['id']]);
    $u = $stmt->fetch();
    if (!$u) {
        jsonError('User not found', 404);
    }
    unset($u['password']);
    jsonResponse($u);
}

function handleUpdateProfile(): void {
    $user = requireAuth();
    $input = getJsonInput();

    $otp = $input['otp'] ?? '';
    if (!$otp) {
        jsonError('OTP verification code is required to update profile.');
    }

    require_once __DIR__ . '/otp.php';
    if (!verifyOtp($user['email'], $otp, 'profile_edit')) {
        jsonError('Invalid or expired OTP code.');
    }

    $db = getDb();
    $fields = [];
    $params = [];

    $allowedFields = [
        'name', 'phone', 'whatsapp', 'address', 'city', 'state',
        'country', 'education', 'diploma', 'dateOfBirth', 'skills', 'bio', 'experience', 'lookingFor'
    ];

    foreach ($allowedFields as $f) {
        if (isset($input[$f])) {
            if ($f === 'skills' && is_array($input[$f])) {
                $fields[] = "`$f` = ?";
                $params[] = json_encode($input[$f]);
            } else {
                $fields[] = "`$f` = ?";
                $params[] = $input[$f];
            }
        }
    }

    if (empty($fields)) {
        jsonError('No fields to update');
    }

    $params[] = $user['id'];
    $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    jsonResponse(['message' => 'Profile updated successfully']);
}

function handleUploadAvatar(): void {
    $user = requireAuth();
    if (!isset($_FILES['avatar'])) {
        jsonError('No file uploaded');
    }
    $file = $_FILES['avatar'];
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed)) {
        jsonError('Invalid file type. Allowed: jpg, png, gif, webp');
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        jsonError('File too large. Max 2MB');
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . $user['id'] . '_' . time() . '.' . $ext;
    $uploadDir = __DIR__ . '/../../uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $dest = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        jsonError('Failed to upload file');
    }
    $url = '/uploads/avatars/' . $filename;
    $db = getDb();
    $stmt = $db->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $stmt->execute([$url, $user['id']]);
    jsonResponse(['avatar' => $url, 'message' => 'Avatar uploaded successfully']);
}

function handleUploadResume(): void {
    $user = requireAuth();
    if (!isset($_FILES['resume'])) {
        jsonError('No file uploaded');
    }
    $file = $_FILES['resume'];
    $allowed = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    if (!in_array($file['type'], $allowed)) {
        jsonError('Invalid file type. Allowed: PDF, DOC, DOCX');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        jsonError('File too large. Max 5MB');
    }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'resume_' . $user['id'] . '_' . time() . '.' . $ext;
    $uploadDir = __DIR__ . '/../../uploads/resumes/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $dest = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        jsonError('Failed to upload file');
    }
    $url = '/uploads/resumes/' . $filename;
    $db = getDb();
    $stmt = $db->prepare("UPDATE users SET resumeUrl = ? WHERE id = ?");
    $stmt->execute([$url, $user['id']]);
    jsonResponse(['resumeUrl' => $url, 'message' => 'Resume uploaded successfully']);
}

function handleListWorkers(): void {
    $db = getDb();
    $query = getQueryParams();
    $limit = min(50, max(1, (int)($query['limit'] ?? 8)));
    $offset = max(0, (int)($query['offset'] ?? 0));

    $stmt = $db->prepare("SELECT id, name, email, avatar, phone, city, country, education, diploma, experience, skills, resumeUrl, bio, lookingFor FROM users WHERE role = 'user' AND name IS NOT NULL ORDER BY updatedAt DESC LIMIT $limit OFFSET $offset");
    $stmt->execute();
    $workers = $stmt->fetchAll();

    jsonResponse(array_map(fn($w) => [
        'id' => (int)$w['id'],
        'name' => $w['name'],
        'email' => $w['email'],
        'avatar' => $w['avatar'],
        'phone' => $w['phone'],
        'city' => $w['city'],
        'country' => $w['country'],
        'education' => $w['education'],
        'diploma' => $w['diploma'],
        'experience' => $w['experience'],
        'skills' => $w['skills'] ? json_decode($w['skills'], true) : [],
        'resumeUrl' => $w['resumeUrl'],
        'bio' => $w['bio'],
        'lookingFor' => $w['lookingFor'],
    ], $workers));
}

function handleChangePassword(): void {
    $user = requireAuth();
    $input = getJsonInput();
    $currentPassword = $input['currentPassword'] ?? '';
    $newPassword = $input['newPassword'] ?? '';

    if (!$currentPassword || strlen($newPassword) < 6) {
        jsonError('Current password required and new password must be at least 6 characters');
    }

    $db = getDb();
    $stmt = $db->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user['id']]);
    $u = $stmt->fetch();

    if (!$u || $u['password'] !== hash('sha256', $currentPassword)) {
        jsonError('Current password is incorrect');
    }

    $hashed = hash('sha256', $newPassword);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hashed, $user['id']]);
    jsonResponse(['message' => 'Password changed successfully']);
}

function handleForgotPassword(): void {
    $input = getJsonInput();
    $email = $input['email'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Valid email is required');
    }

    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonError('No account found with this email');
    }

    try {
        $otp = sendOtp($email, $user['name'], 'password_reset');
        jsonResponse(['message' => 'OTP sent to your email']);
    } catch (Exception $e) {
        jsonError('Failed to send OTP: ' . $e->getMessage());
    }
}

function handleResetPassword(): void {
    $input = getJsonInput();
    $email = $input['email'] ?? '';
    $otp = $input['otp'] ?? '';
    $newPassword = $input['newPassword'] ?? '';

    if (!$email || !$otp || strlen($newPassword) < 6) {
        jsonError('Email, OTP, and new password (min 6 chars) required');
    }

    if (!verifyOtp($email, $otp, 'password_reset')) {
        jsonError('Invalid or expired OTP');
    }

    $db = getDb();
    $hashed = hash('sha256', $newPassword);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->execute([$hashed, $email]);

    jsonResponse(['message' => 'Password reset successfully']);
}

function handleNotifyAllMembers(): void {
    requireAdmin();
    $input = getJsonInput();
    $jobId = $input['jobId'] ?? 0;

    if (!$jobId) {
        jsonError('jobId is required');
    }

    $db = getDb();
    $stmt = $db->prepare("
        SELECT j.*, c.name as companyName 
        FROM jobs j 
        LEFT JOIN companies c ON j.companyId = c.id 
        WHERE j.id = ? LIMIT 1
    ");
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();

    if (!$job) {
        jsonError('Job not found');
    }

    $members = $db->query("SELECT id, name, email FROM users WHERE email IS NOT NULL")->fetchAll();

    if (empty($members)) {
        jsonError('No members found');
    }

    require_once __DIR__ . '/../Mailer.php';
    require_once __DIR__ . '/../email_templates.php';

    $html = getJobNotificationHtml($job);
    $subject = "New Job: {$job['title']} at {$job['companyName']} - Qureshi Job Hunter";
    $mailer = new Mailer();

    $success = 0;
    $failed = 0;
    foreach ($members as $member) {
        if ($mailer->send($member['email'], $subject, $html)) {
            $success++;
        } else {
            $failed++;
        }
        usleep(100000);
    }

    jsonResponse([
        'message' => "Notification sent to $success members" . ($failed ? " ($failed failed)" : ""),
        'total' => count($members),
        'success' => $success,
        'failed' => $failed,
        'jobId' => $jobId,
    ]);
}
