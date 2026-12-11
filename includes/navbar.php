<?php
$estConnecte = !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
$roleActuel = (string)($_SESSION['role'] ?? '');
$nomActuel = (string)($_SESSION['nom'] ?? '');
$scriptCourant = $_SERVER['SCRIPT_NAME'] ?? '';
?>
<header class="navbar">
    <a class="navbar-brand" href="<?= htmlspecialchars(urlApp('')) ?>">
        Module Impression
    </a>

    <nav class="navbar-links">
        <?php if ($estConnecte && $roleActuel === 'demandeur'): ?>
            <a href="<?= htmlspecialchars(urlApp('demandeur/simulateur.php')) ?>"
                class="<?= str_ends_with($scriptCourant, '/simulateur.php') ? 'active' : '' ?>">
                Simulateur &amp; Envoi
            </a>
            <a href="<?= htmlspecialchars(urlApp('demandeur/mes_demandes.php')) ?>"
                class="<?= str_ends_with($scriptCourant, '/mes_demandes.php') ? 'active' : '' ?>">
                Mes demandes
            </a>
        <?php elseif ($estConnecte && in_array($roleActuel, ['imprimeur', 'admin'], true)): ?>
            <a href="<?= htmlspecialchars(urlApp('imprimeur/dashboard.php')) ?>"
                class="<?= str_ends_with($scriptCourant, '/dashboard.php') ? 'active' : '' ?>">
                Tableau de bord
            </a>
            <a href="<?= htmlspecialchars(urlApp('admin/tarifs.php')) ?>"
                class="<?= str_ends_with($scriptCourant, '/tarifs.php') ? 'active' : '' ?>">
                Tarifs &amp; Formats
            </a>
        <?php else: ?>
            <a href="<?= htmlspecialchars(urlApp('auth/login.php')) ?>"
                class="<?= str_ends_with($scriptCourant, '/login.php') ? 'active' : '' ?>">
                Connexion
            </a>
            <a href="<?= htmlspecialchars(urlApp('auth/register.php')) ?>"
                class="<?= str_ends_with($scriptCourant, '/register.php') ? 'active' : '' ?>">
                Inscription
            </a>
        <?php endif; ?>

        <?php if ($estConnecte): ?>
            <span class="navbar-user"><?= htmlspecialchars($nomActuel) ?> (<?= htmlspecialchars($roleActuel) ?>)</span>
            <a class="btn-logout" href="<?= htmlspecialchars(urlApp('auth/logout.php')) ?>">Déconnexion</a>
        <?php endif; ?>
    </nav>
</header>