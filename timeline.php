<?php
require_once 'includes/functions.php';

$user_id = require_login();

$stmt = $pdo->prepare(
    "SELECT id, title, description, memory_date, mood, image_path, audio_path, video_path
     FROM memories
     WHERE user_id = ? AND " . UNLOCKED_SQL . "
     ORDER BY memory_date DESC, id DESC"
);
$stmt->execute([$user_id]);

// Group memories by year, then by month
$years = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
    $y = substr($m['memory_date'], 0, 4);
    $mo = nice_date($m['memory_date'], 'F');
    $years[$y][$mo][] = $m;
}

$pageTitle  = 'Timeline | Before I Forget';
$activePage = 'timeline';
require 'includes/header.php';
?>

<div class="page-head reveal">
    <span class="eyebrow"><?php echo icon('clock', 14); ?> Your life, in order</span>
    <h1 class="display-sm">The <em>timeline</em></h1>
    <p class="lead">Scroll back through the years, one memory at a time.</p>

    <?php if ($years): ?>
        <div class="year-chips">
            <?php foreach ($years as $y => $months): ?>
                <a href="#y<?php echo e($y); ?>" class="chip"><?php echo e($y); ?>
                    <small><?php echo array_sum(array_map('count', $months)); ?></small></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!$years): ?>
    <div class="empty card reveal">
        <div class="empty-icon">🕰️</div>
        <h3>Your timeline is empty</h3>
        <p>Add a few memories and watch your story take shape.</p>
        <a href="add_memory.php" class="btn btn-primary">Add a memory</a>
    </div>
<?php else: ?>
    <div class="timeline">
        <?php foreach ($years as $y => $months): ?>
            <section class="tl-year" id="y<?php echo e($y); ?>">
                <h2 class="tl-year-head"><?php echo e($y); ?></h2>

                <?php foreach ($months as $monthName => $items): ?>
                    <div class="tl-month">
                        <h3 class="tl-month-head"><?php echo e($monthName); ?></h3>

                        <?php foreach ($items as $m): ?>
                            <a href="memory.php?id=<?php echo (int)$m['id']; ?>" class="tl-item reveal">
                                <span class="tl-dot <?php echo mood_class($m['mood']); ?>"></span>
                                <div class="tl-card card">
                                    <div class="tl-thumb <?php echo mood_class($m['mood']); ?>">
                                        <?php if (!empty($m['image_path'])): ?>
                                            <img src="<?php echo e($m['image_path']); ?>" alt="" loading="lazy">
                                        <?php else: ?>
                                            <span><?php echo mood_emoji($m['mood']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="tl-info">
                                        <span class="tl-date"><?php echo e(nice_date($m['memory_date'], 'D, M j')); ?></span>
                                        <h4><?php echo e($m['title']); ?></h4>
                                        <p><?php echo e(mb_strimwidth((string)$m['description'], 0, 110, '…')); ?></p>
                                        <div class="tl-tags">
                                            <span class="mood-pill <?php echo mood_class($m['mood']); ?>"><?php echo mood_emoji($m['mood']) . ' ' . e($m['mood']); ?></span>
                                            <?php if (!empty($m['audio_path'])): ?><span class="badge-soft"><?php echo icon('mic', 13); ?></span><?php endif; ?>
                                            <?php if (!empty($m['video_path'])): ?><span class="badge-soft"><?php echo icon('video', 13); ?></span><?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
