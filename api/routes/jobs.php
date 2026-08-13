<?php

function getJobFilters(array $query): array {
    $conditions = ["(j.status = 'active' OR j.is_active = 1)"];
    $params = [];

    if (!empty($query['search'])) {
        $s = $query['search'];
        $conditions[] = "(j.title LIKE ? OR j.description LIKE ? OR j.skillsRequired LIKE ? OR c.name LIKE ? OR j.company_name LIKE ? OR j.location LIKE ? OR j.country LIKE ? OR j.city LIKE ?)";
        $like = "%$s%";
        for ($i = 0; $i < 8; $i++) $params[] = $like;
    }
    if (!empty($query['category'])) {
        $conditions[] = "j.categoryId = ?";
        $params[] = (int)$query['category'];
    }
    if (!empty($query['country'])) {
        $conditions[] = "j.country LIKE ?";
        $params[] = "%{$query['country']}%";
    }
    if (!empty($query['city'])) {
        $conditions[] = "j.city LIKE ?";
        $params[] = "%{$query['city']}%";
    }
    if (!empty($query['companySlug'])) {
        $conditions[] = "c.slug = ?";
        $params[] = $query['companySlug'];
    }
    if (!empty($query['jobType'])) {
        $conditions[] = "j.jobType = ?";
        $params[] = $query['jobType'];
    }
    if (!empty($query['source'])) {
        if ($query['source'] === 'jooble') {
            $conditions[] = "j.job_source = 'jooble'";
        } else if ($query['source'] === 'manual') {
            $conditions[] = "j.job_source = 'manual'";
        }
    }
    if (!empty($query['experienceLevel'])) {
        $conditions[] = "j.experienceLevel = ?";
        $params[] = $query['experienceLevel'];
    }
    if (!empty($query['hasVisaSponsorship']) && $query['hasVisaSponsorship'] !== 'false') {
        $conditions[] = "j.hasVisaSponsorship = 1";
    }
    if (!empty($query['isRemote']) && $query['isRemote'] !== 'false') {
        $conditions[] = "j.isRemote = 1";
    }
    if (!empty($query['salaryMin'])) {
        $conditions[] = "(j.salaryMin >= ? OR j.salary LIKE ?)";
        $params[] = (float)$query['salaryMin'];
        $params[] = "%{$query['salaryMin']}%";
    }

    return [$conditions, $params];
}

