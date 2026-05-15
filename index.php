<?php
require_once 'Database.inc.php';
session_start();
$logado = isset($_SESSION['user_id']);
$nome_utilizador = $logado ? $_SESSION['nome'] : "";
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>TripasGYM — Início</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span style="font-size: 50px;">🏋️</span>TRIPAS<span>GYM</span>
      </a>
      <ul>
        <li><a href="#sobre">SOBRE NÓS</a></li>
        <li><a href="classes.html">AULAS</a></li>
        <li><a href="#instalacoes">INSTALAÇÕES</a></li>
        <li><a href="#horarios">HORÁRIOS</a></li>
        <li><a href="#contactos">CONTACTOS</a></li>
        
        <?php if ($logado): ?>
          <li><a href="#" style="color: var(--color-accent);">OLÁ, <?php echo htmlspecialchars($nome_utilizador); ?></a></li>
          <li><a href="logout.php" style="color: #ff4444;">SAIR</a></li>
        <?php else: ?>
          <li><a href="login.php" class="btn-yellow">ADERE JÁ</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main>
    <section class="hero">
      <div class="container">
        <p class="hero-top-text">O MELHOR GINÁSIO DO PORTO</p>
        <h1>TREINA COM<br><span>RAÇA E PAIXÃO!</span></h1>
        <div class="hero-btns">
          <?php if (!$logado): ?>
            <a href="login.php" class="btn-yellow">ADERE AGORA</a>
          <?php endif; ?>
          <a href="#sobre" class="btn-outline">SABER MAIS</a>
        </div>
      </div>
    </section>

    </main>

  <footer>
    </footer>
</body>
</html>