<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

use App\Config;
use PDO;

final class MemoryService
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function session(?int $userId): string
    {
        $guestHash = null;
        if ($userId === null) {
            $secret = (string) Config::get('APP_SECRET', '');
            $cookie = $_COOKIE['jugnu_guest'] ?? '';
            if (!is_string($cookie) || !preg_match('/^([a-f0-9-]{36})\.([a-f0-9]{64})$/', $cookie, $matches)
                || !hash_equals(hash_hmac('sha256', $matches[1], $secret), $matches[2])) {
                $guestId = self::uuid();
                $signature = hash_hmac('sha256', $guestId, $secret);
                setcookie('jugnu_guest', $guestId . '.' . $signature, [
                    'expires' => time() + 60 * 60 * 24 * 30,
                    'path' => '/',
                    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || Config::get('APP_ENV') === 'production',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
                $_COOKIE['jugnu_guest'] = $guestId . '.' . $signature;
                $guestHash = hash('sha256', $guestId);
            } else {
                $guestHash = hash('sha256', $matches[1]);
            }
        }

        $where = $userId !== null ? 'user_id = :owner' : 'guest_hash = :owner';
        $stmt = $this->db->prepare("SELECT id FROM chat_sessions WHERE {$where} AND last_activity > NOW() - INTERVAL '30 days' ORDER BY last_activity DESC LIMIT 1");
        $stmt->execute(['owner' => $userId ?? $guestHash]);
        $id = $stmt->fetchColumn();
        if (is_string($id)) {
            $update = $this->db->prepare('UPDATE chat_sessions SET last_activity = NOW() WHERE id = :id');
            $update->execute(['id' => $id]);
            return $id;
        }
        $id = self::uuid();
        $stmt = $this->db->prepare('INSERT INTO chat_sessions (id, user_id, guest_hash) VALUES (:id, :user, :guest)');
        $stmt->execute(['id' => $id, 'user' => $userId, 'guest' => $guestHash]);
        return $id;
    }

    public function history(string $sessionId): array
    {
        $limit = max(2, Config::int('JUGNU_HISTORY_TURNS', 12) * 2);
        $stmt = $this->db->prepare(
            'SELECT role, content, provider, created_at FROM (
                SELECT role, content, provider, created_at, id FROM chat_messages WHERE session_id = :id
                ORDER BY id DESC LIMIT :limit
             ) recent ORDER BY id'
        );
        $stmt->bindValue('id', $sessionId);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function messagesForPrompt(string $sessionId): array
    {
        $stmt = $this->db->prepare('SELECT summary FROM chat_sessions WHERE id = :id');
        $stmt->execute(['id' => $sessionId]);
        $summary = (string) $stmt->fetchColumn();
        $history = $this->history($sessionId);
        $messages = [];
        if ($summary !== '') {
            $messages[] = ['role' => 'assistant', 'content' => 'Earlier conversation summary: ' . $summary];
        }
        foreach ($history as $row) {
            $messages[] = ['role' => $row['role'], 'content' => $row['content']];
        }
        $budget = max(1000, Config::int('JUGNU_TOKEN_BUDGET', 6000)) * 4;
        while (array_sum(array_map(static fn(array $m): int => mb_strlen($m['content']), $messages)) > $budget && count($messages) > 2) {
            array_splice($messages, $summary === '' ? 0 : 1, 2);
        }
        return $messages;
    }

    public function save(string $sessionId, string $role, string $content, ?string $provider): void
    {
        $stmt = $this->db->prepare('INSERT INTO chat_messages (session_id, role, content, tokens, provider) VALUES (:id, :role, :content, :tokens, :provider)');
        $stmt->execute([
            'id' => $sessionId,
            'role' => $role,
            'content' => $content,
            'tokens' => (int) ceil(mb_strlen($content) / 4),
            'provider' => $provider,
        ]);
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(tokens), 0) FROM chat_messages WHERE session_id = :id"
        );
        $stmt->execute(['id' => $sessionId]);
        $tokens = (int) $stmt->fetchColumn();
        if ($tokens > Config::int('JUGNU_TOKEN_BUDGET', 6000)) {
            $stmt = $this->db->prepare(
                'SELECT role, content FROM chat_messages WHERE session_id = :id ORDER BY id DESC OFFSET :offset'
            );
            $stmt->bindValue('id', $sessionId);
            $stmt->bindValue('offset', max(2, Config::int('JUGNU_HISTORY_TURNS', 12) * 2), PDO::PARAM_INT);
            $stmt->execute();
            $old = array_reverse($stmt->fetchAll());
            $previous = $this->db->prepare('SELECT summary FROM chat_sessions WHERE id = :id');
            $previous->execute(['id' => $sessionId]);
            $summaryParts = array_filter([(string) $previous->fetchColumn(), implode("\n", array_map(static fn(array $m): string => $m['role'] . ': ' . $m['content'], $old))]);
            $summary = mb_substr(implode("\n", $summaryParts), -4000);
            $update = $this->db->prepare('UPDATE chat_sessions SET summary = :summary, last_activity = NOW() WHERE id = :id');
            $update->execute(['summary' => $summary, 'id' => $sessionId]);
        }
    }

    public function clear(string $sessionId): void
    {
        $stmt = $this->db->prepare('DELETE FROM chat_messages WHERE session_id = :id');
        $stmt->execute(['id' => $sessionId]);
        $stmt = $this->db->prepare("UPDATE chat_sessions SET summary = '', last_activity = NOW() WHERE id = :id");
        $stmt->execute(['id' => $sessionId]);
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20));
    }
}
