<?php
require_once 'includes/functions.php';

$user_id = require_login();

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
$year  = isset($_GET['year'])  ? (int)$_GET['year']  : (int)date('Y');

if ($month < 1 || $month > 12 || $year < 1900 || $year > 2100) {
    $month = (int)date('n');
    $year  = (int)date('Y');
}

$firstDay    = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int)date('t', $firstDay);
$startDay    = (int)date('w', $firstDay);   // 0 = Sunday
$monthName   = date('F', $firstDay);

$start = sprintf('%04d-%02d-01', $year, $month);
$end   = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);

$stmt = $pdo->prepare(
    "SELECT id, title, memory_date, mood, image_path FROM memories
     WHERE user_id = ? AND memory_date BETWEEN ? AND ? AND " . UNLOCKED_SQL . "
     ORDER BY memory_date, id"
);
$stmt->execute([$user_id, $start, $end]);
$monthMemories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$byDay = [];
$moodCount = [];
foreach ($monthMemories as $m) {
    $byDay[(int)substr($m['memory_date'], 8, 2)][] = $m;
    $moodCount[$m['mood']] = ($moodCount[$m['mood']] ?? 0) + 1;
}
arsort($moodCount);
$topMood = $moodCount ? array_key_first($moodCount) : null;

$prev = $month === 1  ? [12, $year - 1] : [$month - 1, $year];
$next = $month === 12 ? [1, $year + 1]  : [$month + 1, $year];

$isThisMonth = $month === (int)date('n') && $year === (int)date('Y');
$todayNum    = (int)date('j');

$selectedDay = (int)($_GET['day'] ?? ($isThisMonth ? $todayNum : 0));
if ($selectedDay < 1 || $selectedDay > $daysInMonth) {
    $selectedDay = 0;
}

$pageTitle  = 'Calendar | Before I Forget';
$activePage = 'calendar';
require 'includes/header.php';
?>

<div class="page-head reveal">
    <span class="eyebrow"><?php echo icon('calendar', 14); ?> Every date holds a story</span>
    <h1 class="display-sm">Memory <em>calendar</em></h1>
</div>

<div class="cal-layout">

    <section class="cal card reveal">
        <div class="cal-head">
            <a class="btn-icon" href="?month=<?php echo $prev[0]; ?>&year=<?php echo $prev[1]; ?>" aria-label="Previous month"><?php echo icon('left'); ?></a>

            <div class="cal-title">
                <h2><?php echo e($monthName); ?> <em><?php echo $year; ?></em></h2>
                <?php if (!$isThisMonth): ?>
                    <a href="calendar.php" class="chip chip-sm">Today</a>
                <?php endif; ?>
            </div>

            <a class="btn-icon" href="?month=<?php echo $next[0]; ?>&year=<?php echo $next[1]; ?>" aria-label="Next month"><?php echo icon('right'); ?></a>
        </div>

        <div class="cal-grid">
            <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $wd): ?>
                <div class="cal-weekday"><?php echo $wd; ?></div>
            <?php endforeach; ?>

            <?php for ($i = 0; $i < $startDay; $i++): ?>
                <div class="cal-day is-empty"></div>
            <?php endfor; ?>

            <?php for ($day = 1; $day <= $daysInMonth; $day++):
                $items = $byDay[$day] ?? [];
                $photo = null;
                foreach ($items as $it) {
                    if (!empty($it['image_path'])) { $photo = $it['image_path']; break; }
                }
                $classes = ['cal-day'];
                if ($items) $classes[] = 'has-memory';
                if ($photo) $classes[] = 'has-photo';
                if ($isThisMonth && $day === $todayNum) $classes[] = 'is-today';
                if ($day === $selectedDay) $classes[] = 'is-selected';
            ?>
                <a href="?month=<?php echo $month; ?>&year=<?php echo $year; ?>&day=<?php echo $day; ?>"
                   class="<?php echo implode(' ', $classes); ?>"
                   <?php if ($photo): ?>style="background-image:url('<?php echo e($photo); ?>')"<?php endif; ?>>
                    <span class="cal-num"><?php echo $day; ?></span>
                    <?php if ($items): ?>
                        <span class="cal-dots">
                            <?php foreach (array_slice($items, 0, 3) as $it): ?>
                                <i class="cal-dot <?php echo mood_class($it['mood']); ?>"></i>
                            <?php endforeach; ?>
                            <?php if (count($items) > 3): ?><small>+<?php echo count($items) - 3; ?></small><?php endif; ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endfor; ?>
        </div>
    </section>

    <aside class="cal-side">

        <div class="card cal-summary reveal">
            <span class="eyebrow">This month</span>
            <div class="cal-summary-row">
                <div><strong><?php echo count($monthMemories); ?></strong><span><?php echo count($monthMemories) === 1 ? 'memory' : 'memories'; ?></span></div>
                <div><strong><?php echo count($byDay); ?></strong><span>days remembered</span></div>
                <div><strong><?php echo $topMood ? mood_emoji($topMood) : '—'; ?></strong><span><?php echo $topMood ? e($topMood) : 'no mood yet'; ?></span></div>
            </div>
        </div>

        <div class="card day-panel reveal">
            <?php if ($selectedDay): ?>
                <h3 class="h3"><?php echo e($monthName . ' ' . $selectedDay . ', ' . $year); ?></h3>

                <?php if (!empty($byDay[$selectedDay])): ?>
                    <div class="day-list">
                        <?php foreach ($byDay[$selectedDay] as $m): ?>
                            <a href="memory.php?id=<?php echo (int)$m['id']; ?>" class="day-item">
                                <span class="day-thumb <?php echo mood_class($m['mood']); ?>">
                                    <?php if (!empty($m['image_path'])): ?>
                                        <img src="<?php echo e($m['image_path']); ?>" alt="">
                                    <?php else: ?>
                                        <?php echo mood_emoji($m['mood']); ?>
                                    <?php endif; ?>
                                </span>
                                <span>
                                    <strong><?php echo e($m['title']); ?></strong>
                                    <small><?php echo mood_emoji($m['mood']) . ' ' . e($m['mood']); ?></small>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="muted">No memories saved on this day.</p>
                <?php endif; ?>

                <?php $dayDate = sprintf('%04d-%02d-%02d', $year, $month, $selectedDay); ?>
                <?php if ($dayDate <= today()): ?>
                    <a href="add_memory.php?date=<?php echo $dayDate; ?>" class="btn btn-soft btn-block"><?php echo icon('plus', 16); ?> Add a memory for this day</a>
                <?php endif; ?>
            <?php else: ?>
                <h3 class="h3">Pick a day</h3>
                <p class="muted">Choose a date to see what happened.</p>
            <?php endif; ?>
        </div>

        <div class="card mood-legend reveal">
            <span class="eyebrow">Mood colors</span>
            <div class="legend-list">
                <?php foreach (MOODS as $name => $m): ?>
                    <span><i class="cal-dot <?php echo $m['class']; ?>"></i> <?php echo e($name); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </aside>
</div>

<?php require 'includes/footer.php'; ?>
