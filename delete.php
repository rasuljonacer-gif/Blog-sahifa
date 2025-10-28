<?php
// delete.php
require_once __DIR__ . '/functions.php';
if (!is_logged_in()) { header("Location: login.php"); exit; }

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: index.php"); exit; }

$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$id]);
$post = $stmt->fetch();
if (!$post) { header("Location: index.php"); exit; }

if (current_user_id() != $post['user_id']) { http_response_code(403); echo "Ruxsat yo'q."; exit; }

// delete image file
if (!empty($post['image']) && file_exists(__DIR__ . '/uploads/' . $post['image'])) {
    @unlink(__DIR__ . '/uploads/' . $post['image']);
}

// delete post
$stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
$stmt->execute([$id]);

cache_delete_all();

header("Location: index.php");
exit;
