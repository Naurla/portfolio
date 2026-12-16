<?php
// GET  api/picture.php?id=1    shows an uploaded picture

require __DIR__ . '/../db.php';

$stmt = $db->prepare('SELECT type, data FROM pictures WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$picture = $stmt->fetch();

if (!$picture) {
    http_response_code(404);
    exit('Picture not found.');
}

// A picture never changes, so browsers and Vercel can keep a copy for a year.
header('Content-Type: ' . $picture['type']);
header('Content-Length: ' . strlen($picture['data']));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, s-maxage=31536000, immutable');
echo $picture['data'];
