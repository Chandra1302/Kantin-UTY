        </main>

        <footer class="admin-foot">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &middot; Panel Admin</span>
            <span><?= e($kantinAdmin['nama'] ?? '') ?></span>
        </footer>
    </div>
</div>

<div class="admin-overlay" data-admin-overlay></div>
</body>
</html>
