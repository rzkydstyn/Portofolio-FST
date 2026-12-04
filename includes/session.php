<?php
/**
 * Session handler berbasis database.
 *
 * Diperlukan saat aplikasi berjalan di Vercel/container karena filesystem
 * bersifat sementara dan tidak dibagi antar instance. Aktifkan dengan
 * environment variable SESSION_DRIVER=database.
 */

declare(strict_types=1);

final class PortoFstDatabaseSessionHandler implements SessionHandlerInterface
{
    private PDO $pdo;
    private int $ttl;

    public function __construct(PDO $pdo, int $ttl = 86400)
    {
        $this->pdo = $pdo;
        $this->ttl = max(300, $ttl);
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = $this->pdo->prepare(
            'SELECT payload FROM sessions WHERE id = ? AND last_activity >= ? LIMIT 1'
        );
        $stmt->execute([$id, time() - $this->ttl]);
        $payload = $stmt->fetchColumn();

        return is_string($payload) ? $payload : '';
    }

    public function write(string $id, string $data): bool
    {
        $userId = null;
        if (isset($_SESSION['auth_user']['id'])) {
            $userId = (int) $_SESSION['auth_user']['id'];
        }

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        if (is_string($ipAddress)) {
            $ipAddress = substr($ipAddress, 0, 45);
        } else {
            $ipAddress = null;
        }

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        if (is_string($userAgent)) {
            $userAgent = substr($userAgent, 0, 255);
        } else {
            $userAgent = null;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO sessions (id, user_id, ip_address, user_agent, payload, last_activity)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                user_id = VALUES(user_id),
                ip_address = VALUES(ip_address),
                user_agent = VALUES(user_agent),
                payload = VALUES(payload),
                last_activity = VALUES(last_activity)'
        );

        return $stmt->execute([$id, $userId, $ipAddress, $userAgent, $data, time()]);
    }

    public function destroy(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $lifetime = max($this->ttl, $max_lifetime);
        $stmt = $this->pdo->prepare('DELETE FROM sessions WHERE last_activity < ?');
        $stmt->execute([time() - $lifetime]);

        return $stmt->rowCount();
    }
}
