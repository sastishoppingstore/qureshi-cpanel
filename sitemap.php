<?php
header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');

// Load config
if (file_exists(__DIR__ . '/api/config.php')) {
    require_once __DIR__ . '/api/config.php';
}

$base = 'https://qureshijobhunter.online';
$now = date('Y-m-d');

$urls = [];

// ─── Static Pages ───
$staticPages = [
    ['loc' => '/',         'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => '/jobs',     'priority' => '0.9', 'changefreq' => 'hourly'],
    ['loc' => '/blog',     'priority' => '0.8', 'changefreq' => 'daily'],
    ['loc' => '/about',    'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => '/contact',  'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => '/privacy',  'priority' => '0.5', 'changefreq' => 'yearly'],
    ['loc' => '/terms',    'priority' => '0.5', 'changefreq' => 'yearly'],
];

// ─── Country Landing Pages (for SEO keyword targeting) ───
$countries = [
    'UAE', 'Saudi Arabia', 'Qatar', 'Bahrain', 'Kuwait', 'Oman',
    'UK', 'Malaysia', 'Singapore', 'Libya', 'Iraq', 'Jordan',
];
foreach ($countries as $country) {
    $staticPages[] = [
        'loc' => '/jobs?country=' . urlencode($country),
        'priority' => '0.85',
        'changefreq' => 'daily',
    ];
}

// ─── Category Landing Pages ───
$categories = [
    'hse-safety', 'construction', 'electrical', 'mechanical',
    'food-hospitality', 'driving', 'engineering', 'it-tech',
    'healthcare', 'security', 'office-admin', 'teaching',
];
foreach ($categories as $cat) {
    $staticPages[] = [
        'loc' => '/jobs?category=' . urlencode($cat),
        'priority' => '0.80',
        'changefreq' => 'daily',
    ];
}

// ─── City Landing Pages ───
$cities = [
    'Dubai', 'Abu Dhabi', 'Sharjah', 'Ajman',
    'Riyadh', 'Jeddah', 'Dammam', 'Mecca', 'Medina', 'Khobar',
    'Doha', 'Manama', 'Kuwait City', 'Muscat', 'Salalah',
];
foreach ($cities as $city) {
    $staticPages[] = [
        'loc' => '/jobs?city=' . urlencode($city),
        'priority' => '0.75',
        'changefreq' => 'daily',
    ];
}

foreach ($staticPages as $page) {
    $urls[] = $page + ['lastmod' => $now];
}

// ─── Dynamic Job Pages ───
try {
    $db = getDb();
    $stmt = $db->query("SELECT slug, updatedAt FROM jobs WHERE status = 'active' ORDER BY updatedAt DESC LIMIT 5000");
    while ($row = $stmt->fetch()) {
        $urls[] = [
            'loc'        => '/jobs/' . $row['slug'],
            'lastmod'    => substr($row['updatedAt'], 0, 10),
            'priority'   => '0.9',
            'changefreq' => 'weekly',
        ];
    }
} catch (Exception $e) {}

// ─── Dynamic Blog/Article Pages ───
try {
    $db = getDb();
    $stmt = $db->query("SELECT slug, updatedAt FROM articles WHERE status = 'published' ORDER BY updatedAt DESC LIMIT 1000");
    while ($row = $stmt->fetch()) {
        $urls[] = [
            'loc'        => '/blog/' . $row['slug'],
            'lastmod'    => substr($row['updatedAt'], 0, 10),
            'priority'   => '0.7',
            'changefreq' => 'monthly',
        ];
    }
} catch (Exception $e) {}

// ─── Output XML ───
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
echo '        xmlns:xhtml="http://www.w3.org/1999/xhtml"' . "\n";
echo '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

foreach ($urls as $url) {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($base . $url['loc']) . "</loc>\n";
    echo "    <lastmod>" . ($url['lastmod'] ?? $now) . "</lastmod>\n";
    echo "    <changefreq>" . ($url['changefreq'] ?? 'weekly') . "</changefreq>\n";
    echo "    <priority>" . ($url['priority'] ?? '0.5') . "</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>';
