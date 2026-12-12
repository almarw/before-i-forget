<?php
/**
 * Shared page header. Before including it, a page can set:
 *   $pageTitle  — browser tab title
 *   $activePage — dashboard | timeline | add | calendar | favorites | profile
 *   $bodyClass  — extra class on <body>
 */
$pageTitle  = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$bodyClass  = $bodyClass ?? '';
$loggedIn   = current_user_id() !== null;

$navItems = [
    'dashboard' => ['dashboard.php',  'Journal',   'book'],
    'timeline'  => ['timeline.php',   'Timeline',  'clock'],
    'add'       => ['add_memory.php', 'New',       'plus'],
    'calendar'  => ['calendar.php',   'Calendar',  'calendar'],
    'favorites' => ['favorites.php',  'Favorites', 'heart'],
    'profile'   => ['profile.php',    'Profile',   'user'],
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($pageTitle); ?></title>
<meta name="description" content="Before I Forget — a private journal for the moments that matter.">

<script>
/* Apply the saved theme before the page paints (no white flash) */
(function () {
    try {
        var t = localStorage.getItem('bif-theme');
        if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', t);
    } catch (e) {}
})();
</script>

<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌸</text></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@500;700&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,700&family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;1,9..144,400;1,9..144,500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
</head>

<body class="<?php echo e($bodyClass); ?>">

<header class="topbar">
    <div class="topbar-inner">

        <a href="<?php echo $loggedIn ? 'dashboard.php' : 'index.php'; ?>" class="brand">
            <span class="brand-mark">✿</span>
            <span>Before I Forget<span class="brand-dot">.</span></span>
        </a>

        <?php if ($loggedIn): ?>
            <nav class="main-nav" aria-label="Main">
                <?php foreach ($navItems as $key => [$href, $label, $ic]): ?>
                    <a href="<?php echo $href; ?>"
                       class="nav-link <?php echo $key === 'add' ? 'nav-add' : ''; ?> <?php echo $activePage === $key ? 'is-active' : ''; ?>"
                       <?php echo $activePage === $key ? 'aria-current="page"' : ''; ?>
                       <?php echo $key === 'add' ? 'data-shortcut-new' : ''; ?>>
                        <?php echo icon($ic, 19); ?>
                        <span><?php echo $label; ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="top-actions">
                <a href="add_memory.php" class="btn btn-primary btn-sm desktop-only">
                    <?php echo icon('plus', 16); ?> New memory
                </a>
                <button type="button" class="btn-icon theme-toggle" data-theme-toggle aria-label="Toggle dark mode" title="Toggle dark mode">
                    <span class="icon-moon"><?php echo icon('moon'); ?></span>
                    <span class="icon-sun"><?php echo icon('sun'); ?></span>
                </button>
                <a href="logout.php" class="btn-icon" title="Log out" aria-label="Log out">
                    <?php echo icon('logout'); ?>
                </a>
            </div>
        <?php else: ?>
            <div class="top-actions">
                <a href="login.php" class="nav-text">Log in</a>
                <a href="register.php" class="btn btn-primary btn-sm">Create account</a>
                <button type="button" class="btn-icon theme-toggle" data-theme-toggle aria-label="Toggle dark mode">
                    <span class="icon-moon"><?php echo icon('moon'); ?></span>
                    <span class="icon-sun"><?php echo icon('sun'); ?></span>
                </button>
            </div>
        <?php endif; ?>

    </div>
</header>

<div class="flash-stack" aria-live="polite">
    <?php foreach (take_flashes() as $f): ?>
        <div class="flash flash-<?php echo e($f['type']); ?>" data-flash role="status">
            <span><?php echo e($f['msg']); ?></span>
            <button type="button" class="flash-close" data-flash-close aria-label="Dismiss"><?php echo icon('x', 16); ?></button>
        </div>
    <?php endforeach; ?>
</div>

<main class="page">
