<article class="card">
    <?php if (!empty($props['title'])): ?>
        <header class="card-header">
            <h2><?= $e($props['title']) ?></h2>
        </header>
    <?php endif; ?>
    <div class="card-body">
        <?= $slot ?>
    </div>
</article>
