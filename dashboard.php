<?php
require_once 'includes/functions.php';

$user_id  = require_login();
$username = $_SESSION['username'] ?? 'Friend';

$favoriteIds   = favorite_ids($pdo, $user_id);
$favoriteCount = count($favoriteIds);

/* ---------- Statistics ---------- */
$statStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            SUM(image_path IS NOT NULL AND image_path <> '') AS photos,
            SUM(unlock_date IS NOT NULL AND unlock_date > CURDATE()) AS capsules
     FROM memories WHERE user_id = ?"
);
$statStmt->execute([$user_id]);
$stats = array_map('intval', $statStmt->fetch(PDO::FETCH_ASSOC));
$streak = writing_streak($pdo, $user_id);

/* ---------- Hero photo fan (3 latest photos) ---------- */
$fanStmt = $pdo->prepare(
    "SELECT image_path, title FROM memories
     WHERE user_id = ? AND image_path IS NOT NULL AND image_path <> '' AND " . UNLOCKED_SQL . "
     ORDER BY memory_date DESC, id DESC LIMIT 3"
);
$fanStmt->execute([$user_id]);
$fanPhotos = $fanStmt->fetchAll(PDO::FETCH_ASSOC);

/* ---------- On this day (same day, past years) ---------- */
$otdStmt = $pdo->prepare(
    "SELECT * FROM memories
     WHERE user_id = ? AND MONTH(memory_date) = ? AND DAY(memory_date) = ?
       AND YEAR(memory_date) < ? AND " . UNLOCKED_SQL . "
     ORDER BY memory_date DESC LIMIT 6"
);
$otdStmt->execute([$user_id, (int)date('n'), (int)date('j'), (int)date('Y')]);
$onThisDay = $otdStmt->fetchAll(PDO::FETCH_ASSOC);

/* ---------- Memory of the day (changes every day) ---------- */
$motdStmt = $pdo->prepare(
    "SELECT * FROM memories
     WHERE user_id = ? AND " . UNLOCKED_SQL . "
     ORDER BY (image_path IS NOT NULL AND image_path <> '') DESC, RAND(" . (int)date('Ymd') . ")
     LIMIT 1"
);
$motdStmt->execute([$user_id]);
$memoryOfDay = $motdStmt->fetch(PDO::FETCH_ASSOC);

/* ---------- Mood chart ---------- */
$moodStmt = $pdo->prepare(
    "SELECT mood, COUNT(*) AS total FROM memories
     WHERE user_id = ? AND mood <> '' GROUP BY mood ORDER BY total DESC"
);
$moodStmt->execute([$user_id]);
$moodStats = $moodStmt->fetchAll(PDO::FETCH_ASSOC);
$moodMax   = $moodStats ? (int)$moodStats[0]['total'] : 1;

/* ---------- Sealed time capsules ---------- */
$capStmt = $pdo->prepare(
    "SELECT id, title, unlock_date, created_at FROM memories
     WHERE user_id = ? AND unlock_date > CURDATE()
     ORDER BY unlock_date ASC LIMIT 6"
);
$capStmt->execute([$user_id]);
$capsules = $capStmt->fetchAll(PDO::FETCH_ASSOC);

/* ---------- Collection: search, filter, sort, pagination ---------- */
$search    = trim((string)($_GET['search'] ?? ''));
$mood      = isset(MOODS[$_GET['mood'] ?? '']) ? $_GET['mood'] : '';
$sort      = in_array($_GET['sort'] ?? '', ['newest', 'oldest', 'title'], true) ? $_GET['sort'] : 'newest';
$media     = in_array($_GET['media'] ?? '', ['photo', 'audio', 'video'], true) ? $_GET['media'] : '';
$onlyFav   = !empty($_GET['fav']);
$perPage   = 9;
$page      = max(1, (int)($_GET['page'] ?? 1));

$where  = 'user_id = ? AND ' . UNLOCKED_SQL;
$params = [$user_id];

