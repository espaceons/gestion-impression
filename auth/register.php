<?php
require_once __DIR__ . '/guard.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['role'])) {
    redirigerSelonRole((string)$_SESSION['role']);
}

$erreurs = [];
$nom = '';
$email = '';
$roleChoisi = 'demandeur';

function longueurTexte(string $texte): int
{
    return function_exists('mb_strlen') ? mb_strlen($texte, 'UTF-8') : strlen($texte);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = 'Jeton de sécurité invalide. Veuillez recharger la page.';
    } else {
        $nom = trim($_POST['nom'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $motDePasse = $_POST['mot_de_passe'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';
        $roleChoisi = $_POST['role'] ?? 'demandeur';

        if ($nom === '' || longueurTexte($nom) < 2) {
            $erreurs[] = 'Le nom doit contenir au moins 2 caractères.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'Adresse e-mail invalide.';
        }
        if (strlen($motDePasse) < 6) {
            $erreurs[] = 'Le mot de passe doit contenir au moins 6 caractères.';
        }
        if ($motDePasse !== $confirmation) {
            $erreurs[] = 'La confirmation du mot de passe ne correspond pas.';
        }
        if (!in_array($roleChoisi, ['demandeur', 'imprimeur'], true)) {
            $erreurs[] = 'Rôle non autorisé.';
        }

        if (empty($erreurs)) {
            $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmtCheck->execute([':email' => $email]);

            if ($stmtCheck->fetch()) {
                $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
            } else {
                try {
                    $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
                    $stmtInsert = $pdo->prepare(
                        'INSERT INTO users (nom, email, mot_de_passe, role) VALUES (:nom, :email, :mot_de_passe, :role)'
                    );
                    $stmtInsert->execute([
                        ':nom' => $nom,
                        ':email' => $email,
                        ':mot_de_passe' => $hash,
                        ':role' => $roleChoisi,
                    ]);

                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$pdo->lastInsertId();
                    $_SESSION['nom'] = $nom;
                    $_SESSION['email'] = $email;
                    $_SESSION['role'] = $roleChoisi;

                    redirigerSelonRole($roleChoisi);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';
                    } else {
                        $erreurs[] = 'Erreur lors de la création du compte.';
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Inscription — Gestion d'impression</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>
    <main class="auth-container">
        <div class="card">
            <h2>Créer un compte</h2>

            <?php if (!empty($erreurs)): ?>
            <div class="alert-err">
                <?php foreach ($erreurs as $err): ?>
                <div><?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">

                <div class="group">
                    <label for="nom">Nom complet</label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" required>
                </div>

                <div class="group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                </div>

                <div class="group">
                    <label for="role">Type de compte</label>
                    <select id="role" name="role">
                        <option value="demandeur" <?= $roleChoisi === 'demandeur' ? 'selected' : '' ?>>Demandeur
                            d'impression</option>
                        <option value="imprimeur" <?= $roleChoisi === 'imprimeur' ? 'selected' : '' ?>>Imprimeur
                        </option>
                    </select>
                </div>

                <div class="group">
                    <label for="mot_de_passe">Mot de passe (6 caractères minimum)</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                </div>

                <div class="group">
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <input type="password" id="confirmation" name="confirmation" required>
                </div>

                <button type="submit" class="btn btn-primary"
                    style="width:100%;padding:10px;font-size:15px;">S'inscrire</button>
            </form>

            <div style="margin-top:14px;text-align:center;font-size:14px;">
                Déjà inscrit ? <a href="<?= htmlspecialchars(urlApp('auth/login.php')) ?>">Se connecter</a>
            </div>
        </div>
        <?php require_once __DIR__ . '/../includes/footer.php'; ?>