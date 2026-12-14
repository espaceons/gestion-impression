<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Vérifie s'il existe déjà un compte admin en base
$nbAdminsExistants = 0;
try {
    $nbAdminsExistants = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
} catch (PDOException $e) {
    $nbAdminsExistants = 0;
}

$estAdminConnecte = !empty($_SESSION['user_id']) && ((string)($_SESSION['role'] ?? '') === 'admin');

// Autoriser l'accès si aucun admin n'existe encore (initialisation locale) OU si l'utilisateur est déjà admin
if ($nbAdminsExistants > 0 && !$estAdminConnecte) {
    http_response_code(403);
    exit('Accès refusé : un compte administrateur existe déjà. Connectez-vous en tant qu\'administrateur.');
}

// Détection dynamique de la colonne mot de passe dans la table users
$cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
$colMdp = in_array('mot_de_passe', $cols, true) ? 'mot_de_passe'
        : (in_array('password', $cols, true) ? 'password' : 'mdp');

$nom = '';
$email = '';
$messageOk = '';
$messageErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim((string)($_POST['nom'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $motDePasse = (string)($_POST['mot_de_passe'] ?? '');
    $confirmation = (string)($_POST['confirmation'] ?? '');

    if ($nom === '' || $email === '' || $motDePasse === '') {
        $messageErr = 'Veuillez remplir tous les champs obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $messageErr = 'Adresse e-mail invalide.';
    } elseif (strlen($motDePasse) < 4) {
        $messageErr = 'Le mot de passe doit contenir au moins 4 caractères.';
    } elseif ($motDePasse !== $confirmation) {
        $messageErr = 'La confirmation du mot de passe ne correspond pas.';
    } else {
        try {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
            $check->execute([':email' => $email]);

            if ($check->fetch()) {
                $messageErr = 'Un compte utilise déjà cette adresse e-mail.';
            } else {
                $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (nom, email, {$colMdp}, role) VALUES (:nom, :email, :mdp, 'admin')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nom'   => $nom,
                    ':email' => $email,
                    ':mdp'   => $hash,
                ]);

                $messageOk = 'Compte administrateur créé avec succès pour ' . htmlspecialchars($email) . '.';
                $nom = '';
                $email = '';
            }
        } catch (PDOException $e) {
            $messageErr = 'Erreur lors de l\'enregistrement : ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer un compte administrateur</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
    <style>
    .admin-form-card {
        max-width: 520px;
        margin: 32px auto;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 28px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
    }

    .admin-form-card h2 {
        margin: 0 0 6px 0;
        font-size: 22px;
        color: #0f172a;
    }

    .admin-form-card p.sub {
        margin: 0 0 20px 0;
        color: #64748b;
        font-size: 14px;
    }

    .field-group {
        margin-bottom: 16px;
    }

    .field-group label {
        display: block;
        font-weight: 600;
        margin-bottom: 6px;
        color: #1e293b;
        font-size: 14px;
    }

    .field-group input {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 14px;
        box-sizing: border-box;
    }

    .field-group input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .form-actions {
        display: flex;
        gap: 12px;
        align-items: center;
        justify-content: space-between;
        margin-top: 20px;
    }
    </style>
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container">
        <div class="admin-form-card">
            <h2>Créer un compte administrateur</h2>
            <p class="sub">Ajoute un utilisateur avec le rôle <strong>admin</strong> dans la base de données.</p>

            <?php if ($messageOk !== ''): ?>
            <div class="alert-ok" style="margin-bottom: 16px;"><?= $messageOk ?></div>
            <?php endif; ?>

            <?php if ($messageErr !== ''): ?>
            <div class="alert-err" style="margin-bottom: 16px;"><?= htmlspecialchars($messageErr) ?></div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="off">
                <div class="field-group">
                    <label for="nom">Nom complet</label>
                    <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>"
                        placeholder="Ex. Administrateur Principal" required>
                </div>

                <div class="field-group">
                    <label for="email">Adresse e-mail</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>"
                        placeholder="admin@impression.local" required>
                </div>

                <div class="field-group">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                </div>

                <div class="field-group">
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <input type="password" id="confirmation" name="confirmation" required>
                </div>

                <div class="form-actions">
                    <a href="<?= htmlspecialchars(urlApp('auth/login.php')) ?>" class="btn">Page de connexion</a>
                    <button type="submit" class="btn btn-primary">Créer l'administrateur</button>
                </div>
            </form>
        </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>

</html>