function handleListJobs(): void {
    $query = getQueryParams();
    $page = max(1, (int)($query['page'] ?? 1));
    $limit = max(1, min(50, (int)($query['limit'] ?? 12)));
    $offset = ($page - 1) * $limit;

    [$conditions, $params] = getJobFilters($query);
    $where = implode(' AND ', $conditions);

    $sortBy = $query['sortBy'] ?? 'newest';
    $order = match($sortBy) {
        'salary-high' => 'CAST(j.salaryMax AS DECIMAL) DESC',
        'salary-low' => 'CAST(j.salaryMin AS DECIMAL) ASC',
        'views' => 'j.views DESC',
        default => 'j.createdAt DESC',
    };

    $db = getDb();

    $countSql = "SELECT COUNT(*) as count FROM jobs j LEFT JOIN companies c ON j.companyId = c.id WHERE $where";
    $stmt = $db->prepare($countSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetch()['count'];

    $authUser = getAuthUser();
    $userId = $authUser ? (int)$authUser['id'] : 0;

    $sql = "SELECT j.id, j.title, j.slug, j.description, j.jobType, j.experienceLevel,
                   j.salaryMin, j.salaryMax, j.salaryCurrency, j.salaryPeriod, j.salary,
                   j.location, j.country, j.city, j.hasVisaSponsorship, j.isRemote,
                   j.skillsRequired, j.isFeatured, j.isUrgent, j.image, j.helpline, j.whatsapp,
                   j.external_id, j.source_url, j.fetched_at, j.is_active, j.job_source, j.company_name, j.posted_date,
                   j.views, j.applications,
                   j.status, j.createdAt,
                   c.id as companyId, c.name as companyName, c.slug as companySlug,
                   c.logo as companyLogo, c.isVerified as companyIsVerified,
                   jc.id as catId, jc.name as catName, jc.slug as catSlug,
                   " . ($userId ? "(SELECT COUNT(*) FROM savedJobs WHERE userId = ? AND jobId = j.id LIMIT 1) as isSaved" : "0 as isSaved") . "
            FROM jobs j
            LEFT JOIN companies c ON j.companyId = c.id
            LEFT JOIN jobCategories jc ON j.categoryId = jc.id
            WHERE $where
            ORDER BY $order
            LIMIT $limit OFFSET $offset";

    $stmt = $db->prepare($sql);
    $params = $userId ? array_merge([$userId], $params) : $params;
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $jobs = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'description' => $r['description'],
        'jobType' => $r['jobType'],
        'experienceLevel' => $r['experienceLevel'],
        'salaryMin' => $r['salaryMin'] ? (float)$r['salaryMin'] : null,
        'salaryMax' => $r['salaryMax'] ? (float)$r['salaryMax'] : null,
        'salaryCurrency' => $r['salaryCurrency'],
        'salaryPeriod' => $r['salaryPeriod'],
        'salary' => $r['salary'] ?: ($r['salaryMin'] ? ($r['salaryCurrency'] . ' ' . number_format((float)$r['salaryMin']) . ($r['salaryMax'] ? ' - ' . number_format((float)$r['salaryMax']) : '')) : 'Competitive'),
        'location' => $r['location'],
        'country' => $r['country'] ?: 'Gulf Region',
        'city' => $r['city'],
        'hasVisaSponsorship' => (bool)$r['hasVisaSponsorship'],
        'isRemote' => (bool)$r['isRemote'],
        'skillsRequired' => $r['skillsRequired'] ? json_decode($r['skillsRequired']) : [],
        'isFeatured' => (bool)$r['isFeatured'],
        'isUrgent' => (bool)$r['isUrgent'],
        'isSaved' => (bool)$r['isSaved'],
        'externalId' => $r['external_id'],
        'sourceUrl' => $r['source_url'],
        'fetchedAt' => $r['fetched_at'],
        'isActive' => (bool)$r['is_active'],
        'jobSource' => $r['job_source'] ?: 'manual',
        'companyName' => $r['company_name'] ?: ($r['companyName'] ?: 'Gulf Employer'),
        'postedDate' => $r['posted_date'] ?: date('Y-m-d', strtotime($r['createdAt'])),
        'image' => $r['image'] ?? '',
        'helpline' => $r['helpline'] ?? '',
        'whatsapp' => $r['whatsapp'] ?? '',
        'views' => (int)$r['views'],
        'applications' => (int)$r['applications'],
        'status' => $r['status'],
        'createdAt' => $r['createdAt'],
        'company' => $r['companyId'] ? [
            'id' => (int)$r['companyId'],
            'name' => $r['companyName'],
            'slug' => $r['companySlug'],
            'logo' => $r['companyLogo'],
            'isVerified' => (bool)$r['companyIsVerified'],
        ] : [
            'name' => $r['company_name'] ?: 'Gulf Employer',
            'logo' => null,
            'isVerified' => false,
        ],
        'category' => $r['catId'] ? [
            'id' => (int)$r['catId'],
            'name' => $r['catName'],
            'slug' => $r['catSlug'],
        ] : null,
    ], $rows);

    jsonResponse([
        'jobs' => $jobs,
        'total' => $total,
        'page' => $page,
        'totalPages' => max(1, (int)ceil($total / $limit)),
    ]);
}

