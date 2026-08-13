<?php

header('Access-Control-Allow-Origin: ' . (isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '*'));
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, Cookie');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/helpers.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    
    $apiPos = strpos($uri, '/api');
    if ($apiPos !== false) {
        $uri = substr($uri, $apiPos);
    }
    
    $uri = rtrim($uri, '/');

    if ($uri === '/favicon.ico' || $uri === '/favicon.svg') {
        $favFile = __DIR__ . '/../public' . ($uri === '' ? '/favicon.ico' : $uri);
        if (!file_exists($favFile)) {
            $favFile = __DIR__ . '/../deploy/public' . ($uri === '' ? '/favicon.ico' : $uri);
        }
        if (file_exists($favFile)) {
            header('Content-Type: ' . (str_ends_with($favFile, '.svg') ? 'image/svg+xml' : 'image/x-icon'));
            readfile($favFile);
            exit;
        }
    }

    global $routeParams;
    $routeParams = [];

    function matchRoute(string $pattern, string $uri, string $method, callable $handler): bool {
        global $routeParams;
        $regex = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        if (preg_match($regex, $uri, $matches)) {
            $routeParams = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $handler($routeParams);
            return true;
        }
        return false;
    }

    function route(string $methods, string $pattern, callable $handler): void {
        global $method, $uri;
        $allowed = explode('|', $methods);
        if (!in_array($method, $allowed)) return;
        if (matchRoute($pattern, $uri, $method, $handler)) {
            exit;
        }
    }

    // ─── Auth Routes ───
    route('GET', '/api/auth/me', function () {
        $user = getAuthUser();
        jsonResponse($user ?: null);
    });

    route('POST', '/api/auth/login', function () {
        require_once __DIR__ . '/routes/auth.php';
        handleLogin();
    });

    route('POST', '/api/auth/signup', function () {
        require_once __DIR__ . '/routes/auth.php';
        handleSignup();
    });

    route('POST', '/api/auth/register', function () {
        require_once __DIR__ . '/routes/auth.php';
        handleSignup();
    });

    route('POST', '/api/auth/logout', function () {
        require_once __DIR__ . '/routes/auth.php';
        handleLogout();
    });

    // ─── Profile Routes ───
    route('GET', '/api/profile', function () {
        require_once __DIR__ . '/routes/profile.php';
        handleGetProfile();
    });

    route('PUT', '/api/profile', function () {
        require_once __DIR__ . '/routes/profile.php';
        handleUpdateProfile();
    });

    route('POST', '/api/profile/avatar', function () {
        require_once __DIR__ . '/routes/profile.php';
        handleUploadAvatar();
    });

    route('POST', '/api/profile/resume', function () {
        require_once __DIR__ . '/routes/profile.php';
        handleUploadResume();
    });

    route('POST', '/api/profile/change-password', function () {
        require_once __DIR__ . '/routes/profile.php';
        handleChangePassword();
    });

    // ─── Job & Value-Add Routes ───
    route('GET', '/api/filters', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleGetFilters();
    });

    route('GET', '/api/jobs', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleListJobs();
    });

    route('POST', '/api/jobs', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleCreateUserJob();
    });

    route('POST', '/api/user/jobs', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleCreateUserJob();
    });

    route('GET', '/api/jobs/featured', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleFeaturedJobs();
    });

    route('GET', '/api/jobs/urgent', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleUrgentJobs();
    });

    route('GET', '/api/jobs/categories', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleJobCategories();
    });

    route('POST', '/api/jobs/save', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleSaveJob();
    });

    route('POST', '/api/jobs/{id}/save', function ($params) {
        require_once __DIR__ . '/routes/jobs.php';
        $action = getJsonInput()['action'] ?? 'save';
        if ($action === 'remove') {
            handleRemoveSavedJob((int)$params['id']);
        } else {
            handleSaveJob((int)$params['id']);
        }
    });

    route('POST', '/api/user/saved-jobs', function () {
        require_once __DIR__ . '/routes/jobs.php';
        $input = getJsonInput();
        if (isset($input['jobId']) && ($input['action'] ?? '') === 'remove') {
            handleRemoveSavedJob((int)$input['jobId']);
        } else {
            handleSaveJob();
        }
    });

    route('DELETE', '/api/user/saved-jobs/{id}', function ($params) {
        require_once __DIR__ . '/routes/jobs.php';
        handleRemoveSavedJob((int)$params['id']);
    });

    route('GET', '/api/user/saved-jobs', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleGetSavedJobs();
    });

    route('GET', '/api/profile/saved-jobs', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleGetSavedJobs();
    });

    route('GET', '/api/user/my-jobs', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleMyJobs();
    });

    route('POST', '/api/jobs/apply', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleSubmitApplication();
    });

    route('POST', '/api/jobs/{id}/apply', function ($params) {
        require_once __DIR__ . '/routes/jobs.php';
        handleSubmitApplication((int)$params['id']);
    });

    route('GET', '/api/jobs/{slug}', function ($params) {
        require_once __DIR__ . '/routes/jobs.php';
        handleGetJobByIdOrSlug($params['slug']);
    });

    // ─── Jooble Sync & Cron ───
    route('GET|POST', '/api/cron/sync', function () {
        require_once __DIR__ . '/jooble-sync.php';
        $res = runJoobleSync(false);
        jsonResponse($res);
    });

    route('GET', '/api/jooble/status', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleGetJoobleStatus();
    });

    // ─── Insights & Guides ───
    route('GET', '/api/insights/salary', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleGetSalaryInsights();
    });

    route('GET', '/api/insights/top-companies', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleGetTopCompanies();
    });

    route('GET', '/api/guides/visas', function () {
        require_once __DIR__ . '/routes/jobs.php';
        handleGetVisaGuides();
    });

    // ─── Company Routes ───
    route('GET', '/api/companies', function () {
        require_once __DIR__ . '/routes/companies.php';
        handleListCompanies();
    });

    route('GET', '/api/companies/featured', function () {
        require_once __DIR__ . '/routes/companies.php';
        handleFeaturedCompanies();
    });

    route('GET', '/api/companies/{slug}', function ($params) {
        require_once __DIR__ . '/routes/companies.php';
        handleCompanyBySlug($params['slug']);
    });

    // ─── Article Routes ───
    route('GET', '/api/articles', function () {
        require_once __DIR__ . '/routes/articles.php';
        handleListArticles();
    });

    route('GET', '/api/articles/featured', function () {
        require_once __DIR__ . '/routes/articles.php';
        handleFeaturedArticles();
    });

    route('GET', '/api/articles/breaking', function () {
        require_once __DIR__ . '/routes/articles.php';
        handleBreakingArticles();
    });

    route('GET', '/api/articles/trending', function () {
        require_once __DIR__ . '/routes/articles.php';
        handleTrendingArticles();
    });

    route('GET', '/api/articles/categories', function () {
        require_once __DIR__ . '/routes/articles.php';
        handleArticleCategories();
    });

    route('GET', '/api/articles/{slug}', function ($params) {
        require_once __DIR__ . '/routes/articles.php';
        handleArticleBySlug($params['slug']);
    });

    // ─── Settings Routes ───
    route('GET', '/api/settings', function () {
        $db = getDb();
        $stmt = $db->query("SELECT * FROM site_settings ORDER BY id ASC");
        $rows = $stmt->fetchAll();
        $settings = [];
        $publicKeys = [
            'site_name', 'site_description', 'site_keywords', 'site_logo', 'site_favicon',
            'hero_title', 'hero_subtitle', 'hero_image', 'meta_title', 'meta_description',
            'footer_text', 'footer_email', 'footer_phone', 'footer_address', 'about_text'
        ];
        foreach ($rows as $row) {
            if (in_array($row['setting_key'], $publicKeys)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
        jsonResponse($settings);
    });

    // ─── Admin Routes ───
    route('GET', '/api/admin/stats', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminStats();
    });

    route('GET', '/api/admin/jobs', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminJobs();
    });

    route('PUT', '/api/admin/jobs/{id}/status', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleUpdateJobStatus((int)$params['id']);
    });

    route('POST', '/api/admin/jobs', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleCreateJob();
    });

    route('PUT', '/api/admin/jobs/{id}', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleUpdateJob((int)$params['id']);
    });

    route('DELETE', '/api/admin/jobs/{id}', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleDeleteJob((int)$params['id']);
    });

    route('POST', '/api/admin/jobs/notify', function () {
        require_once __DIR__ . '/routes/profile.php';
        handleNotifyAllMembers();
    });

    route('GET', '/api/admin/articles', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminArticles();
    });

    route('POST', '/api/admin/articles', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleUpsertArticle();
    });

    route('DELETE', '/api/admin/articles/{id}', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleDeleteArticle((int)$params['id']);
    });

    route('GET', '/api/admin/users', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminUsers();
    });

    route('POST', '/api/admin/users', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminCreateUser();
    });

    route('PUT', '/api/admin/users/{id}/role', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleUpdateUserRole((int)$params['id']);
    });

    route('PUT', '/api/admin/users/{id}/verify', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleUpdateUserVerification((int)$params['id']);
    });

    route('PUT', '/api/admin/users/{id}/block', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleToggleUserBlock((int)$params['id']);
    });

    route('POST', '/api/admin/users/{id}/change-password', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminChangeUserPassword((int)$params['id']);
    });

    route('DELETE', '/api/admin/users/{id}', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleDeleteUser((int)$params['id']);
    });

    // ─── Admin: Companies ───
    route('GET', '/api/admin/companies', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminCompanies();
    });

    route('POST', '/api/admin/companies', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleUpsertCompany();
    });

    route('DELETE', '/api/admin/companies/{id}', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleDeleteCompany((int)$params['id']);
    });

    // ─── Admin: Categories ───
    route('GET', '/api/admin/categories/jobs', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminJobCategories();
    });

    route('POST', '/api/admin/categories/jobs', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleUpsertJobCategory();
    });

    route('DELETE', '/api/admin/categories/jobs/{id}', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleDeleteJobCategory((int)$params['id']);
    });

    route('GET', '/api/admin/categories/articles', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminArticleCategories();
    });

    route('POST', '/api/admin/categories/articles', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleUpsertArticleCategory();
    });

    route('DELETE', '/api/admin/categories/articles/{id}', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleDeleteArticleCategory((int)$params['id']);
    });

    // ─── Admin: Settings ───
    route('GET', '/api/admin/settings', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleGetSettings();
    });

    route('POST', '/api/admin/settings', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleSaveSettings();
    });

    // ─── Admin: Upload ───
    route('POST', '/api/admin/upload', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminUpload();
    });

    // ─── Admin: Applications ───
    route('GET', '/api/admin/applications', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminApplications();
    });

    route('PUT', '/api/admin/applications/{id}/status', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleUpdateApplicationStatus((int)$params['id']);
    });

    // ─── Admin: Subscriptions ───
    route('GET', '/api/admin/subscriptions', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminSubscriptions();
    });

    // ─── Admin: Contact Submissions ───
    route('GET', '/api/admin/contact-submissions', function () {
        require_once __DIR__ . '/routes/admin.php';
        handleAdminContactSubmissions();
    });

    route('PUT', '/api/admin/contact-submissions/{id}/resolve', function ($params) {
        require_once __DIR__ . '/routes/admin.php';
        handleResolveContactSubmission((int)$params['id']);
    });

    // ─── Contact Routes ───
    route('POST', '/api/contact/subscribe', function () {
        require_once __DIR__ . '/routes/contact.php';
        handleSubscribe();
    });

    route('POST', '/api/contact/submit', function () {
        require_once __DIR__ . '/routes/contact.php';
        handleContactSubmit();
    });

    // ─── Worker Profiles Route ───
    route('GET', '/api/profiles/workers', function () {
        require_once __DIR__ . '/routes/profile.php';
        handleListWorkers();
    });

    // ─── Setup Route (run full database setup + migrations) ───
    route('GET', '/api/setup', function () {
        require_once __DIR__ . '/setup.php';
        exit;
    });

    // ─── Seed Articles Route ───
    route('GET', '/api/seed-articles', function () {
        require_once __DIR__ . '/seed-articles.php';
        seedArticles();
        echo "\nDone!\n";
        exit;
    });

    // ─── Sitemap Route ───
    route('GET', '/sitemap.xml', function () {
        $db = getDb();

        header('Content-Type: application/xml; charset=utf-8');

        $urls = [];

        // Static pages
        $staticPages = ['/', '/jobs', '/blog', '/about', '/contact', '/privacy', '/terms', '/login'];
        $now = date('Y-m-d');
        foreach ($staticPages as $page) {
            $urls[] = ['loc' => 'https://qureshijobhunter.online' . $page, 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => $page === '/' ? '1.0' : '0.8'];
        }

        // Country job pages
        $countries = ['saudi-arabia', 'uae', 'dubai', 'qatar', 'kuwait', 'oman', 'bahrain', 'iraq', 'jordan', 'lebanon', 'egypt', 'turkey'];
        foreach ($countries as $c) {
            $urls[] = ['loc' => "https://qureshijobhunter.online/jobs/country/$c", 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.7'];
        }

        // Job pages
        try {
            $stmt = $db->query("SELECT slug, updatedAt FROM jobs WHERE status = 'active' ORDER BY updatedAt DESC");
            while ($row = $stmt->fetch()) {
                $urls[] = [
                    'loc' => 'https://qureshijobhunter.online/jobs/' . urlencode($row['slug']),
                    'lastmod' => date('Y-m-d', strtotime($row['updatedAt'] ?: $now)),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                ];
            }
        } catch (Exception $e) {}

        // Company pages
        try {
            $stmt = $db->query("SELECT slug, updatedAt FROM companies ORDER BY updatedAt DESC");
            while ($row = $stmt->fetch()) {
                $urls[] = [
                    'loc' => 'https://qureshijobhunter.online/jobs?company=' . urlencode($row['slug']),
                    'lastmod' => date('Y-m-d', strtotime($row['updatedAt'] ?: $now)),
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                ];
            }
        } catch (Exception $e) {}

        // Blog/article pages
        try {
            $stmt = $db->query("SELECT slug, publishedAt FROM articles WHERE status = 'published' ORDER BY publishedAt DESC");
            while ($row = $stmt->fetch()) {
                $urls[] = [
                    'loc' => 'https://qureshijobhunter.online/blog/' . urlencode($row['slug']),
                    'lastmod' => date('Y-m-d', strtotime($row['publishedAt'] ?: $now)),
                    'changefreq' => 'monthly',
                    'priority' => '0.5',
                ];
            }
        } catch (Exception $e) {}

        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            echo '<url>';
            echo '<loc>' . htmlspecialchars($u['loc']) . '</loc>';
            echo '<lastmod>' . $u['lastmod'] . '</lastmod>';
            echo '<changefreq>' . $u['changefreq'] . '</changefreq>';
            echo '<priority>' . $u['priority'] . '</priority>';
            echo '</url>';
        }
        echo '</urlset>';
        exit;
    });

    // 404 for unmatched API routes
    if (str_starts_with($uri, '/api/')) {
        jsonError('Not Found', 404);
    }

    // For non-API routes, serve the frontend
    return false;

} catch (Exception $e) {
    jsonError($e->getMessage(), 500);
}
