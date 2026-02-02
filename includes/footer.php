    </main>
    <footer>
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> Restaurant Menu & Ordering System. All rights reserved.</p>
        </div>
    </footer>
    <?php
    // Determine base path for assets
    $base_path = '';
    if (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) {
        $base_path = '../';
    }
    ?>
    <script src="<?php echo $base_path; ?>assets/js/main.js"></script>
</body>
</html>
