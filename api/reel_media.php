<?php
/* ============================================================
   SoftNexa — Persistent MP4 Video Streamer & Public Reels List API
   Serves queued Reel MP4s stored in persistent reels_storage/
   (outside public_html so Hostinger Git Deploys never wipe uploads!)
   Supports ?list=1 JSON feed for Homepage Video Showcase + HTTP 206 Byte-Range streaming.
   ============================================================ */

if (isset($_GET['list']) && $_GET['list'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=120');
    header('Access-Control-Allow-Origin: *');
    $items = [];
    try {
        require_once __DIR__ . '/config.php';
        if (!defined('SOFTNEXA_REELS_INCLUDED')) define('SOFTNEXA_REELS_INCLUDED', true);
        require_once __DIR__ . '/cron_auto_reels.php';
        init_reels_queue_table();
        $st = db()->query("SELECT id, title, video_url, caption FROM social_reels_queue ORDER BY id DESC LIMIT 30");
        $rows = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
        foreach ($rows as $r) {
            $url = trim((string)($r['video_url'] ?? ''));
            if ($url === '') continue;
            // Verify local reel_media.php?f=... files exist on disk so broken entries are skipped
            if (preg_match('/reel_media\.php\?f=([^&]+)/i', $url, $m)) {
                $fname = basename(rawurldecode($m[1]));
                $p1 = dirname(__DIR__, 2) . '/reels_storage/' . $fname;
                $p2 = dirname(__DIR__) . '/uploads/reels/' . $fname;
                if (!is_file($p1) && !is_file($p2)) continue;
                $url = '/api/reel_media.php?f=' . rawurlencode($fname);
            }
            $title = trim((string)($r['title'] ?? 'SoftNexa Demo'));
            $caption = trim((string)($r['caption'] ?? ''));
            $firstLine = '';
            if ($caption !== '') {
                $lines = preg_split('/\r\n|\r|\n/', $caption);
                foreach ($lines as $ln) {
                    $ln = trim($ln);
                    if ($ln !== '') { $firstLine = mb_substr($ln, 0, 120); break; }
                }
            }
            $items[] = [
                'id'      => (int)$r['id'],
                'title'   => $title !== '' ? $title : 'SoftNexa Demo',
                'url'     => $url,
                'caption' => $firstLine
            ];
        }
    } catch (Exception $e) {}
    echo json_encode(['ok' => true, 'count' => count($items), 'videos' => $items]);
    exit;
}

$rawFile = basename((string)($_GET['f'] ?? ''));
if ($rawFile === '' || !preg_match('/^[A-Za-z0-9._-]+\.(mp4|mov)$/i', $rawFile)) {
    http_response_code(400);
    header('Content-Type: text/plain');
    echo 'Invalid media filename';
    exit;
}

$candidates = [
    dirname(__DIR__, 2) . '/reels_storage/' . $rawFile,
    dirname(__DIR__) . '/uploads/reels/' . $rawFile
];

$filePath = '';
foreach ($candidates as $cand) {
    if (is_file($cand) && is_readable($cand)) {
        $filePath = $cand;
        break;
    }
}

if ($filePath === '') {
    http_response_code(404);
    header('Content-Type: text/plain');
    echo 'Video file not found';
    exit;
}

$size = filesize($filePath);
$ext  = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mime = ($ext === 'mov') ? 'video/quicktime' : 'video/mp4';

header('Content-Type: ' . $mime);
header('Accept-Ranges: bytes');
header('Cache-Control: public, max-age=86400');
header('Access-Control-Allow-Origin: *');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
    header('Content-Length: ' . $size);
    http_response_code(200);
    exit;
}

$start  = 0;
$end    = $size - 1;
$length = $size;

if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
    if ($m[1] !== '') $start = (int)$m[1];
    if ($m[2] !== '') $end   = (int)$m[2];
    if ($start > $end || $start >= $size || $end >= $size) {
        header("Content-Range: bytes */{$size}");
        http_response_code(416);
        exit;
    }
    $length = ($end - $start) + 1;
    http_response_code(206);
    header("Content-Range: bytes {$start}-{$end}/{$size}");
} else {
    http_response_code(200);
}

header('Content-Length: ' . $length);

$fp = fopen($filePath, 'rb');
if ($fp === false) {
    http_response_code(500);
    exit;
}
if ($start > 0) {
    fseek($fp, $start);
}

$remaining = $length;
$chunkSize = 262144; // 256 KB chunks
while (!feof($fp) && $remaining > 0) {
    $read = ($remaining > $chunkSize) ? $chunkSize : $remaining;
    $buf  = fread($fp, $read);
    if ($buf === false) break;
    echo $buf;
    $remaining -= strlen($buf);
    if (function_exists('flush')) @flush();
}
fclose($fp);
exit;
