<?php
require_once 'includes/functions.php';

$user_id = require_login();

$stmt = $pdo->prepare(
    "SELECT m.*, f.created_at AS favorited_at
     FROM favorites f
     INNER JOIN memories m ON m.id = f.memory_id AND m.user_id = f.user_id
     WHERE f.user_id = ? AND (m.unlock_date IS NULL OR m.unlock_date <= CURDATE())
     ORDER BY f.created_at DESC"
);
$stmt->execute([$user_id]);
$favorites   = $stmt->fetchAll(PDO::FETCH_ASSOC);
$favoriteIds = array_map(fn($m) => (int)$m['id'], $favorites);
$count       = count($favorites);

$pageTitle  = 'Favorites | Before I Forget';
$activePage = 'favorites';
require 'includes/header.php';
?>

<div class="page-head reveal">
    <span class="eyebrow"><?php echo icon('heart', 14); ?> Your personal collection</span>
    <h1 class="display-sm">My favorite <em>memories</em></h1>
    <p class="lead">Some moments deserve a special place in our hearts.</p>
    <span class="count-pill">♥ <?php echo $count; ?> <?php echo $count === 1 ? 'favorite' : 'favorites'; ?></span>
</div>

<?php if ($favorites): ?>
    <div class="memory-grid">
        <?php foreach ($favorites as $memory): ?>
            <?php include 'includes/memory_card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty card reveal">
        <div class="empty-icon">♡</div>
        <h3>No favorites yet</h3>
        <p>Tap the heart on any memory and it will appear here.</p>
        <a href="dashboard.php" class="btn btn-primary">Explore my memories</a>
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
