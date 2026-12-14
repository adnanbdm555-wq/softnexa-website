<?php
/* ============================================================
   SoftNexa Solutions — Dynamic XML Sitemap for Daily SEO Blog
   Served at: https://softnexasolution.com/blog-sitemap.xml
   ============================================================ */
require_once __DIR__ . '/config.php';
if (!defined('SOFTNEXA_BLOG_INCLUDED')) define('SOFTNEXA_BLOG_INCLUDED', true);
require_once __DIR__ . '/cron_auto_blog.php';

init_blog_tables();

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=600');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$today = date('Y-m-d');
echo "  <url>\n";
echo "    <loc>https://softnexasolution.com/blog</loc>\n";
echo "    <lastmod>{$today}</lastmod>\n";
echo "    <changefreq>daily</changefreq>\n";
echo "    <priority>0.92</priority>\n";
echo "  </url>\n";

try {
    $st = db()->query("SELECT slug, DATE(published_at) AS pub_date FROM blog_posts WHERE status = 'published' ORDER BY published_at DESC LIMIT 500");
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $loc = 'https://softnexasolution.com/blog/' . rawurlencode($r['slug']);
        $lm  = !empty($r['pub_date']) ? $r['pub_date'] : $today;
        echo "  <url>\n";
        echo "    <loc>{$loc}</loc>\n";
        echo "    <lastmod>{$lm}</lastmod>\n";
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <priority>0.85</priority>\n";
        echo "  </url>\n";
    }
} catch (Exception $e) {}

echo "</urlset>\n";