function handleGetJobByIdOrSlug(string $identifier): void {
    $db = getDb();
    
    if (is_numeric($identifier)) {
        $sql = "SELECT j.*, c.id as companyId, c.name as companyName, c.slug as companySlug,
                       c.logo as companyLogo, c.description as companyDescription,
                       c.website as companyWebsite, c.industry as companyIndustry,
                       c.size as companySize, c.headquarters as companyHeadquarters,
                       c.country as companyCountry, c.city as companyCity,
                       c.isVerified as companyIsVerified, c.rating as companyRating,
                       c.reviewCount as companyReviewCount,
                       jc.id as catId, jc.name as catName, jc.slug as catSlug
                FROM jobs j
                LEFT JOIN companies c ON j.companyId = c.id
                LEFT JOIN jobCategories jc ON j.categoryId = jc.id
                WHERE j.id = ? LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([(int)$identifier]);
    } else {
        $sql = "SELECT j.*, c.id as companyId, c.name as companyName, c.slug as companySlug,
                       c.logo as companyLogo, c.description as companyDescription,
                       c.website as companyWebsite, c.industry as companyIndustry,
                       c.size as companySize, c.headquarters as companyHeadquarters,
                       c.country as companyCountry, c.city as companyCity,
                       c.isVerified as companyIsVerified, c.rating as companyRating,
                       c.reviewCount as companyReviewCount,
                       jc.id as catId, jc.name as catName, jc.slug as catSlug
                FROM jobs j
                LEFT JOIN companies c ON j.companyId = c.id
                LEFT JOIN jobCategories jc ON j.categoryId = jc.id
                WHERE j.slug = ? LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute([$identifier]);
    }
    
    $r = $stmt->fetch();

    if (!$r) {
        jsonError('Job not found', 404);
        return;
    }

    $db->prepare("UPDATE jobs SET views = views + 1 WHERE id = ?")->execute([$r['id']]);

    $authUser = getAuthUser();
    $jobIsSaved = false;
    if ($authUser) {
        $check = $db->prepare("SELECT id FROM savedJobs WHERE userId = ? AND jobId = ? LIMIT 1");
        $check->execute([(int)$authUser['id'], $r['id']]);
        $jobIsSaved = (bool)$check->fetch();
    }

    jsonResponse([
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
        'salary' => $r['salary'] ?: ($r['salaryMin'] ? ($r['salaryCurrency'] . ' ' . number_format((float)$r['salaryMin']) . ($r['salaryMax'] ? ' - ' . number_format((float)$r['salaryMax']) : '')) : 'Competitive'),
        'location' => $r['location'],
        'country' => $r['country'] ?: 'Gulf Region',
        'city' => $r['city'],
        'hasVisaSponsorship' => (bool)$r['hasVisaSponsorship'],
        'isRemote' => (bool)$r['isRemote'],
        'skillsRequired' => $r['skillsRequired'] ? json_decode($r['skillsRequired']) : [],
        'educationRequired' => $r['educationRequired'],
        'positions' => (int)$r['positions'],
        'isFeatured' => (bool)$r['isFeatured'],
        'isUrgent' => (bool)$r['isUrgent'],
        'isSaved' => $jobIsSaved,
        'externalId' => $r['external_id'],
        'sourceUrl' => $r['source_url'],
        'fetchedAt' => $r['fetched_at'],
        'isActive' => (bool)$r['is_active'],
        'jobSource' => $r['job_source'] ?: 'manual',
        'companyName' => $r['company_name'] ?: ($r['companyName'] ?: 'Gulf Employer'),
        'postedDate' => $r['posted_date'] ?: date('Y-m-d', strtotime($r['createdAt'])),
        'image' => $r['image'] ?? '',
        'helpline' => $r['helpline'] ?? '',
        'whatsapp' => $r['whatsapp'] ?? '',
        'views' => (int)$r['views'],
        'applications' => (int)$r['applications'],
        'createdAt' => $r['createdAt'],
        'expiresAt' => $r['expiresAt'],
        'company' => $r['companyId'] ? [
            'id' => (int)$r['companyId'],
            'name' => $r['companyName'],
            'slug' => $r['companySlug'],
            'logo' => $r['companyLogo'],
            'description' => $r['companyDescription'],
            'website' => $r['companyWebsite'],
            'industry' => $r['companyIndustry'],
            'size' => $r['companySize'],
            'headquarters' => $r['companyHeadquarters'],
            'country' => $r['companyCountry'],
            'city' => $r['companyCity'],
            'isVerified' => (bool)$r['companyIsVerified'],
            'rating' => $r['companyRating'] ? (float)$r['companyRating'] : null,
            'reviewCount' => (int)$r['companyReviewCount'],
        ] : [
            'name' => $r['company_name'] ?: 'Gulf Employer',
            'logo' => null,
            'isVerified' => false,
        ],
        'category' => $r['catId'] ? [
            'id' => (int)$r['catId'],
            'name' => $r['catName'],
            'slug' => $r['catSlug'],
        ] : null,
    ]);
}

function handleSaveJob(?int $jobIdParam = null): void {
    $user = requireAuth();
    $input = getJsonInput();
    $jobId = $jobIdParam ?: (int)($input['jobId'] ?? $input['job_id'] ?? 0);

    if (!$jobId) {
        jsonError('Job ID is required');
    }

    $db = getDb();
    
    // Check if already saved in savedJobs or saved_jobs
    $chk = $db->prepare("SELECT id FROM savedJobs WHERE userId = ? AND jobId = ? LIMIT 1");
    $chk->execute([$user['id'], $jobId]);
    if ($chk->fetch()) {
        jsonResponse(['message' => 'Job already saved', 'saved' => true]);
        return;
    }

    $stmt = $db->prepare("INSERT INTO savedJobs (userId, jobId, createdAt) VALUES (?, ?, NOW())");
    $stmt->execute([$user['id'], $jobId]);

    // Also sync saved_jobs table if present
    try {
        $db->prepare("INSERT IGNORE INTO saved_jobs (user_id, job_id, saved_at) VALUES (?, ?, NOW())")->execute([$user['id'], $jobId]);
    } catch (Exception $e) {}

    jsonResponse(['message' => 'Job saved successfully', 'saved' => true]);
}

function handleGetSavedJobs(): void {
    $user = requireAuth();
    $db = getDb();

    $sql = "SELECT j.*, c.name as companyName, c.logo as companyLogo
            FROM savedJobs sj
            JOIN jobs j ON sj.jobId = j.id
            LEFT JOIN companies c ON j.companyId = c.id
            WHERE sj.userId = ?
            ORDER BY sj.createdAt DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute([$user['id']]);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'description' => $r['description'],
        'jobType' => $r['jobType'],
        'salary' => $r['salary'] ?: ($r['salaryMin'] ? ($r['salaryCurrency'] . ' ' . number_format((float)$r['salaryMin'])) : 'Competitive'),
        'location' => $r['location'],
        'country' => $r['country'],
        'city' => $r['city'],
        'companyName' => $r['company_name'] ?: ($r['companyName'] ?: 'Gulf Employer'),
        'sourceUrl' => $r['source_url'],
        'jobSource' => $r['job_source'] ?: 'manual',
        'createdAt' => $r['createdAt'],
    ], $rows));
}

