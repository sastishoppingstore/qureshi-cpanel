<?php

function handleListArticles(): void {
    $query = getQueryParams();
    $page = max(1, (int)($query['page'] ?? 1));
    $limit = max(1, min(50, (int)($query['limit'] ?? 9)));
    $offset = ($page - 1) * $limit;

    $conditions = ["a.status = 'published'"];
    $params = [];

    if (!empty($query['search'])) {
        $s = $query['search'];
        $conditions[] = "(a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)";
        $params[] = "%$s%"; $params[] = "%$s%"; $params[] = "%$s%";
    }
    if (!empty($query['category'])) {
        $conditions[] = "ac.slug = ?";
        $params[] = $query['category'];
    }
    if (!empty($query['tag'])) {
        $conditions[] = "a.tags LIKE ?";
        $params[] = "%{$query['tag']}%";
    }
    if (!empty($query['isFeatured'])) {
        $conditions[] = "a.isFeatured = 1";
    }
    if (!empty($query['isBreaking'])) {
        $conditions[] = "a.isBreaking = 1";
    }

    $where = 'WHERE ' . implode(' AND ', $conditions);

    $db = getDb();

    $stmt = $db->prepare("SELECT COUNT(*) as count FROM articles a LEFT JOIN articleCategories ac ON a.categoryId = ac.id $where");
    $stmt->execute($params);
    $total = (int)$stmt->fetch()['count'];

    $sql = "SELECT a.id, a.title, a.slug, a.excerpt, a.featuredImage, a.status, a.tags,
                   a.isFeatured, a.isBreaking, a.views, a.shares, a.readTime,
                   a.authorName, a.authorRole, a.authorAvatar, a.publishedAt, a.createdAt,
                   ac.id as catId, ac.name as catName, ac.slug as catSlug
            FROM articles a
            LEFT JOIN articleCategories ac ON a.categoryId = ac.id
            $where
            ORDER BY a.isBreaking DESC, a.createdAt DESC
            LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $articles = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'excerpt' => $r['excerpt'],
        'featuredImage' => $r['featuredImage'],
        'status' => $r['status'],
        'tags' => $r['tags'] ? json_decode($r['tags']) : [],
        'isFeatured' => (bool)$r['isFeatured'],
        'isBreaking' => (bool)$r['isBreaking'],
        'views' => (int)$r['views'],
        'shares' => (int)$r['shares'],
        'readTime' => (int)$r['readTime'],
        'authorName' => $r['authorName'],
        'authorRole' => $r['authorRole'],
        'authorAvatar' => $r['authorAvatar'],
        'publishedAt' => $r['publishedAt'],
        'createdAt' => $r['createdAt'],
        'category' => $r['catId'] ? [
            'id' => (int)$r['catId'],
            'name' => $r['catName'],
            'slug' => $r['catSlug'],
        ] : null,
    ], $rows);

    jsonResponse([
        'articles' => $articles,
        'total' => $total,
        'page' => $page,
        'totalPages' => max(1, (int)ceil($total / $limit)),
    ]);
}

function handleArticleBySlug(string $slug): void {
    $db = getDb();
    $sql = "SELECT a.*, ac.id as catId, ac.name as catName, ac.slug as catSlug
            FROM articles a
            LEFT JOIN articleCategories ac ON a.categoryId = ac.id
            WHERE a.slug = ? LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([$slug]);
    $r = $stmt->fetch();

    if (!$r) {
        jsonResponse(null);
        return;
    }

    $stmt = $db->prepare("UPDATE articles SET views = views + 1 WHERE id = ?");
    $stmt->execute([$r['id']]);

    jsonResponse([
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'excerpt' => $r['excerpt'],
        'content' => $r['content'],
        'featuredImage' => $r['featuredImage'],
        'status' => $r['status'],
        'tags' => $r['tags'] ? json_decode($r['tags']) : [],
        'metaTitle' => $r['metaTitle'],
        'metaDescription' => $r['metaDescription'],
        'focusKeyword' => $r['focusKeyword'],
        'isFeatured' => (bool)$r['isFeatured'],
        'isBreaking' => (bool)$r['isBreaking'],
        'views' => (int)$r['views'],
        'shares' => (int)$r['shares'],
        'readTime' => (int)$r['readTime'],
        'authorName' => $r['authorName'],
        'authorRole' => $r['authorRole'],
        'authorAvatar' => $r['authorAvatar'],
        'publishedAt' => $r['publishedAt'],
        'createdAt' => $r['createdAt'],
        'updatedAt' => $r['updatedAt'],
        'category' => $r['catId'] ? [
            'id' => (int)$r['catId'],
            'name' => $r['catName'],
            'slug' => $r['catSlug'],
        ] : null,
    ]);
}

