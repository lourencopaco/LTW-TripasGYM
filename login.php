<?php
require_once 'Database.inc.php';
session_start();

$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['user'] ?? '';
    $password = $_POST['senha'] ?? '';

    $user = verificar_login($username, $password);

if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nome'] = $user['nome'];
        $_SESSION['tipo'] = $user['tipo']; // Guarda se é socio, admin ou instrutor
        
        if ($user['tipo'] === 'instrutor') {
            header("Location: dashboard_instrutor.php"); // Vai para o dashboard
        } else {
            header("Location: index.php"); // Sócios vão para o início
        }
        exit;
    } else {
        $erro = "Utilizador ou senha incorretos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Login — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span>
      </a>
    </nav>
  </header>

  <main class="login-container">
    <div class="login-card">
      <h2 class="login-title">LOGIN SÓCIO</h2>
      
      <?php if ($erro): ?>
        <p style="color: red; text-align: center; margin-bottom: 15px;"><?php echo $erro; ?></p>
      <?php endif; ?>

      <form method="POST" action="login.php">
        <label for="user" class="form-label">Utilizador</label>
        <input type="text" id="user" name="user" placeholder="Ex: joao.silva" required>
        
        <label for="senha" class="form-label">Senha</label>
        <input type="password" id="senha" name="senha" placeholder="********" required>
        
        <button type="submit" class="btn-yellow btn-full">ENTRAR</button>
      </form>
      <p class="login-footer">Ainda não tens conta? <a href="registo.php" style="color: var(--color-primary); font-weight: bold;">Regista-te aqui</a></p>
      <p class="login-footer"><a href="index.php" class="link-back">Voltar ao início</a></p>
    </div>
  </main>
</body>
</html>