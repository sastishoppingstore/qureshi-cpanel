<?php

// ─── DASHBOARD STATS ───
function handleAdminStats(): void {
    requireAdmin();
    $db = getDb();

    $counts = [];
    foreach (['users', 'companies', 'jobs', 'articles', 'applications'] as $table) {
        $stmt = $db->query("SELECT COUNT(*) as c FROM $table");
        $counts[$table] = (int)$stmt->fetch()['c'];
    }

    $stmt = $db->query("SELECT COUNT(*) as c FROM subscriptions WHERE isActive = 1");
    $counts['subscriptions'] = (int)$stmt->fetch()['c'];

    $stmt = $db->query("SELECT COUNT(*) as c FROM contactSubmissions");
    $counts['contactSubmissions'] = (int)$stmt->fetch()['c'];

    $stmt = $db->query("SELECT COUNT(*) as c FROM applications WHERE status = 'pending'");
    $counts['pendingApplications'] = (int)$stmt->fetch()['c'];

    $stmt = $db->query("SELECT COUNT(*) as c FROM users WHERE isBlocked = 1");
    $counts['blockedUsers'] = (int)$stmt->fetch()['c'];

    $recentJobs = $db->query("SELECT j.id, j.title, j.status, j.createdAt, c.name as companyName FROM jobs j LEFT JOIN companies c ON j.companyId = c.id ORDER BY j.createdAt DESC LIMIT 5")->fetchAll();
    $recentArticles = $db->query("SELECT id, title, status, views, createdAt FROM articles ORDER BY createdAt DESC LIMIT 5")->fetchAll();

    jsonResponse([
        'stats' => [
            'totalUsers' => $counts['users'],
            'totalCompanies' => $counts['companies'],
            'totalJobs' => $counts['jobs'],
            'totalArticles' => $counts['articles'],
            'totalApplications' => $counts['applications'],
            'totalSubscribers' => $counts['subscriptions'],
            'pendingApplications' => $counts['pendingApplications'],
            'contactSubmissions' => $counts['contactSubmissions'],
            'blockedUsers' => $counts['blockedUsers'],
        ],
        'recentJobs' => array_map(fn($r) => [
            'id' => (int)$r['id'],
            'title' => $r['title'],
            'status' => $r['status'],
            'createdAt' => $r['createdAt'],
            'companyName' => $r['companyName'],
        ], $recentJobs),
        'recentArticles' => array_map(fn($r) => [
            'id' => (int)$r['id'],
            'title' => $r['title'],
            'status' => $r['status'],
            'views' => (int)$r['views'],
            'createdAt' => $r['createdAt'],
        ], $recentArticles),
    ]);
}

// ─── JOBS MANAGEMENT ───
function handleAdminJobs(): void {
    requireAdmin();
    $query = getQueryParams();
    $page = max(1, (int)($query['page'] ?? 1));
    $limit = max(1, min(100, (int)($query['limit'] ?? 50)));
    $offset = ($page - 1) * $limit;

    $conditions = [];
    $params = [];
    if (!empty($query['status'])) {
        $conditions[] = "j.status = ?";
        $params[] = $query['status'];
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $db = getDb();
    $sql = "SELECT j.*, c.name as companyName
            FROM jobs j LEFT JOIN companies c ON j.companyId = c.id $where
            ORDER BY j.createdAt DESC LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'description' => $r['description'],
        'requirements' => $r['requirements'],
        'responsibilities' => $r['responsibilities'],
        'benefits' => $r['benefits'],
        'jobType' => $r['jobType'],
        'experienceLevel' => $r['experienceLevel'],
        'salaryMin' => $r['salaryMin'] ? (float)$r['salaryMin'] : null,
        'salaryMax' => $r['salaryMax'] ? (float)$r['salaryMax'] : null,
        'salaryCurrency' => $r['salaryCurrency'],
        'salaryPeriod' => $r['salaryPeriod'],
        'location' => $r['location'],
        'country' => $r['country'],
        'city' => $r['city'],
        'skillsRequired' => $r['skillsRequired'] ? json_decode($r['skillsRequired'], true) : [],
        'educationRequired' => $r['educationRequired'],
        'positions' => (int)$r['positions'],
        'status' => $r['status'],
        'isFeatured' => (bool)$r['isFeatured'],
        'isUrgent' => (bool)$r['isUrgent'],
        'image' => $r['image'] ?? '',
        'helpline' => $r['helpline'] ?? '',
        'whatsapp' => $r['whatsapp'] ?? '',
        'views' => (int)$r['views'],
        'applications' => (int)$r['applications'],
        'companyId' => (int)$r['companyId'],
        'categoryId' => $r['categoryId'] ? (int)$r['categoryId'] : null,
        'postedBy' => (int)$r['postedBy'],
        'expiresAt' => $r['expiresAt'],
        'createdAt' => $r['createdAt'],
        'companyName' => $r['companyName'],
    ], $rows));
}

