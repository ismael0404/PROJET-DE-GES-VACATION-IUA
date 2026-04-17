    </div><!-- /.page-content -->
</div><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Données pour JS -->
<script>
    const APP_CONFIG = {
        baseUrl: '<?= BASE_URL ?>',
        userId: <?= $currentUser['id'] ?? 0 ?>,
        userRole: '<?= $currentUser['role'] ?? 'admin' ?>',
        pollInterval: 30000 // 30 secondes
    };
</script>

<!-- JavaScript principal -->
<script src="<?= BASE_URL ?>assets/js/app.js"></script>

<?php if (isset($extraJs)): ?>
<script><?= $extraJs ?></script>
<?php endif; ?>
</body>
</html>