function handleCreateUserJob(): void {
    $user = requireAuth();
    $input = getJsonInput();

    $title = trim($input['title'] ?? '');
    $description = trim($input['description'] ?? '');
    $responsibilities = trim($input['responsibilities'] ?? '');
    $benefits = trim($input['benefits'] ?? '');
    $requirements = trim($input['requirements'] ?? '');
    $companyName = trim($input['companyName'] ?? $input['company'] ?? '');
    $country = trim($input['country'] ?? 'UAE');
    $city = trim($input['city'] ?? '');
    $location = trim($input['location'] ?? ($city ? "$city, $country" : $country));
    $jobType = trim($input['jobType'] ?? 'full-time');
    $experienceLevel = trim($input['experienceLevel'] ?? 'mid');
    $salary = trim($input['salary'] ?? '');
    $salaryMin = isset($input['salaryMin']) ? (float)$input['salaryMin'] : null;
    $salaryMax = isset($input['salaryMax']) ? (float)$input['salaryMax'] : null;
    $salaryCurrency = trim($input['salaryCurrency'] ?? ($country === 'Saudi Arabia' ? 'SAR' : ($country === 'Qatar' ? 'QAR' : ($country === 'Kuwait' ? 'KWD' : ($country === 'Bahrain' ? 'BHD' : ($country === 'Oman' ? 'OMR' : 'AED'))))));
    $salaryPeriod = trim($input['salaryPeriod'] ?? 'monthly');
    $sourceUrl = trim($input['sourceUrl'] ?? $input['source_url'] ?? '');
    $categoryId = !empty($input['categoryId']) ? (int)$input['categoryId'] : null;
    $hasVisaSponsorship = !empty($input['hasVisaSponsorship']) ? 1 : 0;
    $isRemote = !empty($input['isRemote']) ? 1 : 0;
    $isUrgent = !empty($input['isUrgent']) ? 1 : 0;
    $skillsRequired = isset($input['skillsRequired']) ? json_encode($input['skillsRequired']) : '[]';
    $educationRequired = trim($input['educationRequired'] ?? '');
    $positions = (int)($input['positions'] ?? 1);
    $image = trim($input['image'] ?? '');
    $helpline = trim($input['helpline'] ?? '');
    $whatsapp = trim($input['whatsapp'] ?? '');

    if (!$title || !$description) {
        jsonError('Title and description are required');
    }

    $slugSeed = preg_replace('/[^a-z0-9]+/i', '-', strtolower($title . '-' . ($city ?: $country) . '-' . time()));
    $slug = trim($slugSeed, '-');

    $db = getDb();
    $stmt = $db->prepare("INSERT INTO jobs (
        title, slug, description, requirements, responsibilities, benefits, jobType, experienceLevel,
        salaryMin, salaryMax, salaryCurrency, salaryPeriod, salary, location, country, city,
        hasVisaSponsorship, isRemote, isUrgent, skillsRequired, educationRequired, positions,
        image, helpline, whatsapp, is_active, job_source, company_name, source_url, postedBy, categoryId,
        status, createdAt, updatedAt
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'manual', ?, ?, ?, ?, 'active', NOW(), NOW()
    )");
    $stmt->execute([
        $title, $slug, $description, $requirements, $responsibilities, $benefits, $jobType, $experienceLevel,
        $salaryMin ?: null, $salaryMax ?: null, $salaryCurrency, $salaryPeriod, $salary, $location, $country, $city,
        $hasVisaSponsorship, $isRemote, $isUrgent, $skillsRequired, $educationRequired, $positions,
        $image, $helpline, $whatsapp,
        $companyName ?: $user['name'], $sourceUrl, $user['id'], $categoryId,
    ]);

    $jobId = (int)$db->lastInsertId();

    $db->prepare("UPDATE api_usage_log SET details = CONCAT(IFNULL(details,''), ' | Manual job posted: #$jobId ($title)') WHERE month_year = ?")->execute([date('Y-m')]);

    jsonResponse([
        'id' => $jobId,
        'slug' => $slug,
        'message' => 'Job posted successfully!',
        'jobSource' => 'manual',
    ]);
}

