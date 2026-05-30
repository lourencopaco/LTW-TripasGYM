<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_treinador']) || $_SESSION['is_treinador'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';

$id_utilizador_logado = (int)$_SESSION['user_id'];
$db = get_db();

$mensagem_eq = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_atualizar_eq'])) {
    $id_eq = (int)$_POST['id_eq'];
    $novo_estado = $_POST['novo_estado'];
    
    if (in_array($novo_estado, ['Disponível', 'Em Manutenção', 'Fora de Serviço'])) {
        try {
            $stmt_update = $db->prepare('UPDATE equipamento SET estado = ? WHERE id = ?');
            $stmt_update->execute([$novo_estado, $id_eq]);
            $mensagem_eq = "Estado do equipamento atualizado com sucesso!";
        } catch (PDOException $e) {
            $mensagem_eq = "Erro ao atualizar equipamento.";
        }
    }
}

$minhas_aulas = get_aulas_por_treinador($id_utilizador_logado);

$stmt_eq = $db->query('SELECT * FROM equipamento');
$equipamentos = $stmt_eq->fetchAll();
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
                <a href="treinador.php" class="active">👥 Meus Alunos</a>
                <a href="treinador_aulas.php">✏️ Gerir Horários</a>
                <a href="treinador_avaliacoes.php">⭐ O Meu Feedback</a>
                <a href="treinador_equipamentos.php">⚙️ Equipamentos</a>                 
                <a href="index.php" class="view-site">🌐 Ver Website</a>
                <a href="logout.php" class="logout">🚪 Terminar Sessão</a>
            </nav>
        </aside>

        <main class="trainer-main">
            <header class="trainer-header">
                <div class="welcome-text"><strong>Painel do Treinador</strong></div>
            </header>

            <section class="trainer-content-box">
                <div class="box-header">
                    <h2>As Minhas Aulas & Alunos Inscritos</h2>
                </div>

                <div class="table-responsive">
                    <table class="table-gym">
                        <thead>
                            <tr>
                                <th>Modalidade / Horário</th>
                                <th>Capacidade Máxima</th>
                                <th>Alunos Inscritos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($minhas_aulas)): ?>
                                <tr>
                                    <td colspan="3" class="text-center-muted">Ainda não tens aulas atribuídas pelo Administrador.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($minhas_aulas as $aula): 
                                    $stmt_alunos = $db->prepare('
                                        SELECT u.nome, u.telemovel 
                                        FROM inscricao i
                                        JOIN utilizador u ON i.id_utilizador = u.id
                                        WHERE i.id_aula = ?
                                    ');
                                    $stmt_alunos->execute([$aula['id']]);
                                    $alunos = $stmt_alunos->fetchAll();
                                ?>
                                    <tr>
                                        <td data-label="Modalidade / Horário:">
                                            <strong><?php echo htmlspecialchars($aula['modalidade'] ?? 'Aula'); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($aula['dia_semana']); ?> às <?php echo htmlspecialchars($aula['hora_inicio']); ?></small>
                                        </td>
                                        <td data-label="Capacidade Máxima:">
                                            <span class="badge-vagas"><?php echo htmlspecialchars($aula['capacidade_max']); ?></span>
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
