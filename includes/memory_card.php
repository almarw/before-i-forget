<?php
/**
 * One memory card (polaroid style).
 * Needs: $memory (row), $favoriteIds (array of ints)
 */
$isFav  = in_array((int)$memory['id'], $favoriteIds, true);
$url    = 'memory.php?id=' . (int)$memory['id'];
$excerpt = mb_strimwidth((string)($memory['description'] ?? ''), 0, 120, '…');
?>
<article class="memory-card reveal">

    <div class="card-photo <?php echo mood_class($memory['mood']); ?>">
        <?php if (!empty($memory['image_path'])): ?>
            <img src="<?php echo e($memory['image_path']); ?>" alt="" loading="lazy">
        <?php else: ?>
            <div class="card-placeholder"><?php echo mood_emoji($memory['mood']); ?></div>
        <?php endif; ?>

        <div class="card-badges">
            <?php if (!empty($memory['audio_path'])): ?>
                <span class="badge" title="Has audio"><?php echo icon('mic', 14); ?></span>
            <?php endif; ?>
            <?php if (!empty($memory['video_path'])): ?>
                <span class="badge" title="Has video"><?php echo icon('video', 14); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        <div class="card-date"><?php echo e(nice_date($memory['memory_date'], 'M j, Y')); ?></div>

        <h3 class="card-title">
            <a href="<?php echo $url; ?>" class="stretched"><?php echo e($memory['title']); ?></a>
        </h3>

        <?php if ($excerpt !== ''): ?>
            <p class="card-excerpt"><?php echo e($excerpt); ?></p>
        <?php endif; ?>

        <div class="card-footer">
            <span class="mood-pill <?php echo mood_class($memory['mood']); ?>">
                <?php echo mood_emoji($memory['mood']); ?> <?php echo e($memory['mood']); ?>
            </span>

            <form action="toggle_favorite.php" method="POST" class="fav-form">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="memory_id" value="<?php echo (int)$memory['id']; ?>">
                <input type="hidden" name="back" value="<?php echo e(self_url()); ?>">
                <button type="submit" class="fav-btn <?php echo $isFav ? 'is-active' : ''; ?>"
                        aria-label="<?php echo $isFav ? 'Remove from favorites' : 'Add to favorites'; ?>"
                        title="<?php echo $isFav ? 'Remove from favorites' : 'Add to favorites'; ?>">
                    <?php echo icon('heart', 18); ?>
                </button>
            </form>
        </div>
    </div>

</article>
