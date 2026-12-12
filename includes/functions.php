<?php
/**
 * Before I Forget — shared helpers.
 * Every page starts with:  require_once 'includes/functions.php';
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';

// Change this to your own timezone if needed.
date_default_timezone_set('Asia/Hebron');

define('APP_NAME', 'Before I Forget');
define('ROOT_DIR', dirname(__DIR__));

/* ------------------------------------------------------------------
   Moods (one place to change them for the whole site)
------------------------------------------------------------------ */
const MOODS = [
    'Happy'     => ['emoji' => '😊', 'class' => 'mood-peach'],
    'Loved'     => ['emoji' => '🥰', 'class' => 'mood-rose'],
    'Grateful'  => ['emoji' => '🙏', 'class' => 'mood-green'],
    'Excited'   => ['emoji' => '✨', 'class' => 'mood-yellow'],
    'Peaceful'  => ['emoji' => '🌿', 'class' => 'mood-sage'],
    'Nostalgic' => ['emoji' => '🌸', 'class' => 'mood-lilac'],
    'Proud'     => ['emoji' => '🌟', 'class' => 'mood-sky'],
    'Sad'       => ['emoji' => '🌧️', 'class' => 'mood-blue'],
];

/* SQL condition: memory is not a sealed time capsule */
const UNLOCKED_SQL = '(unlock_date IS NULL OR unlock_date <= CURDATE())';

/* ------------------------------------------------------------------
   Upload rules
   (MediaRecorder recordings are often detected as video/webm or
    video/mp4 even when they only contain audio, so they are allowed.)
------------------------------------------------------------------ */
const IMAGE_TYPES = [
    'image/jpeg' => 'jpg', 'image/png' => 'png',
    'image/webp' => 'webp', 'image/gif' => 'gif',
];
const AUDIO_TYPES = [
    'audio/webm' => 'webm', 'video/webm' => 'webm',
    'audio/ogg' => 'ogg', 'application/ogg' => 'ogg',
    'audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a', 'video/mp4' => 'm4a',
    'audio/x-m4a' => 'm4a', 'audio/aac' => 'aac',
    'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/wave' => 'wav',
];
const VIDEO_TYPES = [
    'video/mp4' => 'mp4', 'video/webm' => 'webm',
    'video/quicktime' => 'mov', 'video/ogg' => 'ogv',
];
const MEDIA_RULES = [
    'image' => ['fields' => ['memory_image'], 'folder' => 'memories',
                'types' => IMAGE_TYPES, 'max' => 5 * 1024 * 1024, 'label' => 'photo'],
    'audio' => ['fields' => ['memory_audio_record', 'memory_audio_upload'], 'folder' => 'audio',
                'types' => AUDIO_TYPES, 'max' => 10 * 1024 * 1024, 'label' => 'audio'],
    'video' => ['fields' => ['memory_video'], 'folder' => 'videos',
                'types' => VIDEO_TYPES, 'max' => 50 * 1024 * 1024, 'label' => 'video'],
];

/* ------------------------------------------------------------------
   Basics
------------------------------------------------------------------ */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function require_login(): int
{
    $id = current_user_id();
    if (!$id) {
        redirect('login.php');
    }
    return $id;
}

/** The current page + query string, e.g. "dashboard.php?page=2" */
function self_url(): string
{
    $uri  = $_SERVER['REQUEST_URI'] ?? '';
    $path = basename((string)parse_url($uri, PHP_URL_PATH));
    if (substr($path, -4) !== '.php') {
        $path = 'index.php';
    }
    $query = parse_url($uri, PHP_URL_QUERY);
    return $path . ($query ? '?' . $query : '');
}

/** A safe local page to go back to (prevents open redirects). */
function safe_back(string $fallback = 'dashboard.php'): string
{
    $back = $_POST['back'] ?? $_GET['back'] ?? '';
    if (is_string($back) && preg_match('/^[a-z_]+\.php(\?[^\s<>"\'\\\\]*)?$/i', $back)) {
        return $back;
    }
    return $fallback;
}

/* ------------------------------------------------------------------
   Flash messages (shown once after a redirect)
------------------------------------------------------------------ */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* ------------------------------------------------------------------
   CSRF protection — add csrf_field() to every POST form
------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    // PHP empties $_POST when the upload is bigger than post_max_size
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'That upload was too large for the server. Please try a smaller file.');
        redirect(self_url());
    }
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        flash('error', 'Your session expired. Please try again.');
        redirect(self_url());
    }
}

/* ------------------------------------------------------------------
   Dates
------------------------------------------------------------------ */
function today(): string
{
    return date('Y-m-d');
}