function handleUpdateJobStatus(int $id): void {
    requireAdmin();
    $input = getJsonInput();
    $status = $input['status'] ?? '';

    $allowed = ['active', 'paused', 'filled', 'expired'];
    if (!in_array($status, $allowed)) {
        jsonError('Invalid status');
    }

    $db = getDb();
    $stmt = $db->prepare("UPDATE jobs SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    jsonResponse(['message' => 'Job status updated']);
}

function handleUpdateJob(int $id): void {
    requireAdmin();
    $input = getJsonInput();

    $fields = [];
    $params = [];
    $allowedFields = [
        'title', 'slug', 'description', 'requirements', 'responsibilities', 'benefits',
        'jobType', 'experienceLevel', 'salaryMin', 'salaryMax', 'salaryCurrency', 'salaryPeriod',
        'location', 'country', 'city', 'educationRequired', 'positions', 'status',
        'isFeatured', 'isUrgent', 'companyId', 'categoryId', 'expiresAt',
        'image', 'helpline', 'whatsapp'
    ];

    foreach ($allowedFields as $f) {
        if (isset($input[$f])) {
            $fields[] = "`$f` = ?";
            $params[] = $input[$f];
        }
    }

    if (empty($fields)) {
        jsonError('No fields to update');
    }

    $params[] = $id;
    $db = getDb();
    $stmt = $db->prepare("UPDATE jobs SET " . implode(', ', $fields) . " WHERE id = ?");
    $stmt->execute($params);

    jsonResponse(['message' => 'Job updated successfully']);
}

function handleDeleteJob(int $id): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM jobs WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(['message' => 'Job deleted']);
}

function handleCreateJob(): void {
    requireAdmin();
    $input = getJsonInput();

    $title = $input['title'] ?? '';
    $slug = $input['slug'] ?? '';
    $description = $input['description'] ?? '';
    $requirements = $input['requirements'] ?? '';
    $responsibilities = $input['responsibilities'] ?? '';
    $benefits = $input['benefits'] ?? '';
    $jobType = $input['jobType'] ?? 'full-time';
    $experienceLevel = $input['experienceLevel'] ?? 'entry';
    $salaryMin = $input['salaryMin'] ?? null;
    $salaryMax = $input['salaryMax'] ?? null;
    $salaryCurrency = $input['salaryCurrency'] ?? 'USD';
    $salaryPeriod = $input['salaryPeriod'] ?? 'yearly';
    $location = $input['location'] ?? '';
    $country = $input['country'] ?? '';
    $city = $input['city'] ?? '';
    $skillsRequired = isset($input['skillsRequired']) ? json_encode($input['skillsRequired']) : '[]';
    $educationRequired = $input['educationRequired'] ?? '';
    $positions = (int)($input['positions'] ?? 1);
    $isFeatured = !empty($input['isFeatured']) ? 1 : 0;
    $isUrgent = !empty($input['isUrgent']) ? 1 : 0;
    $image = $input['image'] ?? '';
    $helpline = $input['helpline'] ?? '';
    $whatsapp = $input['whatsapp'] ?? '';
    $companyId = (int)($input['companyId'] ?? 0);
    $categoryId = !empty($input['categoryId']) ? (int)$input['categoryId'] : null;
    $postedBy = (int)($input['postedBy'] ?? 0);
    $expiresAt = $input['expiresAt'] ?? null;

    if (!$title || !$slug || !$description || !$companyId) {
        jsonError('Title, slug, description, and companyId are required');
    }

    $db = getDb();
    $stmt = $db->prepare("SELECT id FROM jobs WHERE slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) {
        jsonError('A job with this slug already exists');
    }

    $stmt = $db->prepare("INSERT INTO jobs (title, slug, description, requirements, responsibilities, benefits, jobType, experienceLevel, salaryMin, salaryMax, salaryCurrency, salaryPeriod, location, country, city, skillsRequired, educationRequired, positions, isFeatured, isUrgent, image, helpline, whatsapp, companyId, categoryId, postedBy, expiresAt, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW(), NOW())");
    $stmt->execute([$title, $slug, $description, $requirements, $responsibilities, $benefits, $jobType, $experienceLevel, $salaryMin, $salaryMax, $salaryCurrency, $salaryPeriod, $location, $country, $city, $skillsRequired, $educationRequired, $positions, $isFeatured, $isUrgent, $image, $helpline, $whatsapp, $companyId, $categoryId, $postedBy, $expiresAt]);

    $jobId = (int)$db->lastInsertId();
    jsonResponse(['id' => $jobId, 'message' => 'Job created']);
}

