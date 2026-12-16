<?php
// POST  api/upload.php    upload a picture (admin). Send it as form-data in a field named "file".
// The picture is saved in the database and the reply has its address, like api/picture.php?id=1

require __DIR__ . '/api_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_error('Method not allowed.', 405);
}
require_admin();

$file = $_FILES['file'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 4 * 1024 * 1024) {
    send_error('Choose a picture smaller than 4 MB.', 422);
}

// Look inside the file to make sure it really is a picture. The name can't be trusted.
$info = @getimagesize($file['tmp_name']);
$type = $info['mime'] ?? '';
if (!in_array($type, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
    send_error('Only JPG, PNG, WEBP and GIF pictures can be uploaded.', 422);
}

try {
    $stmt = $db->prepare('INSERT INTO pictures (type, data) VALUES (?, ?)');
    $stmt->bindValue(1, $type);
    $stmt->bindValue(2, file_get_contents($file['tmp_name']), PDO::PARAM_LOB);
    $stmt->execute();
} catch (PDOException $e) {
    error_log($e->getMessage());
    send_error('The database could not save this picture. Try a smaller one.', 422);
}
send_success('Picture uploaded.', ['url' => 'api/picture.php?id=' . $db->lastInsertId()], 201);
