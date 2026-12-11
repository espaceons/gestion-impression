<!-- Pied de page commun + chargement des scripts JS -->

</main>

<footer class="footer">
    <span>Module de gestion d'impression — PHP &amp; MySQL</span>
</footer>

<script src="<?= htmlspecialchars(urlApp('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
<?php foreach ($extraScripts as $scriptUrl): ?>
<script src="<?= htmlspecialchars((string)$scriptUrl) ?>"></script>
<?php endforeach; ?>
<?php endif; ?>
</body>

</html>