function handleGetFilters(): void {
    $db = getDb();
    $categories = $db->query("SELECT id, name, slug, icon FROM jobCategories ORDER BY name ASC")->fetchAll();
    
    $countries = [
        ['name' => 'United Arab Emirates', 'code' => 'UAE', 'cities' => ['Dubai', 'Abu Dhabi', 'Sharjah', 'Ajman']],
        ['name' => 'Saudi Arabia', 'code' => 'Saudi Arabia', 'cities' => ['Riyadh', 'Jeddah', 'Dammam', 'Khobar']],
        ['name' => 'Qatar', 'code' => 'Qatar', 'cities' => ['Doha', 'Al Rayyan', 'Al Wakrah']],
        ['name' => 'Kuwait', 'code' => 'Kuwait', 'cities' => ['Kuwait City', 'Hawally', 'Salmiya']],
        ['name' => 'Bahrain', 'code' => 'Bahrain', 'cities' => ['Manama', 'Riffa', 'Muharraq']],
        ['name' => 'Oman', 'code' => 'Oman', 'cities' => ['Muscat', 'Salalah', 'Sohar']],
    ];

    $jobTypes = [
        ['id' => 'full-time', 'label' => 'Full Time'],
        ['id' => 'part-time', 'label' => 'Part Time'],
        ['id' => 'contract', 'label' => 'Contract'],
        ['id' => 'freelance', 'label' => 'Freelance / Remote'],
        ['id' => 'internship', 'label' => 'Internship'],
    ];

    $jobSources = [
        ['id' => 'all', 'label' => 'All Jobs'],
        ['id' => 'manual', 'label' => 'Direct Employer Posts'],
        ['id' => 'jooble', 'label' => 'Verified Jooble API Partners'],
    ];

    jsonResponse([
        'countries' => $countries,
        'categories' => $categories,
        'jobTypes' => $jobTypes,
        'jobSources' => $jobSources,
    ]);
}

function handleGetSalaryInsights(): void {
    $db = getDb();
    $sql = "SELECT country, jobType, COUNT(*) as total_jobs, 
                   AVG(NULLIF(salaryMin, 0)) as avg_min, 
                   AVG(NULLIF(salaryMax, 0)) as avg_max
            FROM jobs 
            WHERE country IS NOT NULL AND country != ''
            GROUP BY country, jobType
            ORDER BY total_jobs DESC";
    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll();

    $insights = [
        ['role' => 'IT & Software Engineer', 'country' => 'UAE', 'avgSalary' => 'AED 14,000 - 28,000 / month', 'demand' => 'Very High'],
        ['role' => 'Project Manager', 'country' => 'Saudi Arabia', 'avgSalary' => 'SAR 18,000 - 35,000 / month', 'demand' => 'High'],
        ['role' => 'Healthcare & Doctor', 'country' => 'Qatar', 'avgSalary' => 'QAR 22,000 - 45,000 / month', 'demand' => 'Very High'],
        ['role' => 'Civil Engineer', 'country' => 'Saudi Arabia', 'avgSalary' => 'SAR 12,000 - 25,000 / month', 'demand' => 'High'],
        ['role' => 'Sales & Business Dev', 'country' => 'UAE', 'avgSalary' => 'AED 10,000 - 22,000 / month', 'demand' => 'High'],
        ['role' => 'Accountant & Finance', 'country' => 'Kuwait', 'avgSalary' => 'KWD 600 - 1,400 / month', 'demand' => 'Moderate'],
        ['role' => 'Hospitality & Tourism Manager', 'country' => 'Oman', 'avgSalary' => 'OMR 800 - 1,800 / month', 'demand' => 'Moderate'],
        ['role' => 'Logistics & Supply Chain', 'country' => 'Bahrain', 'avgSalary' => 'BHD 700 - 1,500 / month', 'demand' => 'High'],
    ];

    jsonResponse([
        'insights' => $insights,
        'stats' => $rows
    ]);
}

function handleGetTopCompanies(): void {
    $db = getDb();
    $sql = "SELECT company_name as name, country, COUNT(*) as open_positions 
            FROM jobs 
            WHERE company_name IS NOT NULL AND company_name != ''
            GROUP BY company_name, country 
            ORDER BY open_positions DESC 
            LIMIT 10";
    $stmt = $db->query($sql);
    $companies = $stmt->fetchAll();

    if (empty($companies)) {
        $companies = [
            ['name' => 'Emirates Group', 'country' => 'UAE', 'open_positions' => 24],
            ['name' => 'Saudi Aramco', 'country' => 'Saudi Arabia', 'open_positions' => 18],
            ['name' => 'Qatar Airways', 'country' => 'Qatar', 'open_positions' => 15],
            ['name' => 'Alshaya Group', 'country' => 'Kuwait', 'open_positions' => 12],
            ['name' => 'Emaar Properties', 'country' => 'UAE', 'open_positions' => 11],
            ['name' => 'Majid Al Futtaim', 'country' => 'UAE', 'open_positions' => 9],
        ];
    }

    jsonResponse($companies);
}

