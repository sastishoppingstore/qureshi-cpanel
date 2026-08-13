<?php
/**
 * Qureshi Job Hunter - Idempotent Database Setup
 * -------------------------------------------------
 * Creates ALL tables, seeds defaults (settings + admin users) and
 * adds missing columns on existing databases.
 *
 * Safe to run any number of times:
 *   - Tables that already exist are SKIPPED (never duplicated).
 *   - Missing columns are added only when absent (INFORMATION_SCHEMA check).
 *   - Settings/admin seeds use INSERT IGNORE / existence checks.
 *
 * Run via CLI:   php api/setup.php
 * Run via web:   GET /api/setup  (or open https://yourdomain.com/api/setup)
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/config.php';

$isCli = (PHP_SAPI === 'cli');
$report = ['ok' => false, 'tables' => [], 'columns_added' => [], 'seeded' => []];
$out = [];

try {
    $db = getDb();

    // ─────────────────────────────────────────────────────────────
    // 1) ALL TABLES (CREATE TABLE IF NOT EXISTS -> existing = skipped)
    // ─────────────────────────────────────────────────────────────
    $tables = [
        'users' => "CREATE TABLE IF NOT EXISTS `users` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `unionId` VARCHAR(255) NOT NULL UNIQUE,
            `name` VARCHAR(255), `email` VARCHAR(320), `password` VARCHAR(255),
            `avatar` TEXT, `phone` VARCHAR(50), `whatsapp` VARCHAR(50),
            `role` ENUM('user','employer','writer','admin') NOT NULL DEFAULT 'user',
            `country` VARCHAR(100), `city` VARCHAR(100), `state` VARCHAR(100), `address` TEXT,
            `bio` TEXT, `resumeUrl` TEXT, `skills` JSON, `experience` VARCHAR(200),
            `lookingFor` VARCHAR(200), `education` VARCHAR(200), `diploma` VARCHAR(200),
            `dateOfBirth` DATE, `isVerified` BOOLEAN DEFAULT false,
            `isBlocked` BOOLEAN DEFAULT false,
            `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `lastSignInAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'otps' => "CREATE TABLE IF NOT EXISTS `otps` (
            `id` INT NOT NULL AUTO_INCREMENT, `email` VARCHAR(320) NOT NULL,
            `otp` VARCHAR(6) NOT NULL, `purpose` ENUM('signup','password_reset','profile_edit','login') NOT NULL,
            `expiresAt` TIMESTAMP NOT NULL, `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), INDEX `otp_email_idx` (`email`), INDEX `otp_purpose_idx` (`purpose`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'companies' => "CREATE TABLE IF NOT EXISTS `companies` (
            `id` INT NOT NULL AUTO_INCREMENT, `name` VARCHAR(255) NOT NULL, `slug` VARCHAR(255) NOT NULL UNIQUE,
            `logo` TEXT, `coverImage` TEXT, `description` TEXT, `website` VARCHAR(255),
            `industry` VARCHAR(100), `size` ENUM('1-10','11-50','51-200','201-500','501-1000','1000+'),
            `founded` INT, `headquarters` VARCHAR(255), `country` VARCHAR(100), `city` VARCHAR(100),
            `email` VARCHAR(320), `phone` VARCHAR(50), `isVerified` BOOLEAN DEFAULT false,
            `isFeatured` BOOLEAN DEFAULT false, `subscriptionTier` ENUM('free','basic','premium','enterprise') DEFAULT 'free',
            `socialLinks` JSON, `rating` DECIMAL(2,1) DEFAULT 0.0, `reviewCount` INT DEFAULT 0,
            `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'jobCategories' => "CREATE TABLE IF NOT EXISTS `jobCategories` (
            `id` INT NOT NULL AUTO_INCREMENT, `name` VARCHAR(100) NOT NULL, `slug` VARCHAR(100) NOT NULL UNIQUE,
            `icon` VARCHAR(50), `image` TEXT, `jobCount` INT DEFAULT 0, `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'jobs' => "CREATE TABLE IF NOT EXISTS `jobs` (
            `id` INT NOT NULL AUTO_INCREMENT, `title` VARCHAR(255) NOT NULL, `slug` VARCHAR(255) NOT NULL UNIQUE,
            `description` TEXT NOT NULL, `requirements` TEXT, `responsibilities` TEXT, `benefits` TEXT,
            `jobType` ENUM('full-time','part-time','contract','freelance','internship','remote') NOT NULL,
            `experienceLevel` ENUM('entry','mid','senior','executive') NOT NULL,
            `salaryMin` DECIMAL(12,2), `salaryMax` DECIMAL(12,2), `salaryCurrency` VARCHAR(3) DEFAULT 'USD',
            `salaryPeriod` ENUM('hourly','monthly','yearly') DEFAULT 'yearly',
            `location` VARCHAR(255), `country` VARCHAR(100), `city` VARCHAR(100),
            `hasVisaSponsorship` BOOLEAN DEFAULT false, `isRemote` BOOLEAN DEFAULT false,
            `skillsRequired` JSON, `educationRequired` VARCHAR(200), `positions` INT DEFAULT 1,
            `status` ENUM('active','paused','filled','expired') NOT NULL DEFAULT 'active',
            `isFeatured` BOOLEAN DEFAULT false, `isUrgent` BOOLEAN DEFAULT false,
            `image` TEXT, `helpline` VARCHAR(100), `whatsapp` VARCHAR(100),
            `views` INT DEFAULT 0, `applications` INT DEFAULT 0,
            `companyId` INT UNSIGNED NULL, `categoryId` INT UNSIGNED, `postedBy` INT UNSIGNED,
            `external_id` VARCHAR(100) NULL, `source_url` TEXT NULL, `fetched_at` TIMESTAMP NULL,
            `is_active` TINYINT(1) DEFAULT 1, `job_source` ENUM('manual','jooble') DEFAULT 'manual',
            `company_name` VARCHAR(255) NULL, `salary` VARCHAR(255) NULL, `posted_date` VARCHAR(100) NULL,
            `expiresAt` TIMESTAMP NULL, `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), INDEX `company_idx` (`companyId`), INDEX `category_idx` (`categoryId`), INDEX `status_idx` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'applications' => "CREATE TABLE IF NOT EXISTS `applications` (
            `id` INT NOT NULL AUTO_INCREMENT, `jobId` INT UNSIGNED NOT NULL, `userId` INT UNSIGNED NOT NULL,
            `resumeUrl` TEXT, `coverLetter` TEXT,
            `status` ENUM('pending','reviewing','shortlisted','rejected','hired') NOT NULL DEFAULT 'pending',
            `matchScore` INT, `notes` TEXT, `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'savedJobs' => "CREATE TABLE IF NOT EXISTS `savedJobs` (
            `id` INT NOT NULL AUTO_INCREMENT, `userId` INT UNSIGNED NOT NULL, `jobId` INT UNSIGNED NOT NULL,
            `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'reviews' => "CREATE TABLE IF NOT EXISTS `reviews` (
            `id` INT NOT NULL AUTO_INCREMENT, `companyId` INT UNSIGNED NOT NULL, `userId` INT UNSIGNED NOT NULL,
            `rating` INT NOT NULL, `title` VARCHAR(255), `pros` TEXT, `cons` TEXT,
            `isApproved` BOOLEAN DEFAULT false, `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'articleCategories' => "CREATE TABLE IF NOT EXISTS `articleCategories` (
            `id` INT NOT NULL AUTO_INCREMENT, `name` VARCHAR(100) NOT NULL, `slug` VARCHAR(100) NOT NULL UNIQUE,
            `description` TEXT, `icon` VARCHAR(50), `articleCount` INT DEFAULT 0,
            `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'articles' => "CREATE TABLE IF NOT EXISTS `articles` (
            `id` INT NOT NULL AUTO_INCREMENT, `title` VARCHAR(255) NOT NULL, `slug` VARCHAR(255) NOT NULL UNIQUE,
            `excerpt` TEXT, `content` TEXT NOT NULL, `featuredImage` TEXT,
            `status` ENUM('draft','scheduled','published','archived') NOT NULL DEFAULT 'draft',
            `categoryId` INT UNSIGNED, `tags` JSON, `metaTitle` VARCHAR(255), `metaDescription` TEXT,
            `focusKeyword` VARCHAR(100), `authorName` VARCHAR(255), `authorRole` VARCHAR(100),
            `authorAvatar` TEXT, `isFeatured` BOOLEAN DEFAULT false, `isBreaking` BOOLEAN DEFAULT false,
            `views` INT DEFAULT 0, `shares` INT DEFAULT 0, `readTime` INT,
            `scheduledAt` TIMESTAMP NULL, `publishedAt` TIMESTAMP NULL,
            `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), INDEX `article_category_idx` (`categoryId`), INDEX `article_status_idx` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'messages' => "CREATE TABLE IF NOT EXISTS `messages` (
            `id` INT NOT NULL AUTO_INCREMENT, `senderId` INT UNSIGNED NOT NULL, `receiverId` INT UNSIGNED NOT NULL,
            `content` TEXT NOT NULL, `isRead` BOOLEAN DEFAULT false, `jobId` INT UNSIGNED,
            `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'subscriptions' => "CREATE TABLE IF NOT EXISTS `subscriptions` (
            `id` INT NOT NULL AUTO_INCREMENT, `email` VARCHAR(320) NOT NULL UNIQUE, `name` VARCHAR(255),
            `preferences` JSON, `isActive` BOOLEAN DEFAULT true, `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'contactSubmissions' => "CREATE TABLE IF NOT EXISTS `contactSubmissions` (
            `id` INT NOT NULL AUTO_INCREMENT, `name` VARCHAR(255) NOT NULL, `email` VARCHAR(320) NOT NULL,
            `subject` VARCHAR(255), `message` TEXT NOT NULL,
            `type` ENUM('general','support','partnership','report') DEFAULT 'general',
            `isResolved` BOOLEAN DEFAULT false, `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'api_usage_log' => "CREATE TABLE IF NOT EXISTS `api_usage_log` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `month_year` VARCHAR(7) NOT NULL UNIQUE,
            `requests_used` INT NOT NULL DEFAULT 0,
            `last_synced_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `details` TEXT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'saved_jobs' => "CREATE TABLE IF NOT EXISTS `saved_jobs` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL,
            `job_id` INT UNSIGNED NOT NULL,
            `saved_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_job_idx` (`user_id`, `job_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'job_applications' => "CREATE TABLE IF NOT EXISTS `job_applications` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL,
            `job_id` INT UNSIGNED NOT NULL,
            `status` VARCHAR(50) NOT NULL DEFAULT 'applied',
            `applied_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_app_idx` (`user_id`, `job_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        'site_settings' => "CREATE TABLE IF NOT EXISTS `site_settings` (
            `id` INT NOT NULL AUTO_INCREMENT, `setting_key` VARCHAR(100) NOT NULL UNIQUE,
            `setting_value` TEXT, `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    $existing = [];
    foreach ($db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $existing[strtolower($t)] = $t;
    }

    foreach ($tables as $name => $sql) {
        $wasThere = isset($existing[strtolower($name)]);
        $db->exec($sql);
        $report['tables'][$name] = $wasThere ? 'skipped (already exists)' : 'created';
    }

    // ─────────────────────────────────────────────────────────────
    // 2) Add missing columns (safe INFORMATION_SCHEMA check)
    // ─────────────────────────────────────────────────────────────
    $ensureColumn = function ($table, $column, $definition) use ($db, &$report) {
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $stmt->execute([DB_NAME, $table, $column]);
        if ((int)$stmt->fetchColumn() === 0) {
            $db->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            $report['columns_added'][] = "$table.$column";
        }
    };

    $ensureColumn('jobs', 'image', 'TEXT NULL AFTER `isUrgent`');
    $ensureColumn('jobs', 'helpline', "VARCHAR(100) NULL AFTER `image`");
    $ensureColumn('jobs', 'whatsapp', "VARCHAR(100) NULL AFTER `helpline`");
    $ensureColumn('jobs', 'external_id', "VARCHAR(100) NULL AFTER `postedBy`");
    $ensureColumn('jobs', 'source_url', 'TEXT NULL AFTER `external_id`');
    $ensureColumn('jobs', 'fetched_at', 'TIMESTAMP NULL AFTER `source_url`');
    $ensureColumn('jobs', 'is_active', 'TINYINT(1) DEFAULT 1 AFTER `fetched_at`');
    $ensureColumn('jobs', 'job_source', "ENUM('manual','jooble') DEFAULT 'manual' AFTER `is_active`");
    $ensureColumn('jobs', 'company_name', 'VARCHAR(255) NULL AFTER `job_source`');
    $ensureColumn('jobs', 'salary', 'VARCHAR(255) NULL AFTER `company_name`');
    $ensureColumn('jobs', 'posted_date', 'VARCHAR(100) NULL AFTER `salary`');
    try { $db->exec("ALTER TABLE `jobs` MODIFY COLUMN `companyId` INT UNSIGNED NULL"); } catch (Exception $e) {}

    // ─────────────────────────────────────────────────────────────
    // 3) Seed default settings (INSERT IGNORE = never duplicated)
    // ─────────────────────────────────────────────────────────────
    $defaults = [
        'site_name' => 'Qureshi Job Hunter', 'site_description' => 'Find your dream job worldwide.',
        'site_keywords' => 'jobs, career, employment, hiring', 'site_logo' => '/images/logo.jpg', 'site_favicon' => '/favicon.svg',
        'hero_title' => 'Find Your Dream Job Worldwide',
        'hero_subtitle' => 'Discover 12,000+ jobs across 100+ countries.',
        'hero_image' => '/images/hero-main.jpg',
        'meta_title' => 'Qureshi Job Hunter - Find Your Dream Job Worldwide',
        'meta_description' => 'Discover jobs across 100+ countries.',
        'footer_text' => '© 2025 Qureshi Job Hunter. All rights reserved.', 'footer_email' => '',
    ];
    $stmt = $db->prepare("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
    foreach ($defaults as $key => $value) {
        $stmt->execute([$key, $value]);
        $report['seeded'][] = "site_settings.$key";
    }

    // ─────────────────────────────────────────────────────────────
    // 4) Seed admin users (existence check = never duplicated)
    // ─────────────────────────────────────────────────────────────
    $admins = [
        ['unionId' => 'credentials:wafaweb', 'name' => 'Wafa Web Admin', 'email' => 'wafaweb'],
        ['unionId' => 'credentials:wafaweb@qureshijobhunter.online', 'name' => 'Wafa Web Admin', 'email' => 'wafaweb@qureshijobhunter.online'],
    ];
    foreach ($admins as $admin) {
        $chk = $db->prepare("SELECT id FROM users WHERE unionId = ?");
        $chk->execute([$admin['unionId']]);
        if (!$chk->fetch()) {
            $ins = $db->prepare("INSERT INTO users (unionId, name, email, password, role, isVerified, isBlocked) VALUES (?, ?, ?, ?, 'admin', 1, 0)");
            $ins->execute([$admin['unionId'], $admin['name'], $admin['email'], hash('sha256', 'Wafa@1122')]);
            $report['seeded'][] = "admin user {$admin['email']} (created)";
        } else {
            $upd = $db->prepare("UPDATE users SET password = ?, role = 'admin', isBlocked = 0, isVerified = 1 WHERE unionId = ?");
            $upd->execute([hash('sha256', 'Wafa@1122'), $admin['unionId']]);
            $report['seeded'][] = "admin user {$admin['email']} (updated)";
        }
    }

    $report['ok'] = true;
    $report['db'] = DB_NAME;
} catch (Exception $e) {
    $report['ok'] = false;
    $report['error'] = $e->getMessage();
}

// ── Output ──────────────────────────────────────────────────────
if ($isCli) {
    echo "=== Qureshi Job Hunter Setup ===\n";
    echo "DB: " . DB_NAME . " @ " . DB_HOST . "\n\n";
    if (!$report['ok']) { echo "FAILED: " . $report['error'] . "\n"; exit(1); }
    foreach ($report['tables'] as $t => $s) echo str_pad($t, 22) . " => " . $s . "\n";
    if ($report['columns_added']) echo "\nColumns added:\n  - " . implode("\n  - ", $report['columns_added']) . "\n";
    else echo "\nColumns added: none (already up to date)\n";
    echo "\nSeeds:\n  - " . implode("\n  - ", array_slice($report['seeded'], 0, 25)) . "\n";
    echo "\nSetup completed successfully.\n";
} else {
    header('Content-Type: application/json');
    echo json_encode($report, JSON_PRETTY_PRINT);
}
