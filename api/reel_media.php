<?php
/* ============================================================
   SoftNexa — Persistent MP4 Video Streamer for Meta & LinkedIn APIs
   Serves queued Reel MP4s stored in persistent reels_storage/
   (outside public_html so Hostinger Git Deploys never wipe uploads!)
   Supports HEAD, GET, and HTTP 206 Byte-Range requests for Meta Video Crawlers.
   ============================================================ */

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
