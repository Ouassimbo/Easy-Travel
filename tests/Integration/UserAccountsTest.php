<?php

declare(strict_types=1);

use EasyTravel\Tests\DatabaseTestCase;
use EasyTravel\TooManyAttempts;
use EasyTravel\UserAccounts;
use EasyTravel\ValidationException;

final class UserAccountsTest extends DatabaseTestCase
{
    public function testPasswordsAreHashedAndLoginsWork(): void
    {
        $id = $this->user();
        $accounts = new UserAccounts($this->db);
        self::assertStringStartsWith('$2y$', $this->db->query('SELECT password_hash FROM users')->fetchColumn());
        self::assertSame($id, $accounts->authenticate('SARA@example.com', 'correct horse', '1.1.1.1')['id']);
        self::assertNull($accounts->authenticate('sara@example.com', 'wrong', '1.1.1.1'));
        self::assertNull($accounts->authenticate("' OR '1'='1", "' OR '1'='1", '1.1.1.1'));
    }

    public function testNewAccountsAreNeverAdmins(): void
    {
        $accounts = new UserAccounts($this->db);
        $id = $accounts->register(['name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'long enough', 'password_confirm' => 'long enough', 'role' => 'admin']);
        self::assertSame('traveller', $accounts->find($id)['role']);
    }

    public function testEmailCanOnlyBeUsedOnce(): void
    {
        $this->user();
        $this->expectException(ValidationException::class);
        $this->user('Sara@Example.com');
    }

    public function testFiveFailuresLockTheAccountForThatAddressOnly(): void
    {
        $this->user();
        $accounts = new UserAccounts($this->db);
        for ($i = 0; $i < 5; $i++) {
            $accounts->authenticate('sara@example.com', 'wrong', '1.1.1.1');
        }
        self::assertNotNull($accounts->authenticate('sara@example.com', 'correct horse', '2.2.2.2'));
        $this->expectException(TooManyAttempts::class);
        $accounts->authenticate('sara@example.com', 'correct horse', '1.1.1.1');
    }
}
