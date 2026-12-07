<?php
declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

final class AuthTest extends TestCase
{
    public function testPasswordHashVerifiesOnlyTheOriginalPassword(): void
    {
        $hash = password_hash('correct horse battery staple', PASSWORD_DEFAULT);

        self::assertTrue(password_verify('correct horse battery staple', $hash));
        self::assertFalse(password_verify('different password', $hash));
    }
}