// ─── ARTICLES MANAGEMENT ───
function handleAdminArticles(): void {
    requireAdmin();
    $query = getQueryParams();
    $page = max(1, (int)($query['page'] ?? 1));
    $limit = max(1, min(100, (int)($query['limit'] ?? 50)));
    $offset = ($page - 1) * $limit;

    $conditions = [];
    $params = [];
    if (!empty($query['status'])) {
        $conditions[] = "a.status = ?";
        $params[] = $query['status'];
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $db = getDb();
    $sql = "SELECT a.*, ac.name as categoryName FROM articles a LEFT JOIN articleCategories ac ON a.categoryId = ac.id $where ORDER BY a.createdAt DESC LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'excerpt' => $r['excerpt'],
        'content' => $r['content'],
        'featuredImage' => $r['featuredImage'],
        'categoryId' => $r['categoryId'] ? (int)$r['categoryId'] : null,
        'categoryName' => $r['categoryName'],
        'tags' => $r['tags'] ? json_decode($r['tags'], true) : [],
        'status' => $r['status'],
        'isFeatured' => (bool)$r['isFeatured'],
        'isBreaking' => (bool)$r['isBreaking'],
        'views' => (int)$r['views'],
        'authorName' => $r['authorName'],
        'authorRole' => $r['authorRole'],
        'metaTitle' => $r['metaTitle'],
        'metaDescription' => $r['metaDescription'],
        'createdAt' => $r['createdAt'],
    ], $rows));
}

