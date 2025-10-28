<?php
// index.php
require_once __DIR__ . '/functions.php';

// pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

// try cache for this page
$cache_key = "index_page_$page";
$cached = cache_get($cache_key, 120); // 2 minutes cache for list
if ($cached !== false) {
    echo $cached;
    exit;
}

// total count
$total = (int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$pages = max(1, (int)ceil($total / $limit));

$stmt = $pdo->prepare("SELECT p.*, u.name AS author FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

ob_start();
?>
<!doctype html>
<html lang="uz">
<head>
<meta charset="utf-8">
<title>Blog — Bosh sahifa</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="header">
    <h1>Rasuljon</h1>
    <div>
      <?php if (is_logged_in()): ?>
        <span>Salom, <strong><?=htmlspecialchars($_SESSION['user_name'] ?? '')?></strong></span>
        <a href="create.php" class="btn">➕ Yangi post</a>
        <a href="logout.php" class="btn" style="background:#e74c3c">Chiqish</a>
      <?php else: ?>
        <a href="login.php" class="btn">Kirish</a>
        <a href="register.php" class="btn" style="background:#2ecc71">Ro'yxatdan o'tish</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="card post-list">
    <?php if (empty($posts)): ?>
      <div class="card">Hozircha postlar yo'q.</div>
    <?php endif; ?>

    <?php foreach ($posts as $p): ?>
      <div class="card post-card">
        <?php if (!empty($p['image']) && file_exists(__DIR__ . '/uploads/' . $p['image'])): ?>
          <img src="uploads/<?=htmlspecialchars($p['image'])?>" alt="">
        <?php else: ?>
          <div style="width:160px;height:120px;background:#eef2f6;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#9aa6b2">Rasm yo'q</div>
        <?php endif; ?>

        <div class="post-content">
          <div class="post-meta"><?=htmlspecialchars($p['author'])?> — <?=htmlspecialchars($p['created_at'])?></div>
          <h3><a href="post.php?slug=<?=urlencode($p['slug'])?>"><?=htmlspecialchars($p['title'])?></a></h3>
          <p><?=nl2br(htmlspecialchars(mb_strimwidth($p['content'], 0, 300, '...')))?></p>
          <div class="actions">
            <?php if (is_logged_in() && current_user_id() == $p['user_id']): ?>
              <a href="edit.php?id=<?= $p['id'] ?>">✏️ Tahrirlash</a>
              <a href="delete.php?id=<?= $p['id'] ?>" onclick="return confirm('O\'chirishni xohlaysizmi?')">🗑 O‘chirish</a>
            <?php endif; ?>
            <a href="post.php?slug=<?=urlencode($p['slug'])?>">Batafsil</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="pager card" style="text-align:center;">
    <?php if ($page > 1): ?><a href="?page=<?=$page-1?>">« Oldingi</a><?php endif; ?>
    Sahifa <?=$page?> / <?=$pages?>
    <?php if ($page < $pages): ?><a href="?page=<?=$page+1?>">Keyingi »</a><?php endif; ?>
  </div>
</div>
</body>
</html>
<?php
$html = ob_get_clean();
cache_set($cache_key, $html);
echo $html;