function handleGetVisaGuides(): void {
    $guides = [
        [
            'id' => 'uae-visa',
            'country' => 'United Arab Emirates (UAE)',
            'flag' => '🇦🇪',
            'title' => 'UAE Green Visa & Employment Visa Guide',
            'summary' => 'Complete step-by-step process for obtaining work permits, residency visas, and 5-year Green Visas in Dubai and Abu Dhabi.',
            'steps' => [
                'Employer applies for MOHRE work permit quota.',
                'Medical fitness examination (Blood test & Chest X-Ray) at approved medical center.',
                'Emirates ID biometrics and application submission.',
                'Stamping of residency visa / Digital E-residency activation.'
            ],
            'keyDocuments' => ['Attested Degree Certificate', 'Valid Passport (6+ months)', 'Passport Photos', 'Clean Criminal Record']
        ],
        [
            'id' => 'saudi-iqama',
            'country' => 'Kingdom of Saudi Arabia (KSA)',
            'flag' => '🇸🇦',
            'title' => 'Saudi Arabia Work Visa & Iqama Process',
            'summary' => 'Requirements for obtaining Saudi employment visa, Qiwa platform authorization, and Iqama residency card.',
            'steps' => [
                'Employer issues Qiwa digital work contract.',
                'Submit medical check via Enjaz / Ministry of Foreign Affairs (MOFA).',
                'Fingerprinting and visa stamping at VFS TasHeel center.',
                'Arrival in Saudi Arabia and Iqama issuance within 90 days.'
            ],
            'keyDocuments' => ['Qiwa Work Contract', 'MOFA Visa Authorization', 'Medical Fitness Certificate', 'Attested Qualifications']
        ],
        [
            'id' => 'qatar-visa',
            'country' => 'State of Qatar',
            'flag' => '🇶🇦',
            'title' => 'Qatar Work Permit & Residence Visa Guide',
            'summary' => 'Guide to Metrash2 work permit approval, Qatar Visa Centers (QVC) process, and QID card.',
            'steps' => [
                'Employer initiates approval via Ministry of Administrative Development, Labour and Social Affairs.',
                'Visit QVC center in home country for biometric enrollment & medical test.',
                'Enter Qatar on employment entry visa.',
                'Finalize QID issuance and mandatory health insurance.'
            ],
            'keyDocuments' => ['QVC Appointment Slip', 'Attested Educational Certificates', 'Original Passport', 'Good Conduct Certificate']
        ],
        [
            'id' => 'kuwait-visa',
            'country' => 'State of Kuwait',
            'flag' => '🇰🇼',
            'title' => 'Kuwait Work Visa (No. 18) & Civil ID Guide',
            'summary' => 'How to obtain Private Sector Work Visa No. 18 issued by Public Authority of Manpower (PAM).',
            'steps' => [
                'PAM Work Permit approval by sponsoring company.',
                'Police Clearance Certificate (PCC) attested by Kuwait Embassy.',
                'Medical check-up at Kuwait approved medical panel.',
                'Civil ID card processing upon arrival in Kuwait.'
            ],
            'keyDocuments' => ['PAM Work Permit Copy', 'Attested PCC (Police Clearance)', 'Medical Test Certificate', 'Passport Copy']
        ],
        [
            'id' => 'bahrain-visa',
            'country' => 'Kingdom of Bahrain',
            'flag' => '🇧🇭',
            'title' => 'Bahrain LMRA Work Permit & CPR Guide',
            'summary' => 'Process for Labour Market Regulatory Authority (LMRA) work permit issuance and CPR residency card.',
            'steps' => [
                'Employer submits LMRA online application.',
                'Medical check at GAMCA approved clinic.',
                'Passport visa sticker & entry to Bahrain.',
                'Biometrics registration for CPR card at Information & eGovernment Authority.'
            ],
            'keyDocuments' => ['LMRA Approval Letter', 'GAMCA Medical Report', 'Passport Copy', 'Attested Degree']
        ],
        [
            'id' => 'oman-visa',
            'country' => 'Sultanate of Oman',
            'flag' => '🇴🇲',
            'title' => 'Oman Employment Visa & Resident Card Guide',
            'summary' => 'Ministry of Labour approval, ROP employment entry visa, and Civil Resident Card process.',
            'steps' => [
                'Labour Clearance approval from Ministry of Labour.',
                'GAMCA medical screening in home country.',
                'Royal Oman Police (ROP) entry visa issuance.',
                'Resident Card fingerprinting upon arrival.'
            ],
            'keyDocuments' => ['Ministry of Labour Clearance', 'GAMCA Fit Certificate', 'Attested Certificates', 'Passport (6+ months valid)']
        ]
    ];

    jsonResponse($guides);
}