function handleUpsertArticle(): void {
    requireAdmin();
    $input = getJsonInput();

    $id = $input['id'] ?? null;
    $title = $input['title'] ?? '';
    $slug = $input['slug'] ?? '';
    $excerpt = $input['excerpt'] ?? '';
    $content = $input['content'] ?? '';
    $featuredImage = $input['featuredImage'] ?? null;
    $categoryId = $input['categoryId'] ?? null;
    $tags = isset($input['tags']) ? json_encode($input['tags']) : '[]';
    $status = $input['status'] ?? 'draft';
    $isFeatured = !empty($input['isFeatured']) ? 1 : 0;
    $isBreaking = !empty($input['isBreaking']) ? 1 : 0;
    $authorName = $input['authorName'] ?? '';
    $authorRole = $input['authorRole'] ?? '';
    $metaTitle = $input['metaTitle'] ?? '';
    $metaDescription = $input['metaDescription'] ?? '';

    $allowedStatuses = ['draft', 'scheduled', 'published', 'archived'];
    if (!in_array($status, $allowedStatuses)) {
        jsonError('Invalid status');
    }

    $db = getDb();

    if ($id) {
        $stmt = $db->prepare("UPDATE articles SET title=?, slug=?, excerpt=?, content=?, featuredImage=?, categoryId=?, tags=?, status=?, isFeatured=?, isBreaking=?, authorName=?, authorRole=?, metaTitle=?, metaDescription=?, updatedAt=NOW() WHERE id=?");
        $stmt->execute([$title, $slug, $excerpt, $content, $featuredImage, $categoryId, $tags, $status, $isFeatured, $isBreaking, $authorName, $authorRole, $metaTitle, $metaDescription, $id]);
        jsonResponse(['message' => 'Article updated']);
    } else {
        $stmt = $db->prepare("INSERT INTO articles (title, slug, excerpt, content, featuredImage, categoryId, tags, status, isFeatured, isBreaking, authorName, authorRole, metaTitle, metaDescription, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$title, $slug, $excerpt, $content, $featuredImage, $categoryId, $tags, $status, $isFeatured, $isBreaking, $authorName, $authorRole, $metaTitle, $metaDescription]);
        $newId = (int)$db->lastInsertId();
        jsonResponse(['id' => $newId, 'message' => 'Article created']);
    }
}

function handleDeleteArticle(int $id): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(['message' => 'Article deleted']);
}

// ─── USERS MANAGEMENT ───
function handleAdminUsers(): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->query("SELECT id, unionId, name, email, phone, whatsapp, role, isVerified, isBlocked, avatar, city, country, createdAt, lastSignInAt FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll();
    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'unionId' => $r['unionId'],
        'name' => $r['name'],
        'email' => $r['email'],
        'phone' => $r['phone'],
        'whatsapp' => $r['whatsapp'],
        'role' => $r['role'],
        'isVerified' => (bool)$r['isVerified'],
        'isBlocked' => (bool)$r['isBlocked'],
        'avatar' => $r['avatar'],
        'city' => $r['city'],
        'country' => $r['country'],
        'createdAt' => $r['createdAt'],
        'lastSignInAt' => $r['lastSignInAt'],
    ], $users));
}

function handleAdminCreateUser(): void {
    requireAdmin();
    $input = getJsonInput();

    $name = $input['name'] ?? '';
    $email = $input['email'] ?? '';
    $password = $input['password'] ?? '';
    $role = $input['role'] ?? 'user';
    $phone = $input['phone'] ?? null;
    $whatsapp = $input['whatsapp'] ?? null;

    if (!$email || !$password) {
        jsonError('Email and password are required');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('Invalid email format');
    }

    $allowedRoles = ['user', 'employer', 'writer', 'admin'];
    if (!in_array($role, $allowedRoles)) {
        jsonError('Invalid role');
    }

    $db = getDb();
    
    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonError('Email already exists');
    }

    $unionId = 'credentials:' . $email;
    $hashedPassword = hash('sha256', $password);

    $stmt = $db->prepare("INSERT INTO users (unionId, name, email, password, role, phone, whatsapp, isVerified, createdAt, updatedAt, lastSignInAt) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW(), NOW(), NOW())");
    $stmt->execute([$unionId, $name, $email, $hashedPassword, $role, $phone, $whatsapp]);

    $userId = (int)$db->lastInsertId();
    jsonResponse(['id' => $userId, 'message' => 'User created successfully']);
}

function handleUpdateUserRole(int $id): void {
    requireAdmin();
    $input = getJsonInput();
    $role = $input['role'] ?? '';

    $allowed = ['user', 'employer', 'writer', 'admin'];
    if (!in_array($role, $allowed)) {
        jsonError('Invalid role');
    }

    $db = getDb();
    $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$role, $id]);

    jsonResponse(['message' => 'User role updated']);
}

function handleUpdateUserVerification(int $id): void {
    requireAdmin();
    $input = getJsonInput();
    $isVerified = !empty($input['isVerified']) ? 1 : 0;

    $db = getDb();
    $stmt = $db->prepare("UPDATE users SET isVerified = ? WHERE id = ?");
    $stmt->execute([$isVerified, $id]);

    jsonResponse(['message' => 'User verification status updated']);
}

