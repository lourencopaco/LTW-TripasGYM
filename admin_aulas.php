<?php
session_start();

// 🛠️ DICA DE MESTRE: Descomenta as 3 linhas abaixo se a página voltar a ficar em branco. 
// O PHP vai deixar de esconder o jogo e diz-te exatamente em que linha está o erro!
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';
$db = get_db();
$mensagem = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apagar_aula'])) {
    $id_aula = (int)$_POST['id_aula'];
    try {
        $db->prepare('DELETE FROM inscricao WHERE id_aula = ?')->execute([$id_aula]);
        $db->prepare('DELETE FROM aula WHERE id = ?')->execute([$id_aula]);
        $mensagem = "Aula apagada com sucesso!";
    } catch (Exception $e) {
        $mensagem = "Erro ao apagar a aula.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_criar_aula'])) {
    $id_mod         = (int)$_POST['modalidade'];
    $id_ins         = (int)$_POST['id_instrutor'];
    $id_equipamento = !empty($_POST['id_equipamento']) ? (int)$_POST['id_equipamento'] : null;
    $dia            = $_POST['dia'];
    $hora           = $_POST['hora'];
    $cap            = (int)$_POST['capacidade'];

    try {
        $stmt = $db->prepare('INSERT INTO aula (id_modalidade, id_instrutor, id_equipamento, dia_semana, hora_inicio, capacidade_max) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$id_mod, $id_ins, $id_equipamento, $dia, $hora, $cap]);
        $mensagem = "Nova aula adicionada!";
    } catch (Exception $e) {
        $mensagem = "Erro na Base de Dados: " . $e->getMessage();
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_guardar_edicao'])) {
    $id_aula        = (int)$_POST['id_aula'];
    $id_mod         = (int)$_POST['modalidade'];
    $id_ins         = (int)$_POST['id_instrutor'];
    $id_equipamento = !empty($_POST['id_equipamento']) ? (int)$_POST['id_equipamento'] : null;
    $dia            = $_POST['dia'];
    $hora           = $_POST['hora'];
    $cap            = (int)$_POST['capacidade'];

    try {
        $stmt_update = $db->prepare('
            UPDATE aula 
            SET id_modalidade = ?, id_instrutor = ?, id_equipamento = ?, dia_semana = ?, hora_inicio = ?, capacidade_max = ? 
            WHERE id = ?
        ');
        $stmt_update->execute([$id_mod, $id_ins, $id_equipamento, $dia, $hora, $cap, $id_aula]);
        $mensagem = "Aula atualizada com sucesso!";
    } catch (Exception $e) {
        $mensagem = "Erro ao atualizar a aula: " . $e->getMessage();
    }
}

$aula_em_edicao = null;
if (isset($_GET['editar'])) {
    $id_editar = (int)$_GET['editar'];
    $stmt_busca = $db->prepare('SELECT * FROM aula WHERE id = ?');
    $stmt_busca->execute([$id_editar]);
    $aula_em_edicao = $stmt_busca->fetch();
}

$aulas       = get_aulas();
$modalidades = get_modalidades();

$equipamentos = [];
if (function_exists('get_equipamentos')) {
    $equipamentos = get_equipamentos();
} else {
    $equipamentos = $db->query('SELECT * FROM equipamento')->fetchAll();
}

$lista_instrutores = $db->query("
    SELECT instrutor.id, utilizador.nome
    FROM instrutor
    JOIN utilizador ON instrutor.id_utilizador = utilizador.id
    WHERE utilizador.is_treinador = 1
    ORDER BY utilizador.nome ASC
")->fetchAll();

$dias_semana = [
    'Segunda' => 'Segunda-feira',
    'Terca'   => 'Terça-feira',
    'Quarta'  => 'Quarta-feira',
    'Quinta'  => 'Quinta-feira',
    'Sexta'   => 'Sexta-feira',
    'Sabado'  => 'Sábado'
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Aulas — TripasGYM Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/admin_aulas.css">
</head>
<body class="admin-body">

    <div class="admin-container">

        <aside class="admin-sidebar">
            <div class="sidebar-logo">🏋️ TRIPAS<span>GYM</span> <small class="badge-admin">ADMIN</small></div>
            <nav class="sidebar-nav">
                <a href="admin.php" class="nav-item">📊 Visão Geral</a>
                <a href="admin_membros.php" class="nav-item">👥 Gerir Utilizadores</a>
                <a href="admin_aulas.php" class="nav-item active">📅 Aulas e Horários</a>
                <a href="admin_modalidades.php" class="nav-item">🏷️ Gerir Modalidades</a>
                <a href="admin_planos.php" class="nav-item">💳 Planos de Inscrição</a>
                <a href="admin_equipamentos.php" class="nav-item">🏋️ Equipamentos</a>
                <a href="admin_avaliacoes.php" class="nav-item">⭐ Feedback dos Sócios</a>
                <hr class="sidebar-divider">
                <a href="index.php" class="nav-item view-site">🌐 Ver Site Público</a>
                <a href="logout.php" class="nav-item logout">🚪 Sair</a>
            </nav>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div class="welcome-text"><strong>Gestão de Calendário de Aulas</strong></div>
            </header>

            <?php if ($mensagem): ?>
                <div class="alert-success-aula"><?php echo htmlspecialchars($mensagem); ?></div>
            <?php endif; ?>

            <?php if ($aula_em_edicao): ?>
                <!-- ========================= FORMULÁRIO DE EDIÇÃO ========================= -->
                <section class="admin-content-box box-create-aula">
                    <div class="box-header">
                        <h2>Editar Aula #<?php echo $aula_em_edicao['id']; ?></h2>
                    </div>
                    <form method="POST" class="form-criar-aula">
                        <input type="hidden" name="id_aula" value="<?php echo $aula_em_edicao['id']; ?>">
                        
                        <div>
                            <label class="form-label-aula">Modalidade:</label>
                            <select name="modalidade" required class="input-aula w-modalidade">
                                <option value="">(Escolher)</option>
                                <?php foreach ($modalidades as $mod): ?>
                                    <option value="<?php echo $mod['id']; ?>" <?php echo ($mod['id'] == $aula_em_edicao['id_modalidade']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($mod['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-aula">Treinador:</label>
                            <select name="id_instrutor" required class="input-aula w-modalidade">
                                <?php if (count($lista_instrutores) > 0): ?>
                                    <option value="">(Escolher Treinador)</option>
                                    <?php foreach ($lista_instrutores as $ins): ?>
                                        <option value="<?php echo $ins['id']; ?>" <?php echo ($ins['id'] == $aula_em_edicao['id_instrutor']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($ins['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled selected>Nenhum treinador disponível</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-aula">Equipamento (opcional):</label>
                            <select name="id_equipamento" class="input-aula w-modalidade">
                                <option value="">Sem equipamento específico</option>
                                <?php foreach ($equipamentos as $eq): ?>
                                    <option value="<?php echo $eq['id']; ?>" <?php echo ($eq['id'] == $aula_em_edicao['id_equipamento']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($eq['nome']); ?> (<?php echo htmlspecialchars($eq['estado']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-aula">Dia da Semana:</label>
                            <select name="dia" required class="input-aula w-dia">
                                <?php 
                                foreach ($dias_semana as $val => $label) {
                                    $selected = ($val === $aula_em_edicao['dia_semana'] || $label === $aula_em_edicao['dia_semana']) ? 'selected' : '';
                                    echo "<option value=\"$val\" $selected>$label</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-aula">Hora:</label>
                            <input type="time" name="hora" value="<?php echo htmlspecialchars($aula_em_edicao['hora_inicio']); ?>" required class="input-time-aula">
                        </div>
                        <div>
                            <label class="form-label-aula">Lotação Max:</label>
                            <input type="number" name="capacidade" min="1" value="<?php echo htmlspecialchars($aula_em_edicao['capacidade_max']); ?>" required class="input-aula w-capacidade">
                        </div>
                        <div class="form-actions-aula" style="display: flex; gap: 10px; align-items: flex-end;">
                            <button type="submit" name="btn_guardar_edicao" class="btn-add-aula">💾 Guardar Alterações</button>
                            <a href="admin_aulas.php" class="btn-cancel-aula" style="padding: 10px 15px; background: #e0e0e0; color: #333; text-decoration: none; border-radius: 5px; font-weight: bold;">Cancelar</a>
                        </div>
                    </form>
                </section>

            <?php else: ?>
                <!-- ========================= FORMULÁRIO DE CRIAÇÃO ========================= -->
                <section class="admin-content-box box-create-aula">
                    <div class="box-header">
                        <h2>Agendar Nova Aula</h2>
                    </div>
                    <form method="POST" class="form-criar-aula">
                        <div>
                            <label class="form-label-aula">Modalidade:</label>
                            <select name="modalidade" required class="input-aula w-modalidade">
                                <option value="">(Escolher)</option>
                                <?php foreach ($modalidades as $mod): ?>
                                    <option value="<?php echo $mod['id']; ?>">
                                        <?php echo htmlspecialchars($mod['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-aula">Treinador:</label>
                            <select name="id_instrutor" required class="input-aula w-modalidade">
                                <?php if (count($lista_instrutores) > 0): ?>
                                    <option value="">(Escolher Treinador)</option>
                                    <?php foreach ($lista_instrutores as $ins): ?>
                                        <option value="<?php echo $ins['id']; ?>">
                                            <?php echo htmlspecialchars($ins['nome']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled selected>Nenhum treinador disponível</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-aula">Equipamento (opcional):</label>
                            <select name="id_equipamento" class="input-aula w-modalidade">
                                <option value="">Sem equipamento específico</option>
                                <?php foreach ($equipamentos as $eq): ?>
                                    <option value="<?php echo $eq['id']; ?>">
                                        <?php echo htmlspecialchars($eq['nome']); ?> (<?php echo htmlspecialchars($eq['estado']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-aula">Dia da Semana:</label>
                            <select name="dia" required class="input-aula w-dia">
                                <option value="Segunda">Segunda-feira</option>
                                <option value="Terca">Terça-feira</option>
                                <option value="Quarta">Quarta-feira</option>
                                <option value="Quinta">Quinta-feira</option>
                                <option value="Sexta">Sexta-feira</option>
                                <option value="Sabado">Sábado</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-aula">Hora:</label>
                            <input type="time" name="hora" required class="input-time-aula">
                        </div>
                        <div>
                            <label class="form-label-aula">Lotação Max:</label>
                            <input type="number" name="capacidade" min="1" value="20" required class="input-aula w-capacidade">
                        </div>
                        <div>
                            <button type="submit" name="btn_criar_aula" class="btn-add-aula">+ CRIAR AULA</button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <section class="admin-content-box">
                <div class="box-header">
                    <h2>Aulas Agendadas</h2>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Modalidade</th>
                                <th>Treinador</th>
                                <th>Equipamento</th>
                                <th>Dia</th>
                                <th>Hora</th>
                                <th>Lotação</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($aulas)): ?>
                                <tr><td colspan="7" class="text-center">Não existem aulas criadas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($aulas as $aula): ?>
                                    <?php 
                                        // Substituição da função contar_inscritos pela query direta para não dar Erro Fatal
                                        $stmt_vagas = $db->prepare('SELECT COUNT(*) FROM inscricao WHERE id_aula = ?');
                                        $stmt_vagas->execute([$aula['id']]);
                                        $vagas_ocupadas = $stmt_vagas->fetchColumn(); 
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($aula['modalidade']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($aula['instrutor'] ?? 'Não atribuído'); ?></td>
                                        <td>
                                            <?php if (!empty($aula['equipamento_nome'])): ?>
                                                <span class="badge-equipamento"><?php echo htmlspecialchars($aula['equipamento_nome']); ?></span>
                                            <?php else: ?>
                                                <span class="badge-sem-equipamento">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($aula['dia_semana']); ?></td>
                                        <td><?php echo htmlspecialchars($aula['hora_inicio']); ?></td>
                                        <td>
                                            <span class="badge-vagas">
                                                <?php echo $vagas_ocupadas; ?> / <?php echo $aula['capacidade_max']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 8px; justify-content: center;">
                                                <a href="admin_aulas.php?editar=<?php echo $aula['id']; ?>" class="btn-edit-aula">Editar</a>                                                <form method="POST" onsubmit="return confirm('Apagar esta aula?');" style="margin: 0;">
                                                    <input type="hidden" name="id_aula" value="<?php echo $aula['id']; ?>">
                                                    <button type="submit" name="btn_apagar_aula" class="btn-delete-aula">Apagar</button>
                                                </form>
                                            </div>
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