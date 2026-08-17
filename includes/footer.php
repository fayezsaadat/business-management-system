        </main>
        <footer class="app-footer px-4 py-3 text-muted small border-top">
            &copy; <?= date('Y') ?> <?= e($company['name'] ?? APP_NAME) ?> — Built with PHP, MySQL &amp; Bootstrap 5
        </footer>
    </div><!-- /.app-main -->
</div><!-- /.app-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>window.BMS = { base: '<?= e(baseUrl()) ?>' };</script>
<script src="<?= e(baseUrl('assets/js/app.js')) ?>?v=2"></script>
<?php if (!empty($pageScripts)): ?>
<script><?= $pageScripts /* page-scoped JS set by the including page */ ?></script>
<?php endif; ?>
</body>
</html>