function handleToggleUserBlock(int $id): void {
    requireAdmin();
    $input = getJsonInput();
    $isBlocked = !empty($input['isBlocked']) ? 1 : 0;

    $me = getAuthUser();
    if ($me && (int)$me['id'] === $id) {
        jsonError('You cannot block your own admin account');
    }

    $db = getDb();
    $stmt = $db->prepare("UPDATE users SET isBlocked = ? WHERE id = ?");
    $stmt->execute([$isBlocked, $id]);

    jsonResponse(['message' => $isBlocked ? 'User blocked' : 'User unblocked']);
}

function handleAdminChangeUserPassword(int $id): void {
    requireAdmin();
    $input = getJsonInput();
    $newPassword = $input['newPassword'] ?? '';

    if (strlen($newPassword) < 6) {
        jsonError('New password must be at least 6 characters');
    }

    $db = getDb();
    $hashed = hash('sha256', $newPassword);
    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hashed, $id]);

    jsonResponse(['message' => 'Password changed successfully']);
}

function handleDeleteUser(int $id): void {
    requireAdmin();
    
    $me = getAuthUser();
    if ($me && (int)$me['id'] === $id) {
        jsonError('You cannot delete your own admin account');
    }

    $db = getDb();
    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    jsonResponse(['message' => 'User deleted successfully']);
}

// ─── COMPANIES MANAGEMENT ───
function handleAdminCompanies(): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->query("SELECT * FROM companies ORDER BY id DESC");
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'name' => $r['name'],
        'slug' => $r['slug'],
        'logo' => $r['logo'],
        'coverImage' => $r['coverImage'],
        'description' => $r['description'],
        'website' => $r['website'],
        'industry' => $r['industry'],
        'size' => $r['size'],
        'headquarters' => $r['headquarters'],
        'country' => $r['country'],
        'city' => $r['city'],
        'email' => $r['email'],
        'phone' => $r['phone'],
        'isVerified' => (bool)$r['isVerified'],
        'isFeatured' => (bool)$r['isFeatured'],
        'subscriptionTier' => $r['subscriptionTier'],
        'founded' => $r['founded'],
        'createdAt' => $r['createdAt'],
    ], $rows));
}

function handleUpsertCompany(): void {
    requireAdmin();
    $input = getJsonInput();
    $id = $input['id'] ?? null;
    $name = $input['name'] ?? '';
    $slug = $input['slug'] ?? '';
    $logo = $input['logo'] ?? null;
    $coverImage = $input['coverImage'] ?? null;
    $description = $input['description'] ?? '';
    $website = $input['website'] ?? '';
    $industry = $input['industry'] ?? '';
    $size = $input['size'] ?? null;
    $headquarters = $input['headquarters'] ?? '';
    $country = $input['country'] ?? '';
    $city = $input['city'] ?? '';
    $email = $input['email'] ?? '';
    $phone = $input['phone'] ?? '';
    $isVerified = !empty($input['isVerified']) ? 1 : 0;
    $isFeatured = !empty($input['isFeatured']) ? 1 : 0;
    $subscriptionTier = $input['subscriptionTier'] ?? 'free';
    $founded = $input['founded'] ?? null;

    if (!$name || !$slug) {
        jsonError('Name and slug are required');
    }

    $db = getDb();

    if ($id) {
        $stmt = $db->prepare("UPDATE companies SET name=?, slug=?, logo=?, coverImage=?, description=?, website=?, industry=?, size=?, headquarters=?, country=?, city=?, email=?, phone=?, isVerified=?, isFeatured=?, subscriptionTier=?, founded=? WHERE id=?");
        $stmt->execute([$name, $slug, $logo, $coverImage, $description, $website, $industry, $size, $headquarters, $country, $city, $email, $phone, $isVerified, $isFeatured, $subscriptionTier, $founded, $id]);
        jsonResponse(['message' => 'Company updated']);
    } else {
        $stmt = $db->prepare("INSERT INTO companies (name, slug, logo, coverImage, description, website, industry, size, headquarters, country, city, email, phone, isVerified, isFeatured, subscriptionTier, founded, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$name, $slug, $logo, $coverImage, $description, $website, $industry, $size, $headquarters, $country, $city, $email, $phone, $isVerified, $isFeatured, $subscriptionTier, $founded]);
        $newId = (int)$db->lastInsertId();
        jsonResponse(['id' => $newId, 'message' => 'Company created']);
    }
}

function handleDeleteCompany(int $id): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM companies WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(['message' => 'Company deleted']);
}

