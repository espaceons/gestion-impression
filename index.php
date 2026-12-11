<?php
require_once __DIR__ . '/auth/guard.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirigerSelonRole((string)$_SESSION['role']);
}

header('Location: ' . urlApp('auth/login.php'));
exit;