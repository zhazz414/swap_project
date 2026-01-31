<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../includes/auth.php';

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testRequireRoleAllowsAdmin(): void
    {
        $_SESSION['role'] = 'admin';
        $this->expectNotToPerformAssertions();
        requireRole(['admin']);
    }

    public function testRequireRoleBlocksNonAdmin(): void
    {
        $_SESSION['role'] = 'student';
        $this->expectOutputString('Access denied');
        requireRole(['admin']);
    }
}