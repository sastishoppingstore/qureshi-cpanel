<?php

function handleSubscribe(): void {
    $input = getJsonInput();
    $email = $input['email'] ?? '';
    $name = $input['name'] ?? null;
    $preferences = isset($input['preferences']) ? json_encode($input['preferences']) : '["general"]';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Valid email is required');
    }

    $db = getDb();

    $stmt = $db->prepare("SELECT id FROM subscriptions WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $stmt = $db->prepare("UPDATE subscriptions SET isActive = 1, name = ?, preferences = ? WHERE id = ?");
        $stmt->execute([$name, $preferences, $existing['id']]);
    } else {
        $stmt = $db->prepare("INSERT INTO subscriptions (email, name, preferences, isActive, createdAt) VALUES (?, ?, ?, 1, NOW())");
        $stmt->execute([$email, $name, $preferences]);
    }

    jsonResponse(['message' => 'Subscribed successfully']);
}

function handleContactSubmit(): void {
    $input = getJsonInput();
    $name = $input['name'] ?? '';
    $email = $input['email'] ?? '';
    $subject = $input['subject'] ?? null;
    $message = $input['message'] ?? '';
    $type = $input['type'] ?? 'general';

    if (!$name || !$email || strlen($message) < 10) {
        jsonError('Name, email, and message (min 10 chars) required');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Valid email is required');
    }

    $allowedTypes = ['general', 'support', 'partnership', 'report'];
    if (!in_array($type, $allowedTypes)) {
        jsonError('Invalid type');
    }

    $db = getDb();
    $stmt = $db->prepare("INSERT INTO contactSubmissions (name, email, subject, message, type, isResolved, createdAt) VALUES (?, ?, ?, ?, ?, 0, NOW())");
    $stmt->execute([$name, $email, $subject, $message, $type]);
    $id = (int)$db->lastInsertId();

    jsonResponse(['id' => $id, 'message' => 'Message sent successfully']);
}
