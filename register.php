<?php
// register.php
require_once __DIR__ . '/db.php';
session_start();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Barcha maydonlar to‘ldirilishi kerak.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        try {
            $stmt->execute([$name, $email, $hash]);
            // auto-login
            $user_id = $pdo->lastInsertId();
            $_SESSION['user_id'] = $user_id;
            $_SESSION['user_name'] = $name;
            header("Location: index.php");
            exit;
        } catch (PDOException $e) {
            $error = 'Email allaqachon ro‘yxatdan o‘tgan.';
        }
    }
}
?>
<!doctype html>
<html lang="uz">
<head><meta charset="utf-8"><title>Ro'yxatdan o'tish</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <div class="card">
    <h2>Ro'yxatdan o'tish</h2>
    <?php if ($error): ?><p style="color:red"><?=htmlspecialchars($error)?></p><?php endif; ?>
    <form method="post">
      <div class="form-row"><input type="text" name="name" placeholder="Ism" required></div>
      <div class="form-row"><input type="email" name="email" placeholder="Email" required></div>
      <div class="form-row"><input type="password" name="password" placeholder="Parol" required></div>
      <div class="form-row"><button class="btn" type="submit">Ro'yxatdan o'tish</button></div>
    </form>
    <p>Agar akkountingiz bor bo'lsa — <a href="login.php">kirish</a></p>
  </div>
</div>
</body>
</html>
