<?php
// edit.php
require_once __DIR__ . '/functions.php';
if (!is_logged_in()) { header("Location: login.php"); exit; }

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { header("Location: index.php"); exit; }

$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$id]);
$post = $stmt->fetch();
if (!$post) { header("Location: index.php"); exit; }

// only author can edit
if (current_user_id() != $post['user_id']) { http_response_code(403); echo "Ruxsat yo'q."; exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($title === '' || $content === '') {
        $error = 'Sarlavha va kontent to‘ldirilishi kerak.';
    } else {
        // optional image replace
        $imageName = $post['image'];
        $newImage = validate_and_move_image($_FILES['image'] ?? null, __DIR__ . '/uploads');
        if ($newImage) {
            // delete old image file if exists
            if (!empty($imageName) && file_exists(__DIR__ . '/uploads/' . $imageName)) {
                @unlink(__DIR__ . '/uploads/' . $imageName);
            }
            $imageName = $newImage;
        }

        // update slug only if title changed (but keep it unique)
        if ($title !== $post['title']) {
            $slug = generate_unique_slug($pdo, $title);
        } else {
            $slug = $post['slug'];
        }

        $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ?, image = ?, slug = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$title, $content, $imageName, $slug, $id]);
        cache_delete_all();
        header("Location: post.php?slug=" . urlencode($slug));
        exit;
    }
}
?>
<!doctype html>
<html lang="uz">
<head><meta charset="utf-8"><title>Tahrirlash</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <div class="header"><h2>Postni tahrirlash</h2><a href="post.php?slug=<?=urlencode($post['slug'])?>">Ortga</a></div>
  <div class="card">
    <?php if ($error): ?><p style="color:red"><?=htmlspecialchars($error)?></p><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <div class="form-row"><input type="text" name="title" value="<?=htmlspecialchars($post['title'])?>" required></div>
      <div class="form-row"><textarea name="content" required><?=htmlspecialchars($post['content'])?></textarea></div>
      <div class="form-row">
        <?php if (!empty($post['image'])): ?>
          <img src="uploads/<?=htmlspecialchars($post['image'])?>" style="max-width:200px; display:block; margin-bottom:8px;">
        <?php endif; ?>
        <input type="file" name="image" accept="image/*">
      </div>
      <div class="form-row"><button class="btn" type="submit">Saqlash</button></div>
    </form>
  </div>
</div>
</body>
</html>
