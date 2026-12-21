<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/../src/auth.php';

auth_logout();
header('Location: /login.php?logout=1');
exit;