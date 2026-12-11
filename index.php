<?php
require_once __DIR__ . '/auth/guard.php';

$afficherVitrine = isset($_GET['accueil']);

if (!$afficherVitrine && !empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirigerSelonRole((string)$_SESSION['role']);
}

require_once __DIR__ . '/vitrine.php';