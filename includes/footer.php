<?php
declare(strict_types=1);
$extraScripts = $extraScripts ?? [];
?>
        </main>

        <footer class="app-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>&copy; <?= date('Y') ?> <strong>Invoxa</strong> — Invoice Management System untuk Freelancer &amp; UMKM.</span>
            <span>Mata uang: IDR (Rp)</span>
        </footer>
    </div>
</div>

<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php foreach ($extraScripts as $script): ?>
    <script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
