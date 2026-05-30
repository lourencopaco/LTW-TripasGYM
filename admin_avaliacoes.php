<?php
session_start();
require_once 'Database.inc.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apagar_avaliacao'])) {
    $id_avaliacao = (int)$_POST['id_avaliacao'];
    $db = get_db();
    $db->prepare('UPDATE avaliacao_aula SET apagado_admin = 1 WHERE id = ?')->execute([$id_avaliacao]);

    header("Location: admin_avaliacoes.php");
    exit;
}

$avaliacoes = get_todas_avaliacoes();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback de Aulas — TripasGYM Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/avaliacoes.css">
</head>
<body class="admin-body">
    <div class="admin-container">
        
        <aside class="admin-sidebar">
            <div class="sidebar-logo">🏋️ TRIPAS<span>GYM</span> <small class="badge-admin">ADMIN</small></div>
            <nav class="sidebar-nav">
                <a href="admin.php" class="nav-item">📊 Visão Geral</a>
                <a href="admin_membros.php" class="nav-item">👥 Gerir Utilizadores</a>
                <a href="admin_aulas.php" class="nav-item">📅 Aulas e Horários</a>
                <a href="admin_modalidades.php" class="nav-item">🏷️ Gerir Modalidades</a>
                <a href="admin_planos.php" class="nav-item">💳 Planos de Inscrição</a>
                <a href="admin_equipamentos.php" class="nav-item">🏋️ Equipamentos</a>
                <a href="admin_avaliacoes.php" class="nav-item active">⭐ Feedback dos Sócios</a>
                <hr class="sidebar-divider">
                <a href="index.php" class="nav-item view-site">🌐 Ver Site Público</a>
                <a href="logout.php" class="nav-item logout">🚪 Sair</a>
            </nav>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div class="welcome-text"><strong>Avaliações Gerais do Ginásio</strong></div>
            </header>

            <section class="admin-content-box">
                <div class="box-header">
                    <h2>O que os sócios dizem das aulas</h2>
                </div>
                
                <?php if (empty($avaliacoes)): ?>
                    <div class="text-center-muted">Ainda não existem avaliações registadas.</div>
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
                                    "<?php echo nl2br(htmlspecialchars($av['comentario'] ?? 'Sem comentário adicionado.')); ?>"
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
            </section>
        </main>
    </div>
</body>
</html>