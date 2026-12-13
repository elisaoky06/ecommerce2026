<?php
/**
 * Serves a photo kept in the database (see classes/media_class.php): views/media.php?k=<token>
 */
require_once __DIR__ . '/../settings/core.php';

$media = Media::find(input_str($_GET, 'k'));
if (!$media || !in_array($media['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
    http_response_code(404);
    exit;
}

// Photos never change once saved (a new photo gets a new token), so browsers may cache them for a year.
$etag = '"' . md5(input_str($_GET, 'k')) . '"';
if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}
header_remove('Pragma');
header_remove('Expires');
header('Content-Type: ' . $media['mime']);
header('Content-Length: ' . strlen($media['data']));
header('Cache-Control: public, max-age=31536000, immutable');
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');
echo $media['data'];
