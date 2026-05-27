<?php
require_once 'Database.inc.php';
session_start();

//confirma se o link traz um ID válido
if (!isset($_GET['id'])) {
    header("Location: classes.php");
    exit;
}

$id_modalidade = (int)$_GET['id'];
$db = get_db();

//procura os detalhes da modalidade (Nome, Descrição, Imagem)
$stmt = $db->prepare("SELECT * FROM modalidade WHERE id = ?");
$stmt->execute([$id_modalidade]);
$modalidade = $stmt->fetch();

//se o utilizador usar um ID que não existe, volta atrás
if (!$modalidade) {
    header("Location: classes.php");
    exit;
}

//saca todas as aulas agendadas para a modalidade
$stmt_aulas = $db->prepare("
    SELECT aula.*, instrutor.nome AS nome_instrutor 
    FROM aula 
    LEFT JOIN instrutor ON aula.id_instrutor = instrutor.id 
    WHERE id_modalidade = ? 
    ORDER BY dia_semana, hora_inicio
");
$stmt_aulas->execute([$id_modalidade]);
$aulas = $stmt_aulas->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($modalidade['nome']); ?> — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <style>
      .modalidade-header {
          text-align: center;
          padding: 60px 20px;
          background-color: var(--color-dark);
          color: white;
          margin-bottom: 40px;
      }
      .modalidade-img {
          max-width: 100%;
          height: 400px;
          object-fit: cover;
          border-radius: 8px;
          margin-bottom: 30px;
          box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      }
      .modalidade-desc {
          font-size: 1.2rem;
          line-height: 1.8;
          color: #555;
          margin-bottom: 40px;
          text-align: center;
          max-width: 800px;
          margin-left: auto;
          margin-right: auto;
      }
  </style>
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span>
      </a>
      <ul>
        <li><a href="classes.php" class="btn-outline" style="padding: 5px 15px;">Voltar às Aulas</a></li>
      </ul>
    </nav>
  </header>

  <section class="modalidade-header">
      <h1 style="font-size: 3rem; margin: 0; color: var(--color-accent);"><?php echo htmlspecialchars($modalidade['nome']); ?></h1>
  </section>

  <main class="container page-content">
      
      <?php if (!empty($modalidade['imagem'])): ?>
          <div style="text-align: center;">
              <img src="<?php echo htmlspecialchars($modalidade['imagem']); ?>" alt="<?php echo htmlspecialchars($modalidade['nome']); ?>" class="modalidade-img">
          </div>
      <?php endif; ?>
        <!-- descrição-->
      <p class="modalidade-desc">
          <?php echo htmlspecialchars($modalidade['descrição'] ?? 'Ainda não existe uma descrição detalhada para esta modalidade. Vem experimentar no TripasGYM!'); ?>
      </p>

      <div class="titulo-centrado-com-linhas mt-60">
        <div class="linha-decorativa"></div>
        <h2 class="main-page-title m-0 fs-28">HORÁRIOS DE <?php echo strtoupper(htmlspecialchars($modalidade['nome'])); ?></h2>
        <div class="linha-decorativa"></div>
      </div>
      <div class="schedule-grid">
          <?php if (empty($aulas)): ?>
              <p class="text-center-muted" style="grid-column: 1 / -1; text-align: center;">De momento, não existem horários marcados para esta modalidade.</p>
          <?php else: ?>
              <?php foreach ($aulas as $aula): ?>
                  <div class="aula-card" style="border-top: 4px solid var(--color-accent);">
                      <h3><?php echo htmlspecialchars($aula['dia_semana']); ?></h3>
                      <p class="aula-info"><strong>Hora:</strong> <?php echo htmlspecialchars($aula['hora_inicio']); ?></p>
                      <p class="aula-info"><strong>Duração:</strong> <?php echo htmlspecialchars($aula['duração']); ?> min</p>
                      <p class="aula-info"><strong>Instrutor:</strong> <?php echo htmlspecialchars($aula['nome_instrutor'] ?? 'A definir'); ?></p>
                  </div>
              <?php endforeach; ?>
          <?php endif; ?>
      </div>

  </main>

  <footer style="margin-top: 60px;">
      <div class="footer-bottom">
        &copy; 2026 TripasGYM. Todos os direitos reservados.
      </div>
  </footer>

</body>
</html>