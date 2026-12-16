<?php

declare(strict_types=1);

/**
 * Closes main layout and loads jQuery, Bootstrap, DataTables, app.js.
 */
?>
    </main>
</div><!-- /.app-content -->
</div><!-- /#wrapper -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
    <?php foreach ($pageScripts as $scriptSrc): ?>
        <script src="<?= e((string) $scriptSrc) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>

