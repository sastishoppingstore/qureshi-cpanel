<?php

function handleListCompanies(): void {
    $query = getQueryParams();
    $page = max(1, (int)($query['page'] ?? 1));
    $limit = max(1, min(50, (int)($query['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;

    $conditions = [];
    $params = [];

    if (!empty($query['search'])) {
        $s = $query['search'];
        $conditions[] = "(c.name LIKE ? OR c.description LIKE ?)";
        $params[] = "%$s%";
        $params[] = "%$s%";
    }
    if (!empty($query['industry'])) {
        $conditions[] = "c.industry = ?";
        $params[] = $query['industry'];
    }
    if (!empty($query['country'])) {
        $conditions[] = "c.country LIKE ?";
        $params[] = "%{$query['country']}%";
    }
    if (!empty($query['isFeatured'])) {
        $conditions[] = "c.isFeatured = 1";
    }

    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $db = getDb();

    $stmt = $db->prepare("SELECT COUNT(*) as count FROM companies c $where");
    $stmt->execute($params);
    $total = (int)$stmt->fetch()['count'];

    $sql = "SELECT * FROM companies c $where ORDER BY c.isFeatured DESC, c.rating DESC LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $companies = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'name' => $r['name'],
        'slug' => $r['slug'],
        'logo' => $r['logo'],
        'coverImage' => $r['coverImage'],
        'description' => $r['description'],
        'industry' => $r['industry'],
        'size' => $r['size'],
        'headquarters' => $r['headquarters'],
        'country' => $r['country'],
        'city' => $r['city'],
        'isVerified' => (bool)$r['isVerified'],
        'isFeatured' => (bool)$r['isFeatured'],
        'rating' => $r['rating'] ? (float)$r['rating'] : null,
        'reviewCount' => (int)$r['reviewCount'],
        'website' => $r['website'],
        'createdAt' => $r['createdAt'],
    ], $rows);

    jsonResponse([
        'companies' => $companies,
        'total' => $total,
        'page' => $page,
        'totalPages' => max(1, (int)ceil($total / $limit)),
    ]);
}

function handleCompanyBySlug(string $slug): void {
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM companies WHERE slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    $company = $stmt->fetch();

    if (!$company) {
        jsonResponse(null);
        return;
    }

    $stmt = $db->prepare("SELECT id, title, slug, jobType, experienceLevel, salaryMin, salaryMax, salaryCurrency, location, hasVisaSponsorship, isRemote, createdAt FROM jobs WHERE companyId = ? AND status = 'active' ORDER BY createdAt DESC");
    $stmt->execute([$company['id']]);
    $jobs = $stmt->fetchAll();

    jsonResponse([
        'id' => (int)$company['id'],
        'name' => $company['name'],
        'slug' => $company['slug'],
        'logo' => $company['logo'],
        'coverImage' => $company['coverImage'],
        'description' => $company['description'],
        'industry' => $company['industry'],
        'size' => $company['size'],
        'headquarters' => $company['headquarters'],
        'country' => $company['country'],
        'city' => $company['city'],
        'isVerified' => (bool)$company['isVerified'],
        'isFeatured' => (bool)$company['isFeatured'],
        'rating' => $company['rating'] ? (float)$company['rating'] : null,
        'reviewCount' => (int)$company['reviewCount'],
        'website' => $company['website'],
        'createdAt' => $company['createdAt'],
        'jobs' => array_map(fn($j) => [
            'id' => (int)$j['id'],
            'title' => $j['title'],
            'slug' => $j['slug'],
            'jobType' => $j['jobType'],
            'experienceLevel' => $j['experienceLevel'],
            'salaryMin' => $j['salaryMin'] ? (float)$j['salaryMin'] : null,
            'salaryMax' => $j['salaryMax'] ? (float)$j['salaryMax'] : null,
            'salaryCurrency' => $j['salaryCurrency'],
            'location' => $j['location'],
            'hasVisaSponsorship' => (bool)$j['hasVisaSponsorship'],
            'isRemote' => (bool)$j['isRemote'],
            'createdAt' => $j['createdAt'],
        ], $jobs),
    ]);
}

function handleFeaturedCompanies(): void {
    $db = getDb();
    $stmt = $db->query("SELECT id, name, slug, logo, industry, isVerified, rating, reviewCount FROM companies WHERE isFeatured = 1 ORDER BY rating DESC LIMIT 24");
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'name' => $r['name'],
        'slug' => $r['slug'],
        'logo' => $r['logo'],
        'industry' => $r['industry'],
        'isVerified' => (bool)$r['isVerified'],
        'rating' => $r['rating'] ? (float)$r['rating'] : null,
        'reviewCount' => (int)$r['reviewCount'],
    ], $rows));
}
