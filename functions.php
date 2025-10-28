<?php
// functions.php
require_once __DIR__ . '/db.php';
session_start();

// --- Auth helpers
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// --- Slug generation that ensures uniqueness
function slugify($text) {
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    $text = preg_replace('~[^\\pL0-9]+~u', '-', $text);
    $text = trim($text, '-');
    $text = strtolower($text);
    $text = preg_replace('~-+~', '-', $text);
    if (empty($text)) $text = substr(md5(uniqid('', true)), 0, 8);
    return $text;
}
function generate_unique_slug($pdo, $title) {
    $base = slugify($title);
    $slug = $base;
    $i = 1;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE slug = ?");
    while (true) {
        $stmt->execute([$slug]);
        if ($stmt->fetchColumn() == 0) return $slug;
        $slug = $base . '-' . $i;
        $i++;
    }
}

// --- Daily post count per user
function count_posts_today($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE user_id = ? AND DATE(created_at) = CURDATE()");
    $stmt->execute([$user_id]);
    return (int)$stmt->fetchColumn();
}

// --- Simple file cache helpers
function cache_get($key, $ttl = 3600) {
    $file = __DIR__ . '/cache/' . sha1($key) . '.html';
    if (!file_exists($file)) return false;
    if (time() - filemtime($file) > $ttl) return false;
    return file_get_contents($file);
}
function cache_set($key, $html) {
    $file = __DIR__ . '/cache/' . sha1($key) . '.html';
    file_put_contents($file, $html);
}
function cache_delete_all() {
    foreach (glob(__DIR__ . '/cache/*.html') as $f) { @unlink($f); }
}
function cache_delete_by_slug($slug) {
    // delete both post page cache and index pages might be stale, so simple: clear all
    cache_delete_all();
}

// --- Image validation
function validate_and_move_image($file, $upload_dir = 'uploads') {
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;

    if ($file['error'] !== UPLOAD_ERR_OK) return null;

    $allowed_ext = ['jpg','jpeg','png','gif'];
    $max_size = 5 * 1024 * 1024; // 5MB

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $ext_map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif'
    ];
    if (!isset($ext_map[$mime])) return null;
    $ext = $ext_map[$mime];
    if (!in_array($ext, $allowed_ext)) return null;
    if ($file['size'] > $max_size) return null;

    $name = uniqid('img_', true) . '.' . $ext;
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $upload_dir . '/' . $name)) return null;
    return $name;
}
