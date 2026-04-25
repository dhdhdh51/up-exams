  </div><!-- .admin-content -->
</div><!-- .admin-main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/app.js') ?>?v=<?= APP_VERSION ?>"></script>
<script src="<?= url('assets/js/admin.js') ?>?v=<?= APP_VERSION ?>"></script>
<script>
const APP_URL    = '<?= APP_URL ?>';
const CSRF_TOKEN = '<?= CSRF::token() ?>';
</script>
<?= $adminExtraScripts ?? '' ?>
</body>
</html>