function is_valid_date($date): bool
{
    if (!is_string($date)) {
        return false;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function nice_date(?string $date, string $format = 'F j, Y'): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : $date;
}

function plural(int $n, string $word): string
{
    return $n . ' ' . $word . ($n === 1 ? '' : 's');
}

/** "3 years ago", "Yesterday", "Today" */
function time_ago(string $date): string
{
    $then = new DateTime(substr($date, 0, 10));
    $now  = new DateTime('today');
    $diff = $now->diff($then);

    if ($diff->days === 0) return 'Today';
    if ($diff->invert === 0) return 'In ' . plural((int)$diff->days, 'day');
    if ($diff->y) return plural($diff->y, 'year') . ' ago';
    if ($diff->m) return plural($diff->m, 'month') . ' ago';
    if ($diff->days >= 7) return plural(intdiv((int)$diff->days, 7), 'week') . ' ago';
    return $diff->days === 1 ? 'Yesterday' : plural((int)$diff->days, 'day') . ' ago';
}

function days_until(string $date): int
{
    return (int)(new DateTime('today'))->diff(new DateTime($date))->format('%r%a');
}

function greeting(): string
{
    $h = (int)date('G');
    if ($h < 5)  return 'Good night';
    if ($h < 12) return 'Good morning';
    if ($h < 18) return 'Good afternoon';
    return 'Good evening';
}

/* ------------------------------------------------------------------
   Memories
------------------------------------------------------------------ */
function is_locked(array $memory): bool
{
    return !empty($memory['unlock_date']) && $memory['unlock_date'] > today();
}

function mood_class(?string $mood): string
{
    return MOODS[$mood]['class'] ?? 'mood-neutral';
}

function mood_emoji(?string $mood): string
{
    return MOODS[$mood]['emoji'] ?? '✿';
}

function favorite_ids(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT memory_id FROM favorites WHERE user_id = ?');
    $stmt->execute([$userId]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** How many days in a row (ending today or yesterday) the user saved a memory. */
function writing_streak(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare(
        'SELECT DISTINCT DATE(created_at) AS d FROM memories
         WHERE user_id = ? ORDER BY d DESC LIMIT 400'
    );
    $stmt->execute([$userId]);
    $days = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!$days) {
        return 0;
    }

    $cursor = new DateTime('today');
    if ($days[0] !== $cursor->format('Y-m-d')) {
        $cursor->modify('-1 day');
        if ($days[0] !== $cursor->format('Y-m-d')) {
            return 0;
        }
    }

    $streak = 0;
    foreach ($days as $day) {
        if ($day !== $cursor->format('Y-m-d')) {
            break;
        }
        $streak++;
        $cursor->modify('-1 day');
    }
    return $streak;
}

/* ------------------------------------------------------------------
   Uploads
------------------------------------------------------------------ */
function has_upload(string $field): bool
{
    return isset($_FILES[$field]['error'])
        && !is_array($_FILES[$field]['error'])
        && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE;
}

/** Returns [path|null, errorMessage|null] */
function upload_media(string $field, array $rule): array
{
    if (!has_upload($field)) {
        return [null, null];
    }
    $file  = $_FILES[$field];
    $label = $rule['label'];

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return [null, "Your $label is too large for the server."];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, "The $label upload failed. Please try again."];
    }
    if ($file['size'] > $rule['max']) {
        return [null, sprintf('Your %s must be smaller than %d MB.', $label, $rule['max'] / 1048576)];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($rule['types'][$mime])) {
        return [null, "This $label format isn't supported."];
    }

    $dir = ROOT_DIR . '/uploads/' . $rule['folder'] . '/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return [null, 'Could not create the upload folder.'];
    }

    $name = bin2hex(random_bytes(16)) . '.' . $rule['types'][$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        return [null, 'Could not save the uploaded file.'];
    }
    return ['uploads/' . $rule['folder'] . '/' . $name, null];
}

/** Deletes a file only if it really lives inside /uploads. */
function delete_media(?string $path): void
{
    if (!$path) {
        return;
    }
    $base = realpath(ROOT_DIR . '/uploads');
    $full = realpath(ROOT_DIR . '/' . $path);
    if ($base && $full && strpos($full, $base . DIRECTORY_SEPARATOR) === 0 && is_file($full)) {
        unlink($full);
    }
}

/**
 * Validates the add/edit memory form and handles all uploads.
 * $existing = the current memory row when editing, null when adding.
 *
 * Returns ['ok' => bool, 'error' => string, 'data' => [...],
 *          'new_files' => [...], 'old_files' => [...]]
 */
