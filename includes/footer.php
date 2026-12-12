</main>

<footer class="site-footer">
    <div class="footer-brand">Before I Forget<span class="brand-dot">.</span></div>
    <p>A little place for the moments that mean everything.</p>
    <p class="footer-small">© <?php echo date('Y'); ?> Before I Forget · Made with ♡
        <?php if (current_user_id()): ?>
            · <span class="kbd-hint">Press <kbd>N</kbd> for a new memory, <kbd>/</kbd> to search</span>
        <?php endif; ?>
    </p>
</footer>

<script src="assets/js/app.js" defer></script>
</body>
</html>
