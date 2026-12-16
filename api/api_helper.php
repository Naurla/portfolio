<?php
// Shared functions. Every API file starts by loading this one.

ini_set('display_errors', '0');   // warnings go to the log, not into the JSON
header('Content-Type: application/json; charset=utf-8');

// Any unexpected error becomes a JSON reply instead of an HTML page.
set_exception_handler(function ($e) {
    error_log($e->getMessage());
    send_error('Server error. Please try again later.', 500);
});

require __DIR__ . '/../db.php';
require __DIR__ . '/../session.php';

// Projects, with their technologies joined back into one text like "PHP, MySQL".
const PROJECTS_SQL = "SELECT projects.*, COALESCE(
        (SELECT GROUP_CONCAT(name ORDER BY id SEPARATOR ', ') FROM project_tech WHERE project_id = projects.id), ''
    ) AS tech_stack FROM projects";

// ---------- Replies ----------
// Both end the script, so nothing after them runs.

function send_success($message, $data = null, $status = 200)
{
    http_response_code($status);
    echo json_encode(
        ['success' => true, 'message' => $message, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
    );
    exit;
}

function send_error($message, $status = 400)
{
    http_response_code($status);
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// ---------- Login check ----------

// True for the CMS (logged in) and for Postman (correct X-API-Key header).
function is_admin()
{
    $sentKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if (API_KEY !== '' && hash_equals(API_KEY, $sentKey)) {
        return true;
    }
    return !empty($_SESSION['admin_id']) && empty($_SESSION['must_change_password']);
}

function require_admin()
{
    if (!is_admin()) {
        send_error('Unauthorized. Log in to the CMS or send the X-API-Key header.', 401);
    }
}

// ---------- Reading the request ----------

// The data that was sent, as an array. Accepts JSON, or form-data when it's a POST.
function get_input()
{
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    if (is_array($data)) {
        return $data;
    }
    if ($_POST) {
        return $_POST;
    }
    if (trim($body) !== '') {
        send_error('The request body must be valid JSON.', 400);
    }
    return [];
}

// The row for ?id=..., or a 404 reply if it doesn't exist.
function get_row($table)
{
    global $db;
    $id = (int) ($_GET['id'] ?? 0);
    if ($id < 1) {
        send_error('Add the id to the URL, for example ?id=1', 400);
    }
    $select = $table === 'projects' ? PROJECTS_SQL : "SELECT * FROM $table";
    $stmt = $db->prepare("$select WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        send_error("No record with id $id.", 404);
    }
    return $row;
}

// ---------- Cleaning and checking fields ----------

function text_field($data, $name, $maxLength)
{
    $value = $data[$name] ?? '';
    if (!is_scalar($value)) {
        send_error("'$name' must be text.", 422);
    }
    $value = trim((string) $value);
    if (iconv_strlen($value, 'UTF-8') > $maxLength) {
        send_error("'$name' can be at most $maxLength characters.", 422);
    }
    return $value;
}

function required_field($data, $name, $maxLength)
{
    $value = text_field($data, $name, $maxLength);
    if ($value === '') {
        send_error("'$name' is required.", 422);
    }
    return $value;
}

// A year like 2026, or null when it's empty.
function year_field($data, $name)
{
    $value = text_field($data, $name, 10);
    if ($value === '') {
        return null;
    }
    if (!ctype_digit($value) || $value < 1950 || $value > 2100) {
        send_error("'$name' must be a year, like 2026.", 422);
    }
    return (int) $value;
}

// A web link (https://...) or a file in this project (img/photo.png).
function link_field($data, $name)
{
    $value = text_field($data, $name, 255);
    if ($value !== '' && !preg_match('#^(https?://\S+|[\w./?=-]+)$#i', $value)) {
        send_error("'$name' must start with https:// or be a file like img/photo.png.", 422);
    }
    return $value;
}

function email_field($data, $name)
{
    $value = text_field($data, $name, 160);
    if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        send_error("'$name' must be a valid e-mail address.", 422);
    }
    return $value;
}
