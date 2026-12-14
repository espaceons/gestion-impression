<?php
require_once __DIR__ . '/../auth/guard.php';
exigerImprimeur();

if (empty($_SESSION['user_id']) || (string)($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Accès refusé : cette page est réservée à l\'administrateur.');
}

$dossierSimulations = __DIR__ . '/../storage/simulations';
$fichierIndex = $dossierSimulations . '/index.json';
$documentsSimules = [];

if (file_exists($fichierIndex)) {
    $decoded = json_decode((string)file_get_contents($fichierIndex), true);
    if (is_array($decoded)) {
        $documentsSimules = $decoded;
    }
}

$stmtTypes = $pdo->query("SELECT * FROM types_impression ORDER BY id ASC");
$typesListe = $stmtTypes->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Récupération des documents simulés — Admin</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(urlApp('assets/css/vitrine.css')) ?>">
</head>

<body>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="container">
        <div class="section-header" style="margin-top:0;">
            <div>
                <h2>Récupération des documents simulés</h2>
                <p>Espace administrateur pour consulter, analyser et télécharger les documents issus de la simulation.
                </p>
            </div>
            <div>
                <a href="<?= htmlspecialchars(urlApp('imprimeur/dashboard.php')) ?>" class="btn">
                    &larr; Retour au tableau de bord
                </a>
            </div>
        </div>

        <section class="quick-sim-card">
            <h3>Ajouter / récupérer un document de simulation</h3>
            <form id="form-recup-simule" enctype="multipart/form-data" class="quick-sim-grid">
                <div class="group sim-full-row" style="margin-bottom:0;">
                    <label for="sim_doc_file">Document (PDF, DOC, DOCX, JPG, PNG — max 25 Mo)</label>
                    <input type="file" id="sim_doc_file" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                        required>
                </div>
                <div class="group" style="margin-bottom:0;">
                    <label for="sim_doc_format">Format</label>
                    <select id="sim_doc_format" name="format">
                        <?php foreach ($typesListe as $t): ?>
                        <option value="<?= htmlspecialchars((string)$t['code']) ?>">
                            <?= htmlspecialchars((string)$t['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="group" style="margin-bottom:0;">
                    <label for="sim_doc_pages">Pages / ex.</label>
                    <input type="number" id="sim_doc_pages" name="pages" min="1" value="10">
                </div>
                <div class="group" style="margin-bottom:0;">
                    <label for="sim_doc_ex">Exemplaires</label>
                    <input type="number" id="sim_doc_ex" name="exemplaires" min="1" value="1">
                </div>
                <div class="group" style="margin-bottom:0;">
                    <label for="sim_doc_cout">Coût estimé (DT)</label>
                    <input type="text" id="sim_doc_cout" name="cout_estime" value="0.000">
                </div>
                <div class="group sim-full-row" style="margin-bottom:0;">
                    <button type="submit" class="btn btn-primary">Enregistrer et récupérer le document</button>
                </div>
            </form>
            <div id="sim_recup_msg" style="margin-top:10px; font-size:14px;"></div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Document</th>
                    <th>Format &amp; Pages</th>
                    <th>Exemplaires</th>
                    <th>Coût estimé</th>
                    <th>Récupération</th>
                </tr>
            </thead>
            <tbody id="liste-docs-simules">
                <?php if (empty($documentsSimules)): ?>
                <tr>
                    <td colspan="6">Aucun document simulé enregistré pour le moment.</td>
                </tr>
                <?php else: ?>
                <?php foreach ($documentsSimules as $doc): ?>
                <?php
                    $tailleMo = number_format(((int)($doc['taille_octets'] ?? 0)) / (1024 * 1024), 2);
                    ?>
                <tr>
                    <td><?= htmlspecialchars((string)($doc['date_ajout'] ?? '')) ?></td>
                    <td>
                        <strong><?= htmlspecialchars((string)($doc['nom_original'] ?? '')) ?></strong><br>
                        <small><?= $tailleMo ?> Mo</small>
                    </td>
                    <td>
                        <?= htmlspecialchars((string)($doc['format'] ?? 'A4')) ?> —
                        <?= (int)($doc['pages'] ?? 1) ?> p.
                    </td>
                    <td><?= (int)($doc['exemplaires'] ?? 1) ?></td>
                    <td><strong><?= htmlspecialchars((string)($doc['cout_estime'] ?? '0.000')) ?> DT</strong></td>
                    <td>
                        <a href="<?= htmlspecialchars(urlApp('imprimeur/telecharger_simule.php?id=' . urlencode((string)($doc['id'] ?? '')))) ?>"
                            class="btn btn-dl">
                            Télécharger
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const form = document.getElementById("form-recup-simule");
        const msg = document.getElementById("sim_recup_msg");
        if (!form) return;

        form.addEventListener("submit", async function(e) {
            e.preventDefault();
            const fd = new FormData(form);
            if (msg) msg.textContent = "Envoi en cours...";

            try {
                const resp = await fetch(
                    "<?= htmlspecialchars(urlApp('imprimeur/api_simulation_doc.php')) ?>", {
                        method: "POST",
                        body: fd
                    });
                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    if (msg) msg.textContent = "Erreur : " + (data.error || "Échec de l'envoi.");
                    return;
                }
                if (msg) msg.textContent = "Document récupéré : " + data.document.nom_original +
                    ". Rechargement...";
                window.location.reload();
            } catch (err) {
                if (msg) msg.textContent = "Erreur réseau lors de l'envoi.";
            }
        });
    });
    </script>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>

</html>