function handleGetJoobleStatus(): void {
    $db = getDb();
    $monthYear = date('Y-m');
    $stmt = $db->prepare("SELECT * FROM api_usage_log WHERE month_year = ? LIMIT 1");
    $stmt->execute([$monthYear]);
    $log = $stmt->fetch();

    $used = $log ? (int)$log['requests_used'] : 0;
    $limit = (int)JOOBLE_MONTHLY_LIMIT;

    jsonResponse([
        'monthYear' => $monthYear,
        'requestsUsed' => $used,
        'monthlyLimit' => $limit,
        'remainingQuota' => max(0, $limit - $used),
        'lastSyncedAt' => $log['last_synced_at'] ?? null,
        'details' => $log['details'] ?? 'No sync log available yet.',
    ]);
}

function handleFeaturedJobs(): void {
    $db = getDb();
    $sql = "SELECT j.id, j.title, j.slug, j.jobType, j.experienceLevel,
                   j.salaryMin, j.salaryMax, j.salaryCurrency, j.salary, j.location, j.country,
                   j.hasVisaSponsorship, j.isRemote, j.isFeatured, j.isUrgent, j.external_id, j.source_url, j.job_source, j.company_name, j.posted_date, j.views, j.applications, j.createdAt,
                   c.id as companyId, c.name as companyName, c.slug as companySlug,
                   c.logo as companyLogo, c.isVerified as companyIsVerified
            FROM jobs j
            LEFT JOIN companies c ON j.companyId = c.id
            WHERE (j.isFeatured = 1 OR j.job_source = 'jooble') AND (j.status = 'active' OR j.is_active = 1)
            ORDER BY j.createdAt DESC LIMIT 8";
    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'jobType' => $r['jobType'],
        'experienceLevel' => $r['experienceLevel'],
        'salary' => $r['salary'] ?: ($r['salaryMin'] ? ($r['salaryCurrency'] . ' ' . number_format((float)$r['salaryMin'])) : 'Competitive'),
        'location' => $r['location'],
        'country' => $r['country'] ?: 'Gulf Region',
        'companyName' => $r['company_name'] ?: ($r['companyName'] ?: 'Gulf Employer'),
        'sourceUrl' => $r['source_url'],
        'jobSource' => $r['job_source'] ?: 'manual',
        'hasVisaSponsorship' => (bool)$r['hasVisaSponsorship'],
        'isRemote' => (bool)$r['isRemote'],
        'isFeatured' => (bool)$r['isFeatured'],
        'isUrgent' => (bool)$r['isUrgent'],
        'views' => (int)$r['views'],
        'applications' => (int)$r['applications'],
        'createdAt' => $r['createdAt'],
        'company' => $r['companyId'] ? [
            'id' => (int)$r['companyId'],
            'name' => $r['companyName'],
            'slug' => $r['companySlug'],
            'logo' => $r['companyLogo'],
            'isVerified' => (bool)$r['companyIsVerified'],
        ] : [
            'name' => $r['company_name'] ?: 'Gulf Employer',
            'logo' => null,
            'isVerified' => false
        ],
    ], $rows));
}

function handleUrgentJobs(): void {
    $db = getDb();
    $sql = "SELECT j.id, j.title, j.slug, j.jobType, j.salaryMin, j.salaryMax, j.salaryCurrency, j.salary,
                   j.location, j.country, j.hasVisaSponsorship, j.source_url, j.job_source, j.company_name, j.createdAt,
                   c.id as companyId, c.name as companyName, c.slug as companySlug, c.logo as companyLogo
            FROM jobs j
            LEFT JOIN companies c ON j.companyId = c.id
            WHERE (j.isUrgent = 1 OR j.status = 'active') AND (j.is_active = 1)
            ORDER BY j.createdAt DESC LIMIT 6";
    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'jobType' => $r['jobType'],
        'salary' => $r['salary'] ?: 'Competitive',
        'location' => $r['location'],
        'country' => $r['country'],
        'companyName' => $r['company_name'] ?: ($r['companyName'] ?: 'Gulf Employer'),
        'sourceUrl' => $r['source_url'],
        'jobSource' => $r['job_source'] ?: 'manual',
        'hasVisaSponsorship' => (bool)$r['hasVisaSponsorship'],
        'createdAt' => $r['createdAt'],
        'company' => $r['companyId'] ? [
            'id' => (int)$r['companyId'],
            'name' => $r['companyName'],
            'slug' => $r['companySlug'],
            'logo' => $r['companyLogo'],
        ] : [
            'name' => $r['company_name'] ?: 'Gulf Employer',
            'logo' => null
        ],
    ], $rows));
}

function handleJobCategories(): void {
    $db = getDb();
    $stmt = $db->query("
        SELECT jc.*, COALESCE(j.count, 0) as jobCount 
        FROM jobCategories jc 
        LEFT JOIN (
            SELECT categoryId, COUNT(*) as count 
            FROM jobs 
            WHERE status = 'active' OR is_active = 1
            GROUP BY categoryId
        ) j ON jc.id = j.categoryId 
        ORDER BY jobCount DESC
    ");
    $rows = $stmt->fetchAll();
    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'name' => $r['name'],
        'slug' => $r['slug'],
        'icon' => $r['icon'],
        'image' => $r['image'],
        'jobCount' => (int)$r['jobCount'],
    ], $rows));
}

