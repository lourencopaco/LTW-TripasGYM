<?php
require_once 'Database.inc.php';
session_start();

// Buscar a foto de perfil do utilizador para o Header (caso esteja logado)
$foto_header = "";
if (isset($_SESSION['user_id'])) {
    $dados_header = get_utilizador_by_id($_SESSION['user_id']);
    if ($dados_header && !empty($dados_header['foto']) && file_exists($dados_header['foto'])) {
        $foto_header = $dados_header['foto'];
    }
}

// 🌟 DADOS DINÂMICOS: Buscar as modalidades destacadas para a Homepage
$modalidades_destaque = [];
try {
    $modalidades_destaque = get_db()->query('SELECT * FROM modalidade WHERE destaque = 1 ORDER BY nome LIMIT 3')->fetchAll();
} catch (Exception $e) {
    // Salvaguarda caso a tabela ainda não tenha as colunas novas
    $modalidades_destaque = [];
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>TripasGYM — Início</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/layout.css">
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span>
      </a>
    <div class="menu-toggle">⋮</div>
    <ul>
      <li><a href="index.php#sobre">SOBRE NÓS</a></li>
      <li><a href="classes.php">AULAS</a></li>
      <li><a href="planos.php">PLANOS</a></li>
      <li><a href="index.php#horarios">HORÁRIOS</a></li>
      <li><a href="index.php#contactos">CONTACTOS</a></li>
  
    <?php if (isset($_SESSION['user_id'])): ?>
      <li class="nav-item-avatar">
          <a href="perfil.php" class="nav-avatar-link">
              <?php if (!empty($foto_header)): ?>
                  <img src="<?php echo htmlspecialchars($foto_header); ?>" alt="O Meu Perfil" class="nav-avatar-img">
              <?php else: ?>
                  <div class="nav-avatar-placeholder">👤</div>
              <?php endif; ?> 
          </a> 

          <?php if (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2): ?>
          <li><a href="instrutor.php" style="color: var(--color-accent); font-weight: bold;">ÁREA INSTRUTOR</a></li>
      <?php endif; ?>
      <li class="nav-item-avatar">
          </li>
      </li>
      <li><a href="logout.php" class="nav-logout">SAIR</a></li>
    <?php else: ?>
      <li><a href="login.php" class="btn-yellow">LOGIN</a></li>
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
          <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="registo.php" class="btn-yellow">ADERE AGORA</a>
          <?php endif; ?>
          <a href="#sobre" class="btn-outline">SABER MAIS</a>
        </div>
      </div>
    </section>

    <section class="faixa-destaques">
      <div class="container grid-destaques">
        <div class="item">
          <span class="emoji">🛡️</span>
          <div class="info">
            <h3>PLANO LOW COST</h3>
            <p>Preços imbatíveis</p>
          </div>
        </div>
        <div class="item">
          <span class="emoji">👤</span>
          <div class="info">
            <h3>PERSONAL TRAINERS</h3>
            <p>Treinos personalizados</p>
          </div>
        </div>
        <div class="item">
          <span class="emoji">👥</span>
          <div class="info">
            <h3>AULAS DE GRUPO</h3>
            <p>Mais de 50 aulas semanais</p>
          </div>
        </div>
      </div>
    </section>

    <section id="sobre" class="about">
      <div class="container about-grid">
        <div>
          <h2 class="section-title-yellow">SOBRE NÓS</h2>
          <div class="linha-curta"></div>
          <h3 class="about-subtitle">A TUA CASA NO PORTO</h3>
          <p>No TripasGYM encontras o ambiente ideal para alcançares os teus objetivos! Equipamento de topo e uma equipa dedicada para te ajudar a superar os teus objetivos.</p>
        </div>
        <img src="assets/images/ginasio.png" alt="Ginásio">
      </div>
    </section>

    <section class="aulas-preview container">
      <div class="titulo-com-linha">
        <h2>AS NOSSAS AULAS</h2>
        <div class="linha-decorativa"></div>
      </div>
      <div class="preview-grid">
        <?php if (empty($modalidades_destaque)): ?>
          <div class="preview-card">
            <img src="assets/images/classes/HIIT.png" alt="HIIT">
            <div class="tag-aula">HIIT</div>
          </div>
          <div class="preview-card">
            <img src="assets/images/classes/cycling.png" alt="Ciclismo">
            <div class="tag-aula">CYCLING</div>
          </div>
          <div class="preview-card">
            <img src="assets/images/classes/pilates.png" alt="Pilates">
            <div class="tag-aula">PILATES</div>
          </div>
        <?php else: ?>
          <?php foreach ($modalidades_destaque as $mod): ?>
            <div class="preview-card">
              <img src="<?php echo htmlspecialchars($mod['imagem'] ?? 'assets/images/classes/default.png'); ?>" alt="<?php echo htmlspecialchars($mod['nome']); ?>">
              <div class="tag-aula"><?php echo htmlspecialchars($mod['nome']); ?></div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <section id="horarios" class="container schedule-section">
      <div class="titulo-centrado-com-linhas">
        <div class="linha-decorativa"></div>
        <h2 class="schedule-title">HORÁRIOS</h2>
        <div class="linha-decorativa"></div>
      </div>
      <table>
        <thead>
          <tr><th>HORA</th><th>SEG</th><th>TER</th><th>QUA</th><th>QUI</th><th>SEX</th><th>SÁB</th></tr>
        </thead>
        <tbody>
          <tr><td>18:00</td><td>HIIT</td><td>-</td><td>ZUMBA</td><td>-</td><td>ZUMBA</td><td>-</td></tr>
          <tr><td>19:00</td><td>ZUMBA</td><td>-</td><td>ZUMBA</td><td>-</td><td>-</td><td>-</td></tr>
          <tr><td>20:00</td><td>YOGA</td><td>YOGA</td><td>YOGA</td><td>YOGA</td><td>YOGA</td><td>YOGA</td></tr>
        </tbody>
      </table>
    </section>
  </main>

  <footer>
    <div class="container">
      <div class="footer-grid">
        <div class="footer-cta">
          <h2>ADERE AO <span>TRIPASGYM!</span></h2>
          <p>Inscreve-te já e começa a transformar o teu corpo hoje!</p>
          <a href="registo.php" class="btn-yellow">ADERE JÁ</a>
        </div>

        <div class="footer-column">
          <h3>LINKS ÚTEIS</h3>
          <ul>
            <li><a href="#sobre">• Sobre Nós</a></li>
            <li><a href="classes.php">• Aulas</a></li>
          </ul>
        </div>

        <div class="footer-column" id="contactos">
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
  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.querySelector('.menu-toggle');
        const menuLista = document.querySelector('nav ul');

        if (menuToggle && menuLista) {
            menuToggle.addEventListener('click', function() {
                menuLista.classList.toggle('menu-aberto');
            });
        }
    });
  </script>
</body>
</html>