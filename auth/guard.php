<?php
require_once __DIR__ . '/../config/database.php';

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifierCsrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function exigerConnexion(): void
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        header('Location: ' . urlApp('auth/login.php'));
        exit;
    }
}

function exigerRole(array $rolesAutorises): void
{
    exigerConnexion();

    $roleActuel = (string)$_SESSION['role'];
    if (!in_array($roleActuel, $rolesAutorises, true)) {
        redirigerSelonRole($roleActuel);
    }
}

function redirigerSelonRole(string $role): void
{
    if ($role === 'imprimeur') {
        header('Location: ' . urlApp('imprimeur/dashboard.php'));
        exit;
    }

    if ($role === 'demandeur') {
        header('Location: ' . urlApp('demandeur/simulateur.php'));
        exit;
    }

    header('Location: ' . urlApp('auth/login.php'));
    exit;
}

function exigerDemandeur(): void
{
    exigerRole(['demandeur']);
}

function exigerImprimeur(): void
{
    exigerRole(['imprimeur']);
}
function exigerGestionTarifs(): void
{
    exigerRole(['imprimeur', 'admin']);
}