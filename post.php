<?php
// post.php
require_once __DIR__ . '/functions.php';

$slug = $_GET['slug'] ?? '';
if (empty($slug)) { header("Location: index.php"); exit; }

$cache_key = "post_$slug";
$cached = cache_get($cache_key, 3600); // 1 soat
if ($cached !== false) { echo $cached; exit; }

$stmt = $pdo->prepare("SELECT p.*, u.name AS author FROM posts p JOIN users u ON u.id = p.user_id WHERE p.slug = ?");
$stmt->execute([$slug]);
$post = $stmt->fetch();
if (!$post) { http_response_code(404); echo "Post topilmadi."; exit; }

ob_start();
?>
<!doctype html>
<html lang="uz">
<head>
<meta charset="utf-8">
<title><?=htmlspecialchars($post['title'])?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="header">
    <a href="index.php">⬅️ Orqaga</a>
    <div>
      <?php if (is_logged_in()): ?>
        <a href="create.php" class="btn">➕ Yangi post</a>
        <a href="logout.php" class="btn" style="background:#e74c3c">Chiqish</a>
      <?php else: ?>
        <a href="login.php" class="btn">Kirish</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <h1><?=htmlspecialchars($post['title'])?></h1>
    <div class="post-meta"><?=htmlspecialchars($post['author'])?> | <?=htmlspecialchars($post['created_at'])?></div>
    <?php if (!empty($post['image']) && file_exists(__DIR__ . '/uploads/' . $post['image'])): ?>
      <img src="uploads/<?=htmlspecialchars($post['image'])?>" style="max-width:100%; margin-top:12px; border-radius:8px;">
    <?php endif; ?>
    <div style="margin-top:12px; white-space:pre-wrap;"><?=nl2br(htmlspecialchars($post['content']))?></div>

    <?php if (is_logged_in() && current_user_id() == $post['user_id']): ?>
      <hr>
      <a href="edit.php?id=<?= $post['id'] ?>" class="btn">✏️ Tahrirlash</a>
      <a href="delete.php?id=<?= $post['id'] ?>" class="btn" style="background:#e74c3c" onclick="return confirm('O\'chirishni tasdiqlaysizmi?')">🗑 O‘chirish</a>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
<?php
$html = ob_get_clean();
cache_set($cache_key, $html);
echo $html;
