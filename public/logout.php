<?php
// path: public/logout.php
declare(strict_types=1);

require_once __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/auth.php';

Socket\logout();
Socket\setFlash('success', 'You have been logged out.');
Socket\redirect('/login.php');
