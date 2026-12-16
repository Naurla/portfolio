<?php
// Remembers who is signed in. PHP normally keeps this in files, but Vercel deletes
// its files and can run several copies of the site, so it's kept in the database.

class DatabaseSession implements SessionHandlerInterface
{
    private $db;
    private $saved = '';

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function open($path, $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read($id): string
    {
        $stmt = $this->db->prepare('SELECT data FROM sessions WHERE id = ? AND expires_at > ?');
        $stmt->execute([hash('sha256', $id), time()]);
        return $this->saved = (string) $stmt->fetchColumn();
    }

    // Saves only when something changed, so normal visitors don't fill the table.
    public function write($id, $data): bool
    {
        if ($data !== $this->saved) {
            $stmt = $this->db->prepare('REPLACE INTO sessions (id, data, expires_at) VALUES (?, ?, ?)');
            $stmt->execute([hash('sha256', $id), $data, time() + 12 * 3600]);   // lasts 12 hours
        }
        return true;
    }

    public function destroy($id): bool
    {
        $this->db->prepare('DELETE FROM sessions WHERE id = ?')->execute([hash('sha256', $id)]);
        return true;
    }

    // PHP calls this now and then to clean up.
    public function gc($maxLifetime): int
    {
        $stmt = $this->db->prepare('DELETE FROM sessions WHERE expires_at < ?');
        $stmt->execute([time()]);
        return $stmt->rowCount();
    }
}

$https = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

session_set_save_handler(new DatabaseSession($db), true);
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure'   => $https,
]);
