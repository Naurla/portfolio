<?php
// Database connection.
// On your computer (XAMPP) it uses the values after "?:".
// On Vercel, set DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD and API_KEY
// in Settings > Environment Variables. Never type the online password here.
$online   = getenv('DB_HOST') !== false;
$host     = getenv('DB_HOST') ?: 'localhost';
$port     = getenv('DB_PORT') ?: '3306';
$dbname   = getenv('DB_NAME') ?: 'portfolio_db';
$user     = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';

// Secret key for Postman. Send it in the "X-API-Key" header.
// The key written here only works on your computer.
define('API_KEY', $online ? (string) getenv('API_KEY') : '2e18f4134c43e184b9d7215da77b03e2');

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
if ($online) {
    // TiDB Cloud only accepts encrypted connections. This file lists the trusted certificates.
    $options[PDO::MYSQL_ATTR_SSL_CA] = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';
}

try {
    $db = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $password, $options);
} catch (PDOException $e) {
    error_log('Database: ' . $e->getMessage());
    http_response_code(500);
    exit(json_encode([
        'success' => false,
        'message' => $online
            ? 'Database connection failed. Check the DB_ settings in Vercel.'
            : 'Database connection failed. Check db.php and make sure portfolio_db.sql is imported.',
    ]));
}
