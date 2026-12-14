<?php
require_once __DIR__ . '/guard.php';

function urlRedirectionSecurisee(string $cible): string
{
    $cible = trim($cible);
    if ($cible === '') {
        return '';
    }
    // Autorise uniquement un chemin relatif interne (pas http:// ou //)
    if (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $cible)) {
        return '';
    }
    $nettoye = ltrim($cible, '/');
    // Coupe immédiatement toute boucle vers login.php
    if (stripos($nettoye, 'login.php') !== false) {
        return '';
    }
    return $nettoye;
}

$redirectParam = urlRedirectionSecurisee((string)($_GET['redirect'] ?? $_POST['redirect'] ?? ''));

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    $roleSession = strtolower(trim((string)$_SESSION['role']));
    if ($redirectParam !== '') {
        header('Location: ' . urlApp($redirectParam));
        exit;
    }
    if (in_array($roleSession, ['admin', 'imprimeur', 'demandeur'], true)) {
        redirigerSelonRole($roleSession);
    }
    header('Location: ' . urlApp('vitrine.php'));
    exit;
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        $erreur = 'Jeton de sécurité invalide. Veuillez réessayer.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $motDePasse = (string)($_POST['mot_de_passe'] ?? '');

        if ($email === '' || $motDePasse === '') {
            $erreur = 'Veuillez saisir votre e-mail et votre mot de passe.';
        } else {
            $stmt = $pdo->prepare('SELECT id, nom, email, mot_de_passe, role FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($motDePasse, (string)$user['mot_de_passe'])) {
                $roleUser = strtolower(trim((string)$user['role']));
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['nom'] = (string)$user['nom'];
                $_SESSION['email'] = (string)$user['email'];
                $_SESSION['role'] = $roleUser;

                if ($redirectParam !== '') {
                    header('Location: ' . urlApp($redirectParam));
                    exit;
                }
                if (in_array($roleUser, ['admin', 'imprimeur', 'demandeur'], true)) {
                    redirigerSelonRole($roleUser);
                }
                header('Location: ' . urlApp('vitrine.php'));
                exit;
            } else {
                $erreur = 'Identifiants incorrects.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Connexion — Gestion d'impression</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="auth-container">
        <div class="card">
            <h2>Connexion</h2>

            <?php if ($erreur !== ''): ?>
                <div class="alert-err"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                <?php if ($redirectParam !== ''): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectParam) ?>">
                <?php endif; ?>

                <div class="group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                </div>

                <div class="group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                </div>

                <button type="submit" class="btn btn-accept" style="width:100%;padding:10px;font-size:15px;">Se
                    connecter</button>
            </form>

            <div style="margin-top:14px;text-align:center;font-size:14px;">
                Pas encore de compte ? <a href="<?= htmlspecialchars(urlApp('auth/register.php')) ?>">Créer un
                    compte</a>
            </div>
        </div>
    </main>
    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>

</html>