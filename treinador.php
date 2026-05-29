<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_treinador']) || $_SESSION['is_treinador'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';

$id_utilizador_logado = (int)$_SESSION['user_id'];
$minhas_aulas = get_aulas_por_treinador($id_utilizador_logado);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Treinador — TripasGYM</title>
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
                <a href="treinador.php" class="active">📋 Minhas Aulas</a>
                <a href="treinador_avaliacoes.php" class="btn-yellow btn-feedback">⭐ O Meu Feedback</a>
                <a href="index.php" class="view-site">🌐 Ver Website</a>
                <a href="logout.php" class="logout">🚪 Terminar Sessão</a>
            </nav>
        </aside>

        <main class="trainer-main">
            <div class="trainer-header">
                <h1>Olá, Coach <?php echo htmlspecialchars($_SESSION['nome']); ?>!</h1>
                <p>Aqui podes monitorizar as tuas aulas de grupo e consultar a lista de presenças dos teus alunos.</p>
            </div>

            <section class="trainer-section">
                <h2 class="section-title">O Teu Calendário de Aulas</h2>
                
                <div class="table-responsive">
                    <table class="trainer-table">
                        <thead>
                            <tr>
                                <th>Dia da Semana</th>
                                <th>Horário</th>
                                <th>Modalidade</th>
                                <th>Inscritos / Lotação</th>
                                <th>Lista de Alunos Inscritos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($minhas_aulas)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Ainda não tens nenhuma aula atribuída pelo Administrador.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($minhas_aulas as $aula): ?>
                                    <?php 
                                        $total_inscritos = contar_inscritos($aula['id']);
                                        $alunos = get_alunos_inscritos_na_aula($aula['id']);
                                    ?>
                                    <tr>
                                        <td data-label="Dia:"><strong><?php echo htmlspecialchars($aula['dia_semana']); ?></strong></td>
                                        <td data-label="Horário:"><?php echo htmlspecialchars($aula['hora_inicio']); ?></td>
                                        <td data-label="Modalidade:"><?php echo htmlspecialchars($aula['modalidade']); ?></td>
                                        <td data-label="Lotação:">
                                            <span class="badge-vagas"><?php echo $total_inscritos; ?> / <?php echo $aula['capacidade_max']; ?></span>
                                        </td>
                                        <td data-label="Alunos:">
                                            <?php if (empty($alunos)): ?>
                                                <span class="text-muted">Nenhum aluno inscrito nesta aula.</span>
                                            <?php else: ?>
                                                <ul class="alunos-list">
                                                    <?php foreach ($alunos as $aluno): ?>
                                                        <li>
                                                            <strong><?php echo htmlspecialchars($aluno['nome']); ?></strong> 
                                                            <span class="text-muted">(<?php echo htmlspecialchars($aluno['telemovel'] ?? 'Sem tlm'); ?>)</span>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>

    </div>

</body>
</html>