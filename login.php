<?php
// login.php
require_once __DIR__ . '/db.php';
session_start();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Barcha maydonlar to‘ldirilishi kerak.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header("Location: index.php");
            exit;
        } else {
            $error = 'Noto‘g‘ri email yoki parol.';
        }
    }
}
?>
<!doctype html>
<html lang="uz">
<head><meta charset="utf-8"><title>Kirish</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <div class="card">
    <h2>Kirish</h2>
    <?php if ($error): ?><p style="color:red"><?=htmlspecialchars($error)?></p><?php endif; ?>
    <form method="post">
      <div class="form-row"><input type="email" name="email" placeholder="Email" required></div>
      <div class="form-row"><input type="password" name="password" placeholder="Parol" required></div>
      <div class="form-row"><button class="btn" type="submit">Kirish</button></div>
    </form>
    <p>Yangi foydalanuvchi? <a href="register.php">Ro'yxatdan o'tish</a></p>
  </div>
</div>
</body>
</html>
