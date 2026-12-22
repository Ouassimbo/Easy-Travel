<?php

declare(strict_types=1);

// Usage: php bin/make-admin.php you@example.com (sign up on the website first)

if (PHP_SAPI !== 'cli') {
    exit(1);
}

use EasyTravel\Database;
use EasyTravel\UserAccounts;

require dirname(__DIR__) . '/src/bootstrap.php';

$email = $argv[1] ?? '';
if ($email === '') {
    fwrite(STDERR, "Usage: php bin/make-admin.php you@example.com\n");
    exit(1);
}
if ((new UserAccounts(Database::connection()))->promoteToAdmin($email)) {
    echo "$email is now an administrator.\n";
    exit;
}
fwrite(STDERR, "No account to promote for $email. Sign up on the website first.\n");
exit(1);