// ─── JOB CATEGORIES MANAGEMENT ───
function handleAdminJobCategories(): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->query("SELECT * FROM jobCategories ORDER BY id DESC");
    jsonResponse($stmt->fetchAll());
}

function handleUpsertJobCategory(): void {
    requireAdmin();
    $input = getJsonInput();
    $id = $input['id'] ?? null;
    $name = $input['name'] ?? '';
    $slug = $input['slug'] ?? '';
    $icon = $input['icon'] ?? null;
    $image = $input['image'] ?? null;

    if (!$name || !$slug) jsonError('Name and slug are required');

    $db = getDb();
    if ($id) {
        $stmt = $db->prepare("UPDATE jobCategories SET name=?, slug=?, icon=?, image=? WHERE id=?");
        $stmt->execute([$name, $slug, $icon, $image, $id]);
    } else {
        $stmt = $db->prepare("INSERT INTO jobCategories (name, slug, icon, image, createdAt) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$name, $slug, $icon, $image]);
    }
    jsonResponse(['message' => 'Category saved']);
}

function handleDeleteJobCategory(int $id): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM jobCategories WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(['message' => 'Category deleted']);
}

// ─── ARTICLE CATEGORIES MANAGEMENT ───
function handleAdminArticleCategories(): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->query("SELECT * FROM articleCategories ORDER BY id DESC");
    jsonResponse($stmt->fetchAll());
}

function handleUpsertArticleCategory(): void {
    requireAdmin();
    $input = getJsonInput();
    $id = $input['id'] ?? null;
    $name = $input['name'] ?? '';
    $slug = $input['slug'] ?? '';
    $description = $input['description'] ?? '';
    $icon = $input['icon'] ?? null;

    if (!$name || !$slug) jsonError('Name and slug are required');

    $db = getDb();
    if ($id) {
        $stmt = $db->prepare("UPDATE articleCategories SET name=?, slug=?, description=?, icon=? WHERE id=?");
        $stmt->execute([$name, $slug, $description, $icon, $id]);
    } else {
        $stmt = $db->prepare("INSERT INTO articleCategories (name, slug, description, icon, createdAt) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$name, $slug, $description, $icon]);
    }
    jsonResponse(['message' => 'Category saved']);
}

function handleDeleteArticleCategory(int $id): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM articleCategories WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(['message' => 'Category deleted']);
}

// ─── SETTINGS ───
function handleGetSettings(): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->query("SELECT * FROM site_settings ORDER BY id ASC");
    $rows = $stmt->fetchAll();
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    jsonResponse($settings);
}

function handleSaveSettings(): void {
    requireAdmin();
    $input = getJsonInput();
    $db = getDb();

    foreach ($input as $key => $value) {
        // Sanitize key
        $key = preg_replace('/[^a-zA-Z0-9_]/', '', $key);
        if (!$key) continue;

        $stmt = $db->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $value, $value]);
    }

    jsonResponse(['message' => 'Settings saved successfully']);
}

