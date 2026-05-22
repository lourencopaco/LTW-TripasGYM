<?php
//Ligar à base de dados
require_once 'Database.inc.php';
session_start();
$db = get_db();

//Ir buscar as modalidades à base de dados
$stmt = $db->query("SELECT * FROM modalidade");
$modalidades = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Aulas — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
      <span style="font-size: 50px;">🏋️</span>TRIPAS<span>GYM</span>
      </a>
      <ul>
        <li><a href="index.php">INÍCIO</a></li>
        <li><a href="classes.php" class="nav-active">AULAS</a></li>
        
        <?php if (isset($_SESSION['tipo']) && $_SESSION['tipo'] === 'admin'): ?>
          <li><a href="admin_modalidades.php" style="color: var(--color-accent);">⚙️ GESTÃO</a></li>
        <?php endif; ?>

        <?php if (isset($_SESSION['nome'])): ?>
          <li><a href="logout.php">SAIR (<?php echo htmlspecialchars($_SESSION['nome']); ?>)</a></li>
        <?php else: ?>
          <li><a href="login.php">LOGIN</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main class="container page-content">
    <h1 class="main-page-title">MODALIDADES</h1>
    
    <div class="classes-grid">
      <?php if (count($modalidades) > 0): ?>
        <?php foreach ($modalidades as $mod): ?>
          <div class="class-card">
            <h3><?php echo htmlspecialchars($mod['nome']); ?></h3>
            <img src="<?php echo htmlspecialchars($mod['imagem']); ?>" alt="<?php echo htmlspecialchars($mod['nome']); ?>">
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p style="text-align: center; grid-column: 1/-1;">Nenhuma modalidade disponível de momento.</p>
      <?php endif; ?>
    </div>
  </main>

  <footer>
    <div class="container">
      <div class="footer-grid">
        <div class="footer-cta">
          <h2>ADERE AO <span>TRIPASGYM!</span></h2>
          <p>Inscreve-te já e começa a transformar o teu corpo hoje!</p>
          <a href="login.php" class="btn-yellow">ADERE JÁ</a>
        </div>
        <div class="footer-column">
          <h3>LINKS ÚTEIS</h3>
          <ul>
            <li><a href="index.php#sobre">• Sobre Nós</a></li>
            <li><a href="classes.php">• Aulas</a></li>
            <li><a href="index.php#horarios">• Horários</a></li>
          </ul>
        </div>
        <div class="footer-column">
          <h3>CONTACTOS</h3>
          <ul class="contact-info">
            <li><span class="contact-icon">📍</span> Rua do Porto, 123</li>
            <li><span class="contact-icon">🌐</span> Porto, Portugal</li>
            <li><span class="contact-icon">📞</span> +351 912 336 678</li>
            <li><span class="contact-icon">✉️</span> info@tripasgym.pt</li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        &copy; 2026 TripasGYM. Todos os direitos reservados.
      </div>
    </div>
  </footer>

</body>
</html>