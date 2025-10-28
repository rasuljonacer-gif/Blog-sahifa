<?php
// create.php
require_once __DIR__ . '/functions.php';
if (!is_logged_in()) { header("Location: login.php"); exit; }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $user_id = current_user_id();

    if ($title === '' || $content === '') {
        $error = 'Sarlavha va kontent to‘ldirilishi kerak.';
    } else {
        // daily limit
        if (count_posts_today($pdo, $user_id) >= 3) {
            $error = 'Bugun 3 tadan ortiq post joylatib bo‘lingan.';
        } else {
            // image
            $imageName = validate_and_move_image($_FILES['image'] ?? null, __DIR__ . '/uploads');
            // create unique slug
            $slug = generate_unique_slug($pdo, $title);
            $stmt = $pdo->prepare("INSERT INTO posts (user_id, slug, title, content, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $slug, $title, $content, $imageName]);
            cache_delete_all();
            header("Location: post.php?slug=" . urlencode($slug));
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="uz">
<head>
<meta charset="utf-8"><title>Yangi post</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <div class="header">
    <h2>Yangi post yaratish</h2>
    <a href="index.php">Ortga</a>
  </div>

  <div class="card">
    <?php if ($error): ?><p style="color:red"><?=htmlspecialchars($error)?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <div class="form-row"><input type="text" name="title" placeholder="Sarlavha" required></div>
      <div class="form-row"><textarea name="content" placeholder="Kontent" required></textarea></div>
      <div class="form-row"><input type="file" name="image" accept="image/*"></div>
      <div class="form-row"><button class="btn" type="submit">Joylash</button></div>
    </form>
  </div>
</div>
</body>
</html>
