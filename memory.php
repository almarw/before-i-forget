<?php
require_once 'includes/functions.php';

$user_id   = require_login();
$memory_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$memory_id || $memory_id <= 0) {
    flash('error', 'That memory could not be found.');
    redirect('dashboard.php');
}

$stmt = $pdo->prepare('SELECT * FROM memories WHERE id = ? AND user_id = ?');
$stmt->execute([$memory_id, $user_id]);
$memory = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$memory) {
    flash('error', 'That memory could not be found.');
    redirect('dashboard.php');
}

$locked = is_locked($memory);
$isFav  = in_array((int)$memory['id'], favorite_ids($pdo, $user_id), true);

/* Previous (older) and next (newer) memories */
$older = $newer = null;
if (!$locked) {
    $olderStmt = $pdo->prepare(
        "SELECT id, title FROM memories
         WHERE user_id = ? AND " . UNLOCKED_SQL . "
           AND (memory_date < ? OR (memory_date = ? AND id < ?))
         ORDER BY memory_date DESC, id DESC LIMIT 1"
    );
    $olderStmt->execute([$user_id, $memory['memory_date'], $memory['memory_date'], $memory['id']]);
    $older = $olderStmt->fetch(PDO::FETCH_ASSOC);

    $newerStmt = $pdo->prepare(
        "SELECT id, title FROM memories
         WHERE user_id = ? AND " . UNLOCKED_SQL . "
           AND (memory_date > ? OR (memory_date = ? AND id > ?))
         ORDER BY memory_date ASC, id ASC LIMIT 1"
    );
    $newerStmt->execute([$user_id, $memory['memory_date'], $memory['memory_date'], $memory['id']]);
    $newer = $newerStmt->fetch(PDO::FETCH_ASSOC);
}

$pageTitle  = ($locked ? 'Sealed time capsule' : $memory['title']) . ' | Before I Forget';
$activePage = '';
require 'includes/header.php';
?>

<a href="dashboard.php" class="back-link no-print"><?php echo icon('left', 16); ?> Back to my journal</a>

<?php if ($locked): ?>

    <!-- ============ SEALED TIME CAPSULE ============ -->
    <section class="capsule-locked card reveal">
        <div class="lock-orb"><?php echo icon('lock', 40); ?></div>
        <span class="eyebrow">Time capsule</span>
        <h1 class="display-sm">This memory is <em>sealed</em>.</h1>
        <p class="lead">
            You sealed it on <?php echo e(nice_date(substr((string)$memory['created_at'], 0, 10))); ?>.
            It opens on <strong><?php echo e(nice_date($memory['unlock_date'])); ?></strong>.
        </p>

        <div class="countdown" data-unlock="<?php echo e($memory['unlock_date']); ?>"></div>

        <p class="muted">No peeking — future you will love the surprise ♡</p>

        <form method="POST" action="delete_memory.php" class="no-print"
              data-confirm="Delete this sealed capsule forever? You will never see what's inside.">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo (int)$memory['id']; ?>">
            <button type="submit" class="link-btn danger"><?php echo icon('trash', 15); ?> Delete capsule</button>
        </form>
    </section>

<?php else: ?>

    <!-- ============ FULL MEMORY ============ -->
    <article class="memory-view">

        <div class="mv-photo reveal">
            <figure class="polaroid polaroid-lg <?php echo mood_class($memory['mood']); ?>">
                <?php if (!empty($memory['image_path'])): ?>
                    <a href="<?php echo e($memory['image_path']); ?>" target="_blank" rel="noopener">
                        <img src="<?php echo e($memory['image_path']); ?>" alt="<?php echo e($memory['title']); ?>">
                    </a>
                <?php else: ?>
                    <div class="ph ph-mood"><?php echo mood_emoji($memory['mood']); ?></div>
                <?php endif; ?>
                <figcaption><?php echo e(mb_strimwidth($memory['title'], 0, 34, '…')); ?></figcaption>
            </figure>
        </div>

        <div class="mv-body reveal">
            <div class="mv-meta">
                <span class="mv-date"><?php echo e(nice_date($memory['memory_date'], 'l, F j, Y')); ?></span>
                <span class="dot">·</span>
                <span><?php echo e(time_ago($memory['memory_date'])); ?></span>
            </div>

            <h1 class="display-sm"><?php echo e($memory['title']); ?></h1>

            <span class="mood-pill mood-pill-lg <?php echo mood_class($memory['mood']); ?>">
                <?php echo mood_emoji($memory['mood']); ?> Feeling <?php echo e(strtolower($memory['mood'])); ?>
            </span>

            <?php if (trim((string)$memory['description']) !== ''): ?>
                <div class="mv-story"><?php echo nl2br(e($memory['description'])); ?></div>
            <?php else: ?>
                <p class="muted mv-story">No story written yet. <a href="edit_memory.php?id=<?php echo (int)$memory['id']; ?>">Add one?</a></p>
            <?php endif; ?>

            <?php if (!empty($memory['audio_path'])): ?>
                <div class="media-block">
                    <div class="media-label"><?php echo icon('mic', 16); ?> Listen to this memory</div>
                    <audio controls preload="metadata" src="<?php echo e($memory['audio_path']); ?>"></audio>
                </div>
            <?php endif; ?>

            <?php if (!empty($memory['video_path'])): ?>
                <div class="media-block">
                    <div class="media-label"><?php echo icon('video', 16); ?> Watch this memory</div>
                    <video controls preload="metadata" src="<?php echo e($memory['video_path']); ?>"></video>
                </div>
            <?php endif; ?>

            <div class="mv-actions no-print">
                <form action="toggle_favorite.php" method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="memory_id" value="<?php echo (int)$memory['id']; ?>">
                    <input type="hidden" name="back" value="<?php echo e(self_url()); ?>">
                    <button type="submit" class="btn <?php echo $isFav ? 'btn-fav-on' : 'btn-soft'; ?>">
                        <?php echo icon('heart', 16); ?> <?php echo $isFav ? 'Favorited' : 'Add to favorites'; ?>
                    </button>
                </form>

                <a href="edit_memory.php?id=<?php echo (int)$memory['id']; ?>" class="btn btn-soft"><?php echo icon('edit', 16); ?> Edit</a>

                <button type="button" class="btn btn-soft" onclick="window.print()"><?php echo icon('printer', 16); ?> Print</button>

                <form method="POST" action="delete_memory.php" data-confirm="Delete this memory forever?">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int)$memory['id']; ?>">
                    <button type="submit" class="btn btn-danger-soft"><?php echo icon('trash', 16); ?> Delete</button>
                </form>
            </div>
        </div>
    </article>

    <nav class="mv-nav no-print">
        <?php if ($newer): ?>
            <a href="memory.php?id=<?php echo (int)$newer['id']; ?>" class="mv-nav-link">
                <span><?php echo icon('left', 16); ?> Newer</span>
                <strong><?php echo e($newer['title']); ?></strong>
            </a>
        <?php else: ?><span></span><?php endif; ?>

        <?php if ($older): ?>
            <a href="memory.php?id=<?php echo (int)$older['id']; ?>" class="mv-nav-link to-right">
                <span>Older <?php echo icon('right', 16); ?></span>
                <strong><?php echo e($older['title']); ?></strong>
            </a>
        <?php endif; ?>
    </nav>

<?php endif; ?>

<?php require 'includes/footer.php'; ?>