function handleRemoveSavedJob(int $jobId): void {
    $user = requireAuth();
    $db = getDb();
    $stmt = $db->prepare("DELETE FROM savedJobs WHERE userId = ? AND jobId = ?");
    $stmt->execute([$user['id'], $jobId]);
    try {
        $db->prepare("DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?")->execute([$user['id'], $jobId]);
    } catch (Exception $e) {}
    jsonResponse(['message' => 'Job removed from saved list', 'saved' => false]);
}

function handleMyJobs(): void {
    $user = requireAuth();
    $query = getQueryParams();
    $page = max(1, (int)($query['page'] ?? 1));
    $limit = max(1, min(50, (int)($query['limit'] ?? 12)));
    $offset = ($page - 1) * $limit;

    $db = getDb();
    $countSql = "SELECT COUNT(*) as count FROM jobs WHERE postedBy = ? AND (status = 'active' OR status = 'paused')";
    $stmt = $db->prepare($countSql);
    $stmt->execute([$user['id']]);
    $total = (int)$stmt->fetch()['count'];

    $sql = "SELECT j.id, j.title, j.slug, j.description, j.jobType, j.experienceLevel,
                   j.salaryMin, j.salaryMax, j.salaryCurrency, j.salary, j.location, j.country, j.city,
                   j.hasVisaSponsorship, j.isRemote, j.isUrgent, j.external_id, j.source_url,
                   j.fetched_at, j.is_active, j.job_source, j.company_name, j.posted_date,
                   j.views, j.applications, j.status, j.createdAt,
                   c.id as companyId, c.name as companyName, c.slug as companySlug,
                   c.logo as companyLogo, c.isVerified as companyIsVerified
            FROM jobs j
            LEFT JOIN companies c ON j.companyId = c.id
            WHERE j.postedBy = ? AND (j.status = 'active' OR j.status = 'paused')
            ORDER BY j.createdAt DESC
            LIMIT $limit OFFSET $offset";

    $stmt = $db->prepare($sql);
    $stmt->execute([$user['id']]);
    $rows = $stmt->fetchAll();

    $jobs = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'description' => $r['description'],
        'jobType' => $r['jobType'],
        'experienceLevel' => $r['experienceLevel'],
        'salary' => $r['salary'] ?: ($r['salaryMin'] ? ($r['salaryCurrency'] . ' ' . number_format((float)$r['salaryMin'])) : 'Competitive'),
        'location' => $r['location'],
        'country' => $r['country'] ?: 'Gulf Region',
        'city' => $r['city'],
        'hasVisaSponsorship' => (bool)$r['hasVisaSponsorship'],
        'isRemote' => (bool)$r['isRemote'],
        'isUrgent' => (bool)$r['isUrgent'],
        'companyName' => $r['company_name'] ?: ($r['companyName'] ?: 'Gulf Employer'),
        'sourceUrl' => $r['source_url'],
        'jobSource' => $r['job_source'] ?: 'manual',
        'postedDate' => $r['posted_date'] ?: date('Y-m-d', strtotime($r['createdAt'])),
        'views' => (int)$r['views'],
        'applications' => (int)$r['applications'],
        'status' => $r['status'],
        'createdAt' => $r['createdAt'],
    ], $rows);

    jsonResponse([
        'jobs' => $jobs,
        'total' => $total,
        'page' => $page,
        'totalPages' => max(1, (int)ceil($total / $limit)),
    ]);
}

function handleSubmitApplication(?int $jobIdParam = null): void {
    $user = requireAuth();
    $input = getJsonInput();
    $jobId = $jobIdParam ?: (int)($input['jobId'] ?? $input['job_id'] ?? 0);
    $userId = (int)$user['id'];
    $resumeUrl = $input['resumeUrl'] ?? $user['resumeUrl'] ?? null;
    $coverLetter = $input['coverLetter'] ?? null;

    if (!$jobId) {
        jsonError('Job ID is required');
    }

    $db = getDb();
    $stmt = $db->prepare("INSERT INTO applications (jobId, userId, resumeUrl, coverLetter, status, createdAt, updatedAt) VALUES (?, ?, ?, ?, 'pending', NOW(), NOW())");
    $stmt->execute([$jobId, $userId, $resumeUrl, $coverLetter]);
    $id = (int)$db->lastInsertId();

    try {
        $db->prepare("INSERT IGNORE INTO job_applications (user_id, job_id, status, applied_at) VALUES (?, ?, 'applied', NOW())")->execute([$userId, $jobId]);
    } catch (Exception $e) {}

    $db->prepare("UPDATE jobs SET applications = applications + 1 WHERE id = ?")->execute([$jobId]);

    jsonResponse(['id' => $id, 'message' => 'Application submitted successfully']);
}