if ($search !== '') {
    $where   .= ' AND (title LIKE ? OR description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($mood !== '') {
    $where   .= ' AND mood = ?';
    $params[] = $mood;
}
if ($media !== '') {
    $col    = ['photo' => 'image_path', 'audio' => 'audio_path', 'video' => 'video_path'][$media];
    $where .= " AND $col IS NOT NULL AND $col <> ''";
}
if ($onlyFav) {
    $where   .= ' AND id IN (SELECT memory_id FROM favorites WHERE user_id = ?)';
    $params[] = $user_id;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM memories WHERE $where");
$countStmt->execute($params);
$found      = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($found / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$orderBy = [
    'newest' => 'memory_date DESC, id DESC',
    'oldest' => 'memory_date ASC, id ASC',
    'title'  => 'title ASC',
][$sort];

$listStmt = $pdo->prepare("SELECT * FROM memories WHERE $where ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
$listStmt->execute($params);
$memories = $listStmt->fetchAll(PDO::FETCH_ASSOC);

$filtering = $search !== '' || $mood !== '' || $media !== '' || $onlyFav;

function page_link(int $p): string
{
    $q = $_GET;
    $q['page'] = $p;
    return 'dashboard.php?' . http_build_query($q) . '#collection';
}

/* ---------- Little daily quote ---------- */
$quotes = [
    'Small moments become the big memories.',
    'Write it down — future you is listening.',
    'Today is tomorrow’s favorite story.',
    'Some days are worth keeping forever.',
    'Collect moments, not things.',
    'The ordinary days are the ones you’ll miss.',
    'A memory saved is a memory kept.',
];
$quote = $quotes[(int)date('z') % count($quotes)];

$pageTitle  = 'My Journal | Before I Forget';
$activePage = 'dashboard';
require 'includes/header.php';
?>

<!-- ===================== HERO ===================== -->
<section class="dash-hero reveal">
    <div class="dash-hero-copy">
        <span class="eyebrow"><?php echo date('l, F j'); ?></span>
        <h1 class="display"><?php echo greeting(); ?>, <em><?php echo e($username); ?></em>.</h1>
        <p class="lead">“<?php echo e($quote); ?>”</p>

        <div class="hero-actions">
            <a href="add_memory.php" class="btn btn-primary btn-lg"><?php echo icon('plus', 18); ?> Save a new memory</a>
            <a href="random.php" class="btn btn-ghost btn-lg"><?php echo icon('shuffle', 18); ?> Surprise me</a>
        </div>
    </div>

    <div class="hero-fan" aria-hidden="true">
        <?php for ($i = 0; $i < 3; $i++): ?>
            <figure class="polaroid fan-<?php echo $i + 1; ?>">
                <?php if (isset($fanPhotos[$i])): ?>
                    <img src="<?php echo e($fanPhotos[$i]['image_path']); ?>" alt="">
                    <figcaption><?php echo e(mb_strimwidth($fanPhotos[$i]['title'], 0, 22, '…')); ?></figcaption>
                <?php else: ?>
                    <div class="ph ph-<?php echo $i + 1; ?>"><?php echo ['🌷', '📷', '✨'][$i]; ?></div>
                    <figcaption><?php echo ['your story', 'starts here', 'one day'][$i]; ?></figcaption>
                <?php endif; ?>
            </figure>
        <?php endfor; ?>
    </div>
</section>

<!-- ===================== STATS ===================== -->
<section class="stats">
    <div class="stat card reveal">
        <div class="stat-icon"><?php echo icon('book', 22); ?></div>
        <div><strong class="stat-value" data-count-up="<?php echo $stats['total']; ?>"><?php echo $stats['total']; ?></strong>
            <span class="stat-label">Memories collected</span></div>
    </div>
    <div class="stat card reveal">
        <div class="stat-icon"><?php echo icon('image', 22); ?></div>
        <div><strong class="stat-value" data-count-up="<?php echo $stats['photos']; ?>"><?php echo $stats['photos']; ?></strong>
            <span class="stat-label">Moments with photos</span></div>
    </div>
    <div class="stat card reveal">
        <div class="stat-icon"><?php echo icon('heart', 22); ?></div>
        <div><strong class="stat-value" data-count-up="<?php echo $favoriteCount; ?>"><?php echo $favoriteCount; ?></strong>
            <span class="stat-label">Favorite moments</span></div>
    </div>
    <div class="stat card reveal stat-streak">
        <div class="stat-icon"><?php echo icon('flame', 22); ?></div>
        <div><strong class="stat-value" data-count-up="<?php echo $streak; ?>"><?php echo $streak; ?></strong>
            <span class="stat-label">Day streak <?php echo $streak >= 3 ? '🔥' : ''; ?></span></div>
    </div>
</section>

<!-- ===================== ON THIS DAY ===================== -->
<?php if ($onThisDay): ?>
<section class="section otd reveal">
    <div class="section-head">
        <div>
            <span class="eyebrow"><?php echo icon('sparkles', 14); ?> On this day</span>
            <h2 class="h2">Remember <em><?php echo date('F j'); ?></em>?</h2>
        </div>
    </div>
    <div class="otd-strip">
        <?php foreach ($onThisDay as $m): ?>
            <a href="memory.php?id=<?php echo (int)$m['id']; ?>" class="otd-card">
                <div class="otd-photo <?php echo mood_class($m['mood']); ?>">
                    <?php if (!empty($m['image_path'])): ?>
                        <img src="<?php echo e($m['image_path']); ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <span><?php echo mood_emoji($m['mood']); ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <span class="otd-years"><?php echo e(time_ago($m['memory_date'])); ?></span>
                    <h3><?php echo e($m['title']); ?></h3>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ===================== MEMORY OF THE DAY + MOODS ===================== -->
<section class="split">

    <div class="featured card reveal">
        <?php if ($memoryOfDay): ?>
            <div class="featured-photo <?php echo mood_class($memoryOfDay['mood']); ?>">
                <?php if (!empty($memoryOfDay['image_path'])): ?>
                    <img src="<?php echo e($memoryOfDay['image_path']); ?>" alt="">
                <?php else: ?>
                    <span><?php echo mood_emoji($memoryOfDay['mood']); ?></span>
                <?php endif; ?>
            </div>
            <div class="featured-body">
                <span class="eyebrow">✦ Memory of the day</span>
                <h3 class="h3"><?php echo e($memoryOfDay['title']); ?></h3>
                <p class="featured-date"><?php echo e(nice_date($memoryOfDay['memory_date'])); ?> · <?php echo e(time_ago($memoryOfDay['memory_date'])); ?></p>
                <p class="featured-text"><?php echo e(mb_strimwidth((string)$memoryOfDay['description'], 0, 200, '…')); ?></p>
                <a href="memory.php?id=<?php echo (int)$memoryOfDay['id']; ?>" class="text-link">Revisit this memory <?php echo icon('right', 16); ?></a>
            </div>
        <?php else: ?>
            <div class="empty empty-inline">
                <div class="empty-icon">🌷</div>
                <h3>Your first memory is waiting</h3>
                <p>Save a moment and it can appear here as your memory of the day.</p>
                <a href="add_memory.php" class="btn btn-primary">Create your first memory</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="mood-card card reveal">
        <span class="eyebrow">The feelings behind your stories</span>
        <h3 class="h3">Your mood map</h3>

        <?php if ($moodStats): ?>
            <div class="mood-chart">
                <?php foreach ($moodStats as $row): ?>
                    <?php $pct = round((int)$row['total'] / max(1, $stats['total']) * 100); ?>
                    <a class="mood-row <?php echo mood_class($row['mood']); ?>"
                       href="dashboard.php?mood=<?php echo urlencode($row['mood']); ?>#collection">
                        <span class="mood-row-label"><?php echo mood_emoji($row['mood']); ?> <?php echo e($row['mood']); ?></span>
                        <span class="mood-bar"><span class="mood-fill" style="--w: <?php echo round((int)$row['total'] / $moodMax * 100); ?>%"></span></span>
                        <span class="mood-row-count"><?php echo (int)$row['total']; ?> <small><?php echo $pct; ?>%</small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted">Your feelings will appear here as you add memories.</p>
        <?php endif; ?>
    </div>
</section>

<!-- ===================== TIME CAPSULES ===================== -->
<?php if ($capsules): ?>
<section class="section reveal">
    <div class="section-head">
        <div>
            <span class="eyebrow"><?php echo icon('lock', 14); ?> Sealed for later</span>
            <h2 class="h2">Your time <em>capsules</em></h2>
        </div>
    </div>
    <div class="capsule-strip">
        <?php foreach ($capsules as $c): ?>
            <a href="memory.php?id=<?php echo (int)$c['id']; ?>" class="capsule-card">
                <div class="capsule-lock"><?php echo icon('lock', 22); ?></div>
                <h3><?php echo e($c['title']); ?></h3>
                <p>Opens <?php echo e(nice_date($c['unlock_date'])); ?></p>
                <span class="capsule-days"><?php echo plural(days_until($c['unlock_date']), 'day'); ?> to go</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- ===================== COLLECTION ===================== -->
<section class="section" id="collection">
    <div class="section-head">
        <div>
            <span class="eyebrow">Your story, in one place</span>
            <h2 class="h2">My memory <em>collection</em></h2>
        </div>
        <a href="add_memory.php" class="btn btn-soft"><?php echo icon('plus', 16); ?> Add a memory</a>
    </div>

    <form method="GET" action="dashboard.php#collection" class="toolbar card">
        <div class="search-input">
            <?php echo icon('search', 18); ?>
            <input type="search" name="search" placeholder="Search your memories…  (press / )"
                   value="<?php echo e($search); ?>" data-search>
        </div>

        <select name="mood" aria-label="Mood">
            <option value="">All moods</option>
            <?php foreach (MOODS as $name => $m): ?>
                <option value="<?php echo e($name); ?>" <?php echo $mood === $name ? 'selected' : ''; ?>>
                    <?php echo $m['emoji'] . ' ' . e($name); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="media" aria-label="Media">
            <option value="">Any media</option>
            <option value="photo" <?php echo $media === 'photo' ? 'selected' : ''; ?>>📷 With photo</option>
            <option value="audio" <?php echo $media === 'audio' ? 'selected' : ''; ?>>🎙️ With audio</option>
            <option value="video" <?php echo $media === 'video' ? 'selected' : ''; ?>>🎬 With video</option>
        </select>

        <select name="sort" aria-label="Sort">
            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest first</option>
            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest first</option>
            <option value="title"  <?php echo $sort === 'title'  ? 'selected' : ''; ?>>A → Z</option>
        </select>

        <label class="chip-check">
            <input type="checkbox" name="fav" value="1" <?php echo $onlyFav ? 'checked' : ''; ?>>
            <span><?php echo icon('heart', 15); ?> Favorites</span>
        </label>

        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($filtering): ?>
            <a href="dashboard.php#collection" class="btn btn-ghost">Reset</a>
        <?php endif; ?>
    </form>

    <?php if ($filtering): ?>
        <p class="results-note"><?php echo $found === 1 ? '1 memory' : $found . ' memories'; ?> found</p>
    <?php endif; ?>

    <?php if (!$memories): ?>
        <div class="empty card">
            <div class="empty-icon"><?php echo $filtering ? '🔍' : '♡'; ?></div>
            <h3><?php echo $filtering ? 'No memories found' : 'Your story starts here'; ?></h3>
            <p><?php echo $filtering ? 'Try another search or a different filter.' : 'Save your first moment and give it a place to stay.'; ?></p>
            <?php if (!$filtering): ?>
                <a href="add_memory.php" class="btn btn-primary">Create your first memory</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="memory-grid">
            <?php foreach ($memories as $memory): ?>
                <?php include 'includes/memory_card.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Pages">
                <?php if ($page > 1): ?>
                    <a href="<?php echo e(page_link($page - 1)); ?>" class="page-btn"><?php echo icon('left', 16); ?></a>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="<?php echo e(page_link($p)); ?>" class="page-btn <?php echo $p === $page ? 'is-active' : ''; ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?php echo e(page_link($page + 1)); ?>" class="page-btn"><?php echo icon('right', 16); ?></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
