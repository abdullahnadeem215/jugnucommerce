<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

use PDO;

final class PdoCircuitStore implements CircuitStore
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function isOpen(string $provider): bool
    {
        $stmt = $this->db->prepare('SELECT open_until > NOW() AS open FROM llm_circuits WHERE provider = :provider');
        $stmt->execute(['provider' => $provider]);
        return filter_var($stmt->fetchColumn(), FILTER_VALIDATE_BOOL);
    }

    public function recordSuccess(string $provider): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO llm_circuits (provider, failures, open_until) VALUES (:provider, 0, NULL)
             ON CONFLICT (provider) DO UPDATE SET failures = 0, open_until = NULL, updated_at = NOW()'
        );
        $stmt->execute(['provider' => $provider]);
    }

    public function recordFailure(string $provider): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO llm_circuits (provider, failures, open_until) VALUES (:provider, 1, NULL)
             ON CONFLICT (provider) DO UPDATE SET
               failures = llm_circuits.failures + 1,
               open_until = CASE WHEN llm_circuits.failures + 1 >= 3 THEN NOW() + INTERVAL \'60 seconds\' ELSE NULL END,
               updated_at = NOW()'
        );
        $stmt->execute(['provider' => $provider]);
    }
}
