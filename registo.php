<?php
require_once 'Database.inc.php';
session_start();

$db = get_db();
$erro = "";
$sucesso = "";

// 1. Ir buscar os planos à base de dados para mostrar no menu de seleção
$stmt_planos = $db->query("SELECT id, nome, preco_mensal FROM plano");
$planos = $stmt_planos->fetchAll(PDO::FETCH_ASSOC);

// 2. Quando o utilizador clica no botão "CRIAR CONTA" (Método POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST['nome'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $telemovel = $_POST['telemovel'];
    $data_nasc = $_POST['data_nasc'];
    $id_plano = $_POST['id_plano'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Verificar se as senhas são iguais
    if ($password !== $confirm_password) {
        $erro = "As senhas não coincidem!";
    } else {
        // Verificar se o email ou username já existem na base de dados
        $stmt_check = $db->prepare("SELECT id FROM utilizador WHERE email = ? OR username = ?");
        $stmt_check->execute([$email, $username]);
        
        if ($stmt_check->fetch()) {
            $erro = "Este Email ou Username já está a ser utilizado!";
        } else {
            // Tudo OK! Vamos encriptar a senha por segurança
            $hash = password_hash($password, PASSWORD_BCRYPT);
            
            // Guardar na base de dados (o tipo fica 'socio' por defeito)
            $sql = "INSERT INTO utilizador (username, password, nome, email, telemovel, data_nasc, id_plano) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = $db->prepare($sql);
            
            if ($stmt_insert->execute([$username, $hash, $nome, $email, $telemovel, $data_nasc, $id_plano])) {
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
  <style>
    /* Estilo rápido para o menu de seleção dos planos ficar igual às caixas de texto */
    select {
      width: 100%;
      padding: 15px;
      margin-bottom: 20px;
      border: 1px solid #ddd;
      font-family: var(--font-body);
      background-color: white;
    }
  </style>
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span style="font-size: 40px; margin-right: 10px;">🏋️</span>TRIPAS<span>GYM</span>
      </a>
      <ul>
        <li><a href="index.php">INÍCIO</a></li>
        <li><a href="classes.php">AULAS</a></li>
        <li><a href="login.php" class="btn-yellow">LOGIN</a></li>
      </ul>
    </nav>
  </header>

  <main class="login-container" style="padding: 50px 0;">
    <div class="login-card" style="max-width: 650px;"> <h2 class="login-title">CRIAR CONTA</h2>
      
      <?php if($erro): ?>
        <p style="color: #ff4d4d; text-align: center; margin-bottom: 15px; font-weight: bold;"><?php echo $erro; ?></p>
      <?php endif; ?>
      
      <?php if($sucesso): ?>
        <p style="color: #28a745; text-align: center; margin-bottom: 15px; font-weight: bold;">
          <?php echo $sucesso; ?> <br><br>
          <a href="login.php" class="btn-yellow" style="padding: 10px 20px; font-size: 14px;">Ir para o Login</a>
        </p>
      <?php else: ?>

      <form action="registo.php" method="POST">
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px;">
            
            <div>
                <label class="form-label">Nome Completo</label>
                <input type="text" name="nome" placeholder="O teu nome" required>
            </div>
            
            <div>
                <label class="form-label">Username</label>
                <input type="text" name="username" placeholder="ex: joao.silva" required>
            </div>

            <div>
                <label class="form-label">Email</label>
                <input type="email" name="email" placeholder="exemplo@email.com" required>
            </div>

            <div>
                <label class="form-label">Telemóvel</label>
                <input type="tel" name="telemovel" placeholder="912345678" required>
            </div>

            <div>
                <label class="form-label">Data de Nascimento</label>
                <input type="date" name="data_nasc" required>
            </div>

            <div>
                <label class="form-label">Plano de Subscrição</label>
                <select name="id_plano" required>
                    <option value="">-- Escolhe o teu plano --</option>
                    <?php foreach($planos as $plano): ?>
                        <option value="<?php echo $plano['id']; ?>">
                            <?php echo htmlspecialchars($plano['nome']); ?> (<?php echo $plano['preco_mensal']; ?>€/mês)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label">Senha</label>
                <input type="password" name="password" placeholder="********" required>
            </div>

            <div>
                <label class="form-label">Confirmar Senha</label>
                <input type="password" name="confirm_password" placeholder="********" required>
            </div>

        </div>

        <button type="submit" class="btn-yellow btn-full" style="margin-top: 10px;">REGISTAR</button>
      </form>
      
      <p class="login-footer">Já tens conta? <a href="login.php" style="color: var(--color-primary); font-weight: bold;">Faz login aqui</a></p>
      
      <?php endif; ?>
      
    </div>
  </main>

</body>
</html>