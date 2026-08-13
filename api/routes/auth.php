<?php

function handleLogin(): void {
    $input = getJsonInput();
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';

    if (!$email) {
        jsonError('Email is required', 401);
    }

    $db = getDb();

    if (!empty($password)) {
        if (strlen($password) < 6) {
            jsonError('Invalid email or password', 401);
        }
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $hashed = hash('sha256', $password);

        if (!$user || $user['password'] !== $hashed) {
            jsonError('Invalid email or password', 401);
        }
    } else {
        jsonError('Password is required', 401);
    }

    $stmt = $db->prepare("UPDATE users SET lastSignInAt = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);

    $token = signJWT([
        'unionId' => $user['unionId'],
        'clientId' => APP_ID,
    ]);

    $opts = getCookieOptions();
    $opts['expires'] = time() + SESSION_MAX_AGE;
    setcookie(SESSION_COOKIE, $token, $opts);

    unset($user['password']);
    jsonResponse($user);
}

function handleLoginWithOtp(): void {
    $input = getJsonInput();
    $email = $input['email'] ?? '';
    $otp = $input['otp'] ?? '';

    if (!$email || !$otp) {
        jsonError('Email and OTP are required');
    }

    require_once __DIR__ . '/otp.php';
    if (!verifyOtp($email, $otp, 'login')) {
        jsonError('Invalid or expired OTP');
    }

    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonError('No account found with this email');
    }

    $stmt = $db->prepare("UPDATE users SET lastSignInAt = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);

    $token = signJWT([
        'unionId' => $user['unionId'],
        'clientId' => APP_ID,
    ]);

    $opts = getCookieOptions();
    $opts['expires'] = time() + SESSION_MAX_AGE;
    setcookie(SESSION_COOKIE, $token, $opts);

    unset($user['password']);
    jsonResponse($user);
}

function handleSignup(): void {
    $input = getJsonInput();
    $name = $input['name'] ?? '';
    $email = $input['email'] ?? '';
    $phone = $input['phone'] ?? '';
    $whatsapp = $input['whatsapp'] ?? $phone;
    $password = $input['password'] ?? '';
    $role = $input['role'] ?? 'user';

    if (!$name || !$email || strlen($password) < 6) {
        jsonError('Name, email, and password (min 6 chars) required');
    }

    $allowedRoles = ['user', 'employer', 'writer'];
    if (!in_array($role, $allowedRoles)) {
        jsonError('Invalid role');
    }

    $db = getDb();
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonError('Email is already registered');
    }

    $unionId = "credentials:$email";
    $hashed = hash('sha256', $password);

    $stmt = $db->prepare("INSERT INTO users (unionId, name, email, phone, whatsapp, password, role, isVerified, lastSignInAt, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW(), NOW())");
    $stmt->execute([$unionId, $name, $email, $phone, $whatsapp, $hashed, $role]);

    $token = signJWT([
        'unionId' => $unionId,
        'clientId' => APP_ID,
    ]);

    $opts = getCookieOptions();
    $opts['expires'] = time() + SESSION_MAX_AGE;
    setcookie(SESSION_COOKIE, $token, $opts);

    $newUser = [
        'unionId' => $unionId,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'role' => $role,
        'isVerified' => true,
    ];
    jsonResponse($newUser);
}

function handleSignupExtended(): void {
    $input = getJsonInput();
    $name = $input['name'] ?? '';
    $email = $input['email'] ?? '';
    $phone = $input['phone'] ?? '';
    $whatsapp = $input['whatsapp'] ?? '';
    $password = $input['password'] ?? '';
    $role = $input['role'] ?? 'user';
    $otp = $input['otp'] ?? '';
    $city = $input['city'] ?? '';
    $state = $input['state'] ?? '';
    $country = $input['country'] ?? '';
    $address = $input['address'] ?? '';
    $education = $input['education'] ?? '';
    $diploma = $input['diploma'] ?? '';
    $dateOfBirth = $input['dateOfBirth'] ?? null;
    $experience = $input['experience'] ?? '';
    $lookingFor = $input['lookingFor'] ?? '';
    $skills = isset($input['skills']) ? json_encode($input['skills']) : '[]';

    if (!$name || !$email || strlen($password) < 6) {
        jsonError('Name, email, and password (min 6 chars) required');
    }

    $allowedRoles = ['user', 'employer', 'writer'];
    if (!in_array($role, $allowedRoles)) {
        jsonError('Invalid role');
    }

    $db = getDb();
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonError('Email is already registered');
    }

    $unionId = "credentials:$email";
    $hashed = hash('sha256', $password);

    $stmt = $db->prepare("INSERT INTO users (unionId, name, email, phone, whatsapp, password, role, city, state, country, address, education, diploma, dateOfBirth, experience, lookingFor, skills, isVerified, lastSignInAt, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW(), NOW())");
    $stmt->execute([$unionId, $name, $email, $phone, $whatsapp, $hashed, $role, $city, $state, $country, $address, $education, $diploma, $dateOfBirth, $experience, $lookingFor, $skills]);

    $token = signJWT([
        'unionId' => $unionId,
        'clientId' => APP_ID,
    ]);

    $opts = getCookieOptions();
    $opts['expires'] = time() + SESSION_MAX_AGE;
    setcookie(SESSION_COOKIE, $token, $opts);

    jsonResponse([
        'unionId' => $unionId,
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'phone' => $phone,
        'isVerified' => true,
    ]);
}

function handleLogout(): void {
    requireAuth();
    $opts = getCookieOptions();
    $opts['expires'] = 0;
    setcookie(SESSION_COOKIE, '', $opts);
    jsonResponse(['success' => true]);
}
