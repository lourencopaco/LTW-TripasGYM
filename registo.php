<?php
require_once 'Database.inc.php';
session_start();

$db = get_db();
$erro = "";
$sucesso = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST['nome'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $telemovel = trim($_POST['telemovel'] ?? '');
    $data_nasc = $_POST['data_nasc'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm_password) {
        $erro = "As senhas não coincidem!";
    } elseif (!preg_match('/^[0-9]{9}$/', $telemovel)) {
        $erro = "O número de telemóvel deve conter exatamente 9 dígitos numéricos.";
    } elseif (strlen($password) < 8) {
        $erro = "A senha deve ter pelo menos 8 caracteres.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $erro = "A senha deve conter pelo menos uma letra maiúscula.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $erro = "A senha deve conter pelo menos uma letra minúscula.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $erro = "A senha deve conter pelo menos um número.";
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $erro = "A senha deve conter pelo menos um caractere especial (ex: ! @ # $ % & *).";
    } else {
        $stmt_check = $db->prepare("SELECT id FROM utilizador WHERE email = ? OR username = ?");
        $stmt_check->execute([$email, $username]);
        
        if ($stmt_check->fetch()) {
            $erro = "Este Email ou Username já está a ser utilizado!";
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            
            $sql = "INSERT INTO utilizador (username, password, nome, email, telemovel, data_nasc) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert = $db->prepare($sql);
            
            if ($stmt_insert->execute([$username, $hash, $nome, $email, $telemovel, $data_nasc])) {
                $sucesso = "Conta criada com sucesso! Já podes fazer login.";
            } else {
                $erro = "Ocorreu um erro ao criar a conta. Tenta novamente.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registo — TripasGYM</title>
  
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span>
      </a>
      <ul>
        <li><a href="index.php">INÍCIO</a></li>
        <li><a href="classes.php">AULAS</a></li>
        <li><a href="login.php" class="btn-yellow">LOGIN</a></li>
      </ul>
    </nav>
  </header>

  <main class="login-container registo-container">
    <section class="login-card registo-card">
      <h2 class="login-title">CRIAR CONTA</h2>
      
      <?php if(!empty($erro)): ?>
        <p class="msg-erro"><?php echo $erro; ?></p>
      <?php endif; ?>
      
      <?php if(!empty($sucesso)): ?>
        <p class="msg-sucesso"><?php echo $sucesso; ?></p>
        <p class="registo-sucesso-wrapper">
            <a href="login.php" class="btn-yellow btn-small">Ir para o Login</a>
        </p>
      <?php else: ?>

      <form action="registo.php" method="POST">
        <fieldset class="form-grid fieldset-reset">
            
            <p>
                <label for="nome" class="form-label">Nome Completo</label>
                <input type="text" id="nome" name="nome" placeholder="O teu nome" required>
            </p>
            
            <p>
                <label for="username" class="form-label">Username</label>
                <input type="text" id="username" name="username" placeholder="ex: joao.silva" required>
            </p>

            <p>
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" placeholder="exemplo@email.com" required>
            </p>

            <p>
                <label for="telemovel" class="form-label">Telemóvel</label>
                <input type="tel" id="telemovel" name="telemovel" placeholder="912345678" required pattern="[0-9]{9}" title="O número de telemóvel deve conter exatamente 9 dígitos.">
            </p>

            <p>
                <label for="data_nasc" class="form-label">Data de Nascimento</label>
                <input type="date" id="data_nasc" name="data_nasc" required>
            </p>

            <p class="hide-mobile"></p>

            <p>
                <label for="password" class="form-label">Senha <small class="form-registo-hint">(Mín. 8 car., 1 maiúscula, 1 número, 1 símbolo)</small></label>
                <input type="password" id="password" name="password" placeholder="********" required>
            </p>

            <p>
                <label for="confirm_password" class="form-label">Confirmar Senha</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="********" required>
            </p>

        </fieldset>

        <button type="submit" class="btn-yellow btn-full btn-registo">REGISTAR</button>
      </form>
      
      <p class="login-footer">Já tens conta? <a href="login.php" class="link-destaque">Faz login aqui</a></p>
      
      <?php endif; ?>
      
    </section>
  </main>

</body>
</html>