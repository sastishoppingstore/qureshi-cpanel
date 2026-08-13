<?php
/**
 * Jooble Job Sync Script for Gulf Job Portal
 * Can be run via CLI cron or HTTP endpoint with secret token
 * Command: php api/jooble-sync.php
 * Web URL: https://domain.com/api/cron/sync?key=jooble_cron_secret_2026_qjh
 */

require_once __DIR__ . '/config.php';

function runJoobleSync(bool $isCli = true): array {
    $db = getDb();
    $monthYear = date('Y-m');

    // 1. Get or create current month usage log
    $stmt = $db->prepare("SELECT * FROM api_usage_log WHERE month_year = ? LIMIT 1");
    $stmt->execute([$monthYear]);
    $usage = $stmt->fetch();

    if (!$usage) {
        $db->prepare("INSERT INTO api_usage_log (month_year, requests_used, last_synced_at) VALUES (?, 0, NOW())")->execute([$monthYear]);
        $requestsUsed = 0;
    } else {
        $requestsUsed = (int)$usage['requests_used'];
    }

    $monthlyCap = (int)JOOBLE_MONTHLY_LIMIT; // 500 requests/month cap
    $safeCap = $monthlyCap - 10; // safety margin (490)

    if ($requestsUsed >= $safeCap) {
        $msg = "Monthly Jooble API limit nearly reached ($requestsUsed / $monthlyCap). Sync skipped.";
        return [
            'success' => false,
            'message' => $msg,
            'requests_used' => $requestsUsed,
            'limit' => $monthlyCap
        ];
    }

    // 2. Define Gulf Locations & Target Keywords
    $locations = [
        ['city' => 'UAE', 'country' => 'UAE'],
        ['city' => 'Dubai', 'country' => 'UAE'],
        ['city' => 'Abu Dhabi', 'country' => 'UAE'],
        ['city' => 'Saudi Arabia', 'country' => 'Saudi Arabia'],
        ['city' => 'Riyadh', 'country' => 'Saudi Arabia'],
        ['city' => 'Jeddah', 'country' => 'Saudi Arabia'],
        ['city' => 'Qatar', 'country' => 'Qatar'],
        ['city' => 'Doha', 'country' => 'Qatar'],
        ['city' => 'Kuwait', 'country' => 'Kuwait'],
        ['city' => 'Kuwait City', 'country' => 'Kuwait'],
        ['city' => 'Bahrain', 'country' => 'Bahrain'],
        ['city' => 'Manama', 'country' => 'Bahrain'],
        ['city' => 'Oman', 'country' => 'Oman'],
        ['city' => 'Muscat', 'country' => 'Oman'],
        ['city' => 'Middle East', 'country' => 'UAE'],
    ];

    $keywords = ['engineer', 'manager', 'sales', 'IT', 'healthcare', 'construction', 'oil', 'finance'];

    $jobsInserted = 0;
    $jobsUpdated = 0;
    $callsMade = 0;
    $logs = [];

    $apiKey = JOOBLE_API_KEY;
    $apiUrl = "https://jooble.org/api/" . $apiKey;

    foreach ($locations as $loc) {
        foreach ($keywords as $kw) {
            if ($requestsUsed >= $safeCap) {
                $logs[] = "Hit safe API limit ($safeCap calls). Stopping batch.";
                break 2;
            }

            // Execute Jooble cURL call
            $postBody = json_encode([
                "keywords" => $kw,
                "location" => $loc['city']
            ]);

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $apiUrl);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postBody);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);

            $response = curl_exec($ch);
            $curlError = curl_error($ch);
            curl_close($ch);

            $requestsUsed++;
            $callsMade++;

            // Update usage in DB after each call
            $upd = $db->prepare("UPDATE api_usage_log SET requests_used = ?, last_synced_at = NOW() WHERE month_year = ?");
            $upd->execute([$requestsUsed, $monthYear]);

            if ($curlError) {
                $logs[] = "Error requesting {$kw} in {$loc['city']}: " . $curlError;
                continue;
            }

            $data = json_decode($response, true);
            if (!isset($data['jobs']) || !is_array($data['jobs'])) {
                $logs[] = "No jobs found or invalid response for {$kw} in {$loc['city']}";
                continue;
            }

            foreach ($data['jobs'] as $item) {
                $extId = (string)($item['id'] ?? '');
                if (!$extId) continue;

                $title = trim($item['title'] ?? 'Untitled Job');
                $snippet = trim($item['snippet'] ?? '');
                $locationStr = trim($item['location'] ?? $loc['city']);
                $salaryStr = trim($item['salary'] ?? '');
                $link = trim($item['link'] ?? '');
                $companyName = trim($item['company'] ?? 'Gulf Employer');
                $typeStr = trim($item['type'] ?? 'full-time');
                $postedDate = trim($item['updated'] ?? date('Y-m-d'));

                // Map job type cleanly
                $jobType = 'full-time';
                $lowerType = strtolower($typeStr);
                if (str_contains($lowerType, 'part')) $jobType = 'part-time';
                else if (str_contains($lowerType, 'contract')) $jobType = 'contract';
                else if (str_contains($lowerType, 'freelance')) $jobType = 'freelance';
                else if (str_contains($lowerType, 'intern')) $jobType = 'internship';

                // Generate unique clean slug
                $slugSeed = preg_replace('/[^a-z0-9]+/i', '-', strtolower($title . '-' . $loc['city'] . '-' . $extId));
                $slug = trim($slugSeed, '-');

                // Check if job exists by external_id
                $checkStmt = $db->prepare("SELECT id FROM jobs WHERE external_id = ? LIMIT 1");
                $checkStmt->execute([$extId]);
                $existing = $checkStmt->fetch();

                if ($existing) {
                    $updJob = $db->prepare("UPDATE jobs SET 
                        title = ?, 
                        description = ?, 
                        jobType = ?, 
                        salary = ?, 
                        location = ?, 
                        country = ?, 
                        city = ?, 
                        source_url = ?, 
                        fetched_at = NOW(), 
                        is_active = 1, 
                        company_name = ?, 
                        posted_date = ?, 
                        status = 'active', 
                        updatedAt = NOW() 
                        WHERE id = ?");
                    $updJob->execute([
                        $title, $snippet, $jobType, $salaryStr, $locationStr,
                        $loc['country'], $loc['city'], $link, $companyName, $postedDate, $existing['id']
                    ]);
                    $jobsUpdated++;
                } else {
                    $insJob = $db->prepare("INSERT INTO jobs (
                        title, slug, description, jobType, experienceLevel, salary, location, country, city,
                        source_url, external_id, fetched_at, is_active, job_source, company_name, posted_date, status, createdAt, updatedAt
                    ) VALUES (
                        ?, ?, ?, ?, 'mid', ?, ?, ?, ?,
                        ?, ?, NOW(), 1, 'jooble', ?, ?, 'active', NOW(), NOW()
                    )");
                    $insJob->execute([
                        $title, $slug, $snippet, $jobType, $salaryStr, $locationStr,
                        $loc['country'], $loc['city'], $link, $extId, $companyName, $postedDate
                    ]);
                    $jobsInserted++;
                }
            }
        }
    }

    // 3. Mark stale jobs (older than 30 days with external_id) as inactive
    $staleStmt = $db->prepare("UPDATE jobs SET is_active = 0, status = 'expired' WHERE job_source = 'jooble' AND fetched_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $staleStmt->execute();
    $staleDeactivated = $staleStmt->rowCount();

    // Log detail in api_usage_log
    $detailMsg = "Calls made: $callsMade. Inserted: $jobsInserted, Updated: $jobsUpdated, Stale deactivated: $staleDeactivated.";
    $db->prepare("UPDATE api_usage_log SET details = ? WHERE month_year = ?")->execute([$detailMsg, $monthYear]);

    return [
        'success' => true,
        'message' => 'Jooble API sync completed successfully',
        'month_year' => $monthYear,
        'requests_used' => $requestsUsed,
        'monthly_limit' => $monthlyCap,
        'remaining_quota' => $monthlyCap - $requestsUsed,
        'calls_made' => $callsMade,
        'jobs_inserted' => $jobsInserted,
        'jobs_updated' => $jobsUpdated,
        'stale_deactivated' => $staleDeactivated,
        'logs' => $logs
    ];
}

// CLI execution handling
if (php_sapi_name() === 'cli' || basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'jooble-sync.php') {
    if (php_sapi_name() !== 'cli') {
        // HTTP trigger security check
        $providedKey = $_GET['key'] ?? '';
        $secretKey = defined('CRON_SECRET_KEY') ? CRON_SECRET_KEY : 'jooble_cron_secret_2026_qjh';
        if ($providedKey !== $secretKey) {
            header('HTTP/1.1 403 Forbidden');
            echo json_encode(['error' => 'Invalid or missing cron key']);
            exit;
        }
        header('Content-Type: application/json');
    }

    $result = runJoobleSync(php_sapi_name() === 'cli');
    echo json_encode($result, JSON_PRETTY_PRINT) . "\n";
}
