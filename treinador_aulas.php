<?php
session_start();
require_once 'Database.inc.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_treinador']) || $_SESSION['is_treinador'] !== 1) {
    header("Location: login.php");
    exit;
}

$id_utilizador_logado = (int)$_SESSION['user_id'];
$db = get_db();
$mensagem = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_guardar_aula'])) {
    $id_aula = (int)$_POST['id_aula'];
    $dia = $_POST['dia_semana'];
    $hora = $_POST['hora_inicio'];
    $cap = (int)$_POST['capacidade_max'];

    try {
        $stmt_update = $db->prepare('
            UPDATE aula 
            SET dia_semana = ?, hora_inicio = ?, capacidade_max = ? 
            WHERE id = ? AND id_instrutor = (SELECT id FROM instrutor WHERE id_utilizador = ?)
        ');
        $stmt_update->execute([$dia, $hora, $cap, $id_aula, $id_utilizador_logado]);
        $mensagem = "Aula atualizada com sucesso!";
    } catch (Exception $e) {
        $mensagem = "Erro ao atualizar a aula.";
    }
}

$minhas_aulas = get_aulas_por_treinador($id_utilizador_logado);
$aula_em_edicao = null;

if (isset($_GET['editar'])) {
    $id_editar = (int)$_GET['editar'];
    $stmt_busca = $db->prepare('
        SELECT a.*, m.nome AS modalidade 
        FROM aula a
        JOIN modalidade m ON a.id_modalidade = m.id
        WHERE a.id = ? AND a.id_instrutor = (SELECT id FROM instrutor WHERE id_utilizador = ?)
    ');
    $stmt_busca->execute([$id_editar, $id_utilizador_logado]);
    $aula_em_edicao = $stmt_busca->fetch();
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Horários — TripasGYM</title>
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
                <a href="treinador_aulas.php" class="active">✏️ Gerir Horários</a>
                <a href="treinador_avaliacoes.php">⭐ O Meu Feedback</a>
                <a href="treinador_equipamentos.php" >🏋️ Equipamentos</a> 
                <a href="index.php" class="view-site">🌐 Ver Website</a>
                <a href="logout.php" class="logout">🚪 Terminar Sessão</a>
            </nav>
        </aside>

        <main class="trainer-main">
            <header class="trainer-header">
                <div class="welcome-text"><strong>Gestão de Horários</strong></div>
            </header>

            <section class="trainer-content-box">
                <?php if (!empty($mensagem)): ?>
                    <div class="alert-gym-success">
                        <?php echo $mensagem; ?>
                    </div>
                <?php endif; ?>

                <?php if ($aula_em_edicao): ?>
                    <div class="edit-form-box">
                        <h3>A editar horário de: <?php echo htmlspecialchars($aula_em_edicao['modalidade'] ?? 'Aula'); ?></h3>
                        <form method="POST" action="treinador_aulas.php">
                            <input type="hidden" name="id_aula" value="<?php echo $aula_em_edicao['id']; ?>">
                            
                            <div class="form-group-gym">
                                <label>Dia da Semana</label>
                                <select name="dia_semana" required>
                                    <?php 
                                    $dias = ['Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
                                    foreach ($dias as $d) {
                                        $selected = ($d === $aula_em_edicao['dia_semana']) ? 'selected' : '';
                                        echo "<option value=\"$d\" $selected>$d</option>";
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="form-group-gym">
                                <label>Hora de Início</label>
                                <input type="time" name="hora_inicio" value="<?php echo htmlspecialchars($aula_em_edicao['hora_inicio']); ?>" required>
                            </div>

                            <div class="form-group-gym">
                                <label>Capacidade Máxima</label>
                                <input type="number" name="capacidade_max" min="1" max="100" value="<?php echo htmlspecialchars($aula_em_edicao['capacidade_max']); ?>" required>
                            </div>

                            <div class="form-actions-gym">
                                <button type="submit" name="btn_guardar_aula" class="btn-save-gym">💾 Guardar Alterações</button>
                                <a href="treinador_aulas.php" class="btn-cancel-gym">Cancelar</a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="box-header">
                    <h2>Os Meus Horários Disponíveis</h2>
                </div>

                <div class="table-responsive">
                    <table class="table-gym">
                        <thead>
                            <tr>
                                <th>Modalidade</th>
                                <th>Horário</th>
                                <th>Vagas (Ocupadas / Total)</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($minhas_aulas)): ?>
                                <tr>
                                    <td colspan="4" class="text-center-muted">Ainda não tens aulas atribuídas pelo Administrador.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($minhas_aulas as $aula): 
                                    $stmt_vagas = $db->prepare('SELECT COUNT(*) FROM inscricao WHERE id_aula = ?');
                                    $stmt_vagas->execute([$aula['id']]);
                                    $vagas_ocupadas = $stmt_vagas->fetchColumn();
                                ?>
                                    <tr>
                                        <td data-label="Modalidade:"><strong><?php echo htmlspecialchars($aula['modalidade'] ?? 'Aula'); ?></strong></td>
                                        <td data-label="Horário:"><?php echo htmlspecialchars($aula['dia_semana']); ?> às <?php echo htmlspecialchars($aula['hora_inicio']); ?></td>
                                        <td data-label="Vagas:">
                                            <span class="badge-vagas"><?php echo $vagas_ocupadas; ?> / <?php echo htmlspecialchars($aula['capacidade_max']); ?></span>
                                        </td>
                                        <td data-label="Ações:">
                                            <a href="treinador_aulas.php?editar=<?php echo $aula['id']; ?>" class="btn-edit-aula">✏️ Editar</a>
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