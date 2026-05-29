<?php
session_start();
require_once 'Database.inc.php';

if (!isset($_SESSION['user_id']) || (!isset($_SESSION['is_treinador']) || $_SESSION['is_treinador'] !== 1) && $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apagar_avaliacao'])) {
    $id_avaliacao = (int)$_POST['id_avaliacao'];
    $db = get_db();
    $db->prepare('UPDATE avaliacao_aula SET apagado_treinador = 1 WHERE id = ?')->execute([$id_avaliacao]);   

    header("Location: treinador_avaliacoes.php");
    exit;
}

$id_treinador = $_SESSION['user_id'];
$avaliacoes = get_avaliacoes_por_treinador($id_treinador);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>O Meu Feedback — TripasGYM Treinador</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/avaliacoes.css"> 
</head>
<body>
    
  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span> <small class="badge-treinador">TREINADOR</small>
      </a>
      <ul>
        <li><a href="index.php">SITE</a></li>
        <li><a href="logout.php" class="nav-logout">SAIR</a></li>
      </ul>
    </nav>
  </header>

  <main class="container page-content mt-60">
    <div class="titulo-centrado-com-linhas">
      <div class="linha-decorativa"></div>
      <h1 class="main-page-title m-0">FEEDBACK DAS MINHAS AULAS</h1>
      <div class="linha-decorativa"></div>
    </div>

    <?php if (empty($avaliacoes)): ?>
        <div class="text-center-muted margin-top-40">
            Ainda não recebeste nenhuma avaliação dos teus alunos. Continua o bom trabalho!
        </div>
    <?php else: ?>
        <div class="reviews-grid">
            <?php foreach ($avaliacoes as $av): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div>
                            <p class="review-socio"><?php echo htmlspecialchars($av['nome_socio']); ?></p>
                            <p class="review-aula-info">
                                Aula (<?php echo htmlspecialchars($av['dia_semana']); ?> às <?php echo htmlspecialchars($av['hora_inicio']); ?>)
                            </p>
                        </div>
                        <div class="review-rating">★ <?php echo $av['classificacao']; ?>/5</div>
                    </div>
                    <div class="review-body">
                        "<?php echo nl2br(htmlspecialchars($av['comentario'] ?? 'Sem comentário.')); ?>"
                    </div>
                    <div class="review-footer">
                        <span>Submetido a: <?php echo date('d/m/Y H:i', strtotime($av['data_avaliacao'])); ?></span>
                        <form method="POST" onsubmit="return confirm('Tens a certeza que queres apagar esta avaliação permanentemente?');" class="form-delete-review">
                            <input type="hidden" name="id_avaliacao" value="<?php echo $av['id']; ?>">
                            <button type="submit" name="btn_apagar_avaliacao" class="btn-delete-review">🗑️ Apagar</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
  </main>
</body>
</html>