function handle_memory_post(?array $existing): array
{
    $data = [
        'title'       => trim((string)($_POST['title'] ?? '')),
        'description' => trim((string)($_POST['description'] ?? '')),
        'memory_date' => (string)($_POST['memory_date'] ?? ''),
        'mood'        => (string)($_POST['mood'] ?? ''),
        'unlock_date' => trim((string)($_POST['unlock_date'] ?? '')),
    ];
    $fail = function (string $msg) use (&$data) {
        return ['ok' => false, 'error' => $msg, 'data' => $data, 'new_files' => [], 'old_files' => []];
    };

    if ($data['title'] === '' || $data['memory_date'] === '' || $data['mood'] === '') {
        return $fail('Please fill in the title, date and mood.');
    }
    if (mb_strlen($data['title']) > 200) {
        return $fail('The title can be at most 200 characters.');
    }
    if (mb_strlen($data['description']) > 10000) {
        return $fail('The story can be at most 10,000 characters.');
    }
    if (!is_valid_date($data['memory_date'])) {
        return $fail('Please choose a valid date.');
    }
    if ($data['memory_date'] > today()) {
        return $fail("A memory can't be in the future — try a time capsule instead!");
    }
    if (!isset(MOODS[$data['mood']])) {
        return $fail('Please choose one of the moods.');
    }

    if ($data['unlock_date'] === '') {
        $data['unlock_date'] = null;
    } elseif ($data['unlock_date'] !== ($existing['unlock_date'] ?? null)) {
        if (!is_valid_date($data['unlock_date']) || $data['unlock_date'] <= today()) {
            return $fail('A time capsule must open on a future date.');
        }
    }

    if (has_upload('memory_audio_upload') && has_upload('memory_audio_record')) {
        return $fail('Please upload an audio file OR record your voice, not both.');
    }

    $paths = [
        'image' => $existing['image_path'] ?? null,
        'audio' => $existing['audio_path'] ?? null,
        'video' => $existing['video_path'] ?? null,
    ];
    $newFiles = [];
    $oldFiles = [];

    foreach (MEDIA_RULES as $key => $rule) {
        $field = null;
        foreach ($rule['fields'] as $f) {
            if (has_upload($f)) {
                $field = $f;
                break;
            }
        }

        if ($field) {
            [$path, $error] = upload_media($field, $rule);
            if ($error) {
                array_map('delete_media', $newFiles);
                return $fail($error);
            }
            $newFiles[] = $path;
            if ($paths[$key]) {
                $oldFiles[] = $paths[$key];
            }
            $paths[$key] = $path;
        } elseif (!empty($_POST['remove_' . $key]) && $paths[$key]) {
            $oldFiles[] = $paths[$key];
            $paths[$key] = null;
        }
    }

    $data['image_path'] = $paths['image'];
    $data['audio_path'] = $paths['audio'];
    $data['video_path'] = $paths['video'];

    return ['ok' => true, 'error' => '', 'data' => $data, 'new_files' => $newFiles, 'old_files' => $oldFiles];
}

/* ------------------------------------------------------------------
   Icons (inline SVG, no library needed)
------------------------------------------------------------------ */
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'book'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5z"/><path d="M4 19.5V21h16"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'heart'    => '<path d="M12 20s-7-4.4-9.2-8.6C1.3 8.3 3.2 4.5 6.8 4.5c2.1 0 3.6 1.2 5.2 3 1.6-1.8 3.1-3 5.2-3 3.6 0 5.5 3.8 4 6.9C19 15.6 12 20 12 20z"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'moon'     => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>',
        'sun'      => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
        'lock'     => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'shuffle'  => '<path d="M16 3h5v5M4 20L21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>',
        'edit'     => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash'    => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
        'left'     => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'right'    => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'printer'  => '<path d="M6 9V2h12v7"/><rect x="6" y="14" width="12" height="8"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>',
        'sparkles' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 16l.7 1.8 1.8.7-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7z"/>',
        'image'    => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/>',
        'mic'      => '<rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0M12 17v5"/>',
        'video'    => '<rect x="2" y="6" width="14" height="12" rx="2"/><path d="M16 10l6-4v12l-6-4z"/>',
        'flame'    => '<path d="M12 22c4 0 7-3 7-7 0-4-3-6-4-10-2 2-3 4-3 6-1-1-2-2-2-4-2 2-5 5-5 8 0 4 3 7 7 7z"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
        'x'        => '<path d="M18 6L6 18M6 6l12 12"/>',
        'eye'      => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'key'      => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>',
        'stop'     => '<rect x="6" y="6" width="12" height="12" rx="2"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . $p . '</svg>';
}