function handleFeaturedArticles(): void {
    $db = getDb();
    $sql = "SELECT a.id, a.title, a.slug, a.excerpt, a.featuredImage, a.isBreaking, a.views, a.readTime,
                   a.authorName, a.authorAvatar, a.publishedAt,
                   ac.id as catId, ac.name as catName, ac.slug as catSlug
            FROM articles a
            LEFT JOIN articleCategories ac ON a.categoryId = ac.id
            WHERE a.isFeatured = 1 AND a.status = 'published'
            ORDER BY a.createdAt DESC LIMIT 6";
    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'excerpt' => $r['excerpt'],
        'featuredImage' => $r['featuredImage'],
        'isBreaking' => (bool)$r['isBreaking'],
        'views' => (int)$r['views'],
        'readTime' => (int)$r['readTime'],
        'authorName' => $r['authorName'],
        'authorAvatar' => $r['authorAvatar'],
        'publishedAt' => $r['publishedAt'],
        'category' => $r['catId'] ? [
            'id' => (int)$r['catId'],
            'name' => $r['catName'],
            'slug' => $r['catSlug'],
        ] : null,
    ], $rows));
}

function handleBreakingArticles(): void {
    $db = getDb();
    $sql = "SELECT a.id, a.title, a.slug, a.excerpt, a.isBreaking, a.views, a.publishedAt,
                   ac.id as catId, ac.name as catName, ac.slug as catSlug
            FROM articles a
            LEFT JOIN articleCategories ac ON a.categoryId = ac.id
            WHERE a.isBreaking = 1 AND a.status = 'published'
            ORDER BY a.createdAt DESC LIMIT 3";
    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'excerpt' => $r['excerpt'],
        'isBreaking' => (bool)$r['isBreaking'],
        'views' => (int)$r['views'],
        'publishedAt' => $r['publishedAt'],
        'category' => $r['catId'] ? [
            'id' => (int)$r['catId'],
            'name' => $r['catName'],
            'slug' => $r['catSlug'],
        ] : null,
    ], $rows));
}

function handleTrendingArticles(): void {
    $db = getDb();
    $sql = "SELECT a.id, a.title, a.slug, a.excerpt, a.featuredImage, a.views, a.readTime,
                   a.authorName, a.publishedAt,
                   ac.id as catId, ac.name as catName, ac.slug as catSlug
            FROM articles a
            LEFT JOIN articleCategories ac ON a.categoryId = ac.id
            WHERE a.status = 'published'
            ORDER BY a.views DESC LIMIT 5";
    $stmt = $db->query($sql);
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'slug' => $r['slug'],
        'excerpt' => $r['excerpt'],
        'featuredImage' => $r['featuredImage'],
        'views' => (int)$r['views'],
        'readTime' => (int)$r['readTime'],
        'authorName' => $r['authorName'],
        'publishedAt' => $r['publishedAt'],
        'category' => $r['catId'] ? [
            'id' => (int)$r['catId'],
            'name' => $r['catName'],
            'slug' => $r['catSlug'],
        ] : null,
    ], $rows));
}

function handleArticleCategories(): void {
    $db = getDb();
    $stmt = $db->query("SELECT * FROM articleCategories ORDER BY articleCount DESC");
    $rows = $stmt->fetchAll();

    jsonResponse(array_map(fn($r) => [
        'id' => (int)$r['id'],
        'name' => $r['name'],
        'slug' => $r['slug'],
        'description' => $r['description'],
        'icon' => $r['icon'],
        'articleCount' => (int)$r['articleCount'],
    ], $rows));
}
