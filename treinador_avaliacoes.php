<?php
session_start();
require_once 'Database.inc.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_treinador']) || $_SESSION['is_treinador'] !== 1) {
    header("Location: login.php");
    exit;
}

$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apagar_avaliacao'])) {
    $id_avaliacao = (int)$_POST['id_avaliacao'];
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
    <title>O Meu Feedback — TripasGYM</title>
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/treinador.css">
    <link rel="stylesheet" href="assets/css/avaliacoes.css"> 
</head>
<body class="trainer-body">

    <div class="trainer-container">
        
        <aside class="trainer-sidebar">
            <div class="logo-box">
                🏋️ Tripas<span>Gym</span>
                <small>Portal do Treinador</small>
            </div>
            <nav class="trainer-nav">
                <a href="treinador.php">👥 Meus Alunos</a>
                <a href="treinador_aulas.php">✏️ Gerir Horários</a>
                <a href="treinador_avaliacoes.php" class="active">⭐ O Meu Feedback</a>
                <a href="treinador_equipamentos.php" >🏋️ Equipamentos</a> 
                <a href="index.php" class="view-site">🌐 Ver Website</a>
                <a href="logout.php" class="logout">🚪 Terminar Sessão</a>
            </nav>
        </aside>

        <main class="trainer-main">
            <header class="trainer-header">
                <div class="welcome-text"><strong>O Meu Feedback</strong></div>
            </header>

            <section class="trainer-content-box">
                <div class="box-header">
                    <h2>Avaliações dos Alunos</h2>
                </div>

                <?php if (empty($avaliacoes)): ?>
                    <div class="empty-box-msg">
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
                                            Aula de <?php echo htmlspecialchars($av['modalidade'] ?? 'Modalidade'); ?> 
                                            (<?php echo htmlspecialchars($av['dia_semana']); ?> às <?php echo htmlspecialchars($av['hora_inicio']); ?>)
                                        </p>
                                    </div>
                                    <div class="review-rating">★ <?php echo $av['classificacao']; ?>/5</div>
                                </div>
                                <div class="review-body">
                                    "<?php echo nl2br(htmlspecialchars($av['comentario'] ?? 'Sem comentário.')); ?>"
                                </div>
                                <div class="review-footer">
                                    <span>Submetido a: <?php echo date('d/m/Y H:i', strtotime($av['data_avaliacao'])); ?></span>
                                    <form method="POST" onsubmit=\"return confirm('Tens a certeza que queres ocultar esta avaliação do teu painel?');\" class="form-delete-review">
                                        <input type="hidden" name="id_avaliacao" value="<?php echo $av['id']; ?>">
                                        <button type="submit" name="btn_apagar_avaliacao" class="btn-delete-review">🗑️ Ocultar</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>