<?php
/** VELTREX — generate sitemap.xml from public routes + DB content. CLI or web (admins). */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';

$base = rtrim((string) vtx_config('app.url', 'http://localhost'), '/');

$static = [
    '', '/about.php', '/teams.php', '/players.php', '/creators.php', '/staff.php',
    '/achievements.php', '/tournaments.php', '/news.php', '/partners.php', '/gallery.php',
    '/recruitment.php', '/contact.php', '/privacy.php', '/terms.php',
    '/store/index.php', '/creators.php#apply', '/recruitment.php#apply',
    '/store/cart.php', '/store/track.php',
];
// strip fragments from sitemap (fragments aren't indexable)
$static = array_map(fn($u) => preg_replace('/#.*$/', '', $u), $static);

$urls = [];
foreach ($static as $path) {
    $urls[] = ['loc' => $base . ($path === '' ? '/' : $path), 'changefreq' => 'weekly', 'priority' => in_array($path, ['', '/about.php'], true) ? '1.0' : '0.7'];
}

function add_from(string $sql, string $route, string $priority = '0.6'): array {
    global $base; $out = [];
    try {
        foreach (VeltrexDatabase::fetchAll($sql) as $row) {
            $out[] = ['loc' => $base . $route . urlencode($row['slug']), 'lastmod' => isset($row['updated_at']) ? date('c', strtotime($row['updated_at'])) : null, 'changefreq' => 'weekly', 'priority' => $priority];
        }
    } catch (Throwable $e) {}
    return $out;
}

$urls = array_merge($urls,
    add_from("SELECT slug, updated_at FROM teams WHERE is_active=1", '/team.php?slug=', '0.7'),
    add_from("SELECT slug, updated_at FROM players WHERE status='active'", '/player.php?slug=', '0.6'),
    add_from("SELECT slug, updated_at FROM creators WHERE status='active'", '/creator.php?slug=', '0.6'),
    add_from("SELECT slug, updated_at FROM news WHERE status='published'", '/news-article.php?slug=', '0.7'),
    add_from("SELECT slug, updated_at FROM products WHERE status='active'", '/store/product.php?slug=', '0.7')
);

$xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
foreach ($urls as $u) {
    $xml .= "  <url><loc>" . htmlspecialchars($u['loc'], ENT_XML1) . "</loc>";
    if (!empty($u['lastmod'])) $xml .= "<lastmod>" . $u['lastmod'] . "</lastmod>";
    $xml .= "<changefreq>" . ($u['changefreq'] ?? 'weekly') . "</changefreq><priority>" . ($u['priority'] ?? '0.6') . "</priority></url>\n";
}
$xml .= "</urlset>\n";

$outFile = dirname(__DIR__) . '/sitemap.xml';
file_put_contents($outFile, $xml);
echo "Wrote {$outFile} with " . count($urls) . " URLs\n";