// ─── FILE UPLOAD ───
function handleAdminUpload(): void {
    requireAdmin();
    if (!isset($_FILES['file'])) {
        jsonError('No file uploaded');
    }
    $file = $_FILES['file'];
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    if (!in_array($file['type'], $allowed)) {
        jsonError('Invalid file type. Allowed: jpg, png, gif, webp, svg, pdf, doc, docx');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        jsonError('File too large. Max 5MB');
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $uploadDir = __DIR__ . '/../../uploads/admin/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Duplicate-content guard: reuse the existing file when the same file is uploaded again
    $contentHash = md5_file($file['tmp_name']);
    if ($contentHash !== false) {
        foreach (glob($uploadDir . '*.{png,jpg,jpeg,gif,webp,svg,pdf,doc,docx}', GLOB_BRACE) as $existing) {
            if (md5_file($existing) === $contentHash) {
                $url = '/uploads/admin/' . basename($existing);
                jsonResponse(['url' => $url, 'message' => 'File already exists (reused, no duplicate)', 'deduped' => true]);
            }
        }
    }

    $filename = 'admin_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        jsonError('Failed to upload file');
    }

    $url = '/uploads/admin/' . $filename;
    jsonResponse(['url' => $url, 'message' => 'File uploaded successfully']);
}

// ─── APPLICATIONS MANAGEMENT ───
function handleAdminApplications(): void {
    requireAdmin();
    $query = getQueryParams();
    $page = max(1, (int)($query['page'] ?? 1));
    $limit = max(1, min(100, (int)($query['limit'] ?? 50)));
    $offset = ($page - 1) * $limit;

    $conditions = [];
    $params = [];
    if (!empty($query['status'])) {
        $conditions[] = "a.status = ?";
        $params[] = $query['status'];
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $db = getDb();
    $sql = "SELECT a.*, j.title as jobTitle, u.name as userName, u.email as userEmail
            FROM applications a
            LEFT JOIN jobs j ON a.jobId = j.id
            LEFT JOIN users u ON a.userId = u.id
            $where ORDER BY a.createdAt DESC LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'jobId' => (int)$r['jobId'],
        'jobTitle' => $r['jobTitle'],
        'userId' => (int)$r['userId'],
        'userName' => $r['userName'],
        'userEmail' => $r['userEmail'],
        'resumeUrl' => $r['resumeUrl'],
        'coverLetter' => $r['coverLetter'],
        'status' => $r['status'],
        'matchScore' => $r['matchScore'] ? (int)$r['matchScore'] : null,
        'notes' => $r['notes'],
        'createdAt' => $r['createdAt'],
    ], $rows));
}

function handleUpdateApplicationStatus(int $id): void {
    requireAdmin();
    $input = getJsonInput();
    $status = $input['status'] ?? '';
    $notes = $input['notes'] ?? '';

    $allowed = ['pending', 'reviewing', 'shortlisted', 'rejected', 'hired'];
    if (!in_array($status, $allowed)) {
        jsonError('Invalid status');
    }

    $db = getDb();
    if ($notes) {
        $stmt = $db->prepare("UPDATE applications SET status = ?, notes = ? WHERE id = ?");
        $stmt->execute([$status, $notes, $id]);
    } else {
        $stmt = $db->prepare("UPDATE applications SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }

    // If hired, update job applications count
    if ($status === 'hired') {
        $stmt = $db->prepare("SELECT jobId FROM applications WHERE id = ?");
        $stmt->execute([$id]);
        $app = $stmt->fetch();
        if ($app) {
            $stmt = $db->prepare("UPDATE jobs SET status = 'filled' WHERE id = ?");
            $stmt->execute([$app['jobId']]);
        }
    }

    jsonResponse(['message' => 'Application status updated']);
}

// ─── SUBSCRIPTIONS ───
function handleAdminSubscriptions(): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->query("SELECT * FROM subscriptions ORDER BY createdAt DESC");
    jsonResponse($stmt->fetchAll());
}

// ─── CONTACT SUBMISSIONS ───
function handleAdminContactSubmissions(): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->query("SELECT * FROM contactSubmissions ORDER BY createdAt DESC");
    jsonResponse($stmt->fetchAll());
}

function handleResolveContactSubmission(int $id): void {
    requireAdmin();
    $db = getDb();
    $stmt = $db->prepare("UPDATE contactSubmissions SET isResolved = 1 WHERE id = ?");
    $stmt->execute([$id]);
    jsonResponse(['message' => 'Submission marked as resolved']);
}
