<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';
$db = get_db();
$mensagem = "";

// 1. LÓGICA PARA APAGAR AULA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apagar_aula'])) {
    $id_aula = (int)$_POST['id_aula'];
    try {
        // Primeiro, apaga as inscrições dessa aula para não dar erro de "foreign key"
        $db->prepare('DELETE FROM inscricao WHERE id_aula = ?')->execute([$id_aula]);
        $db->prepare('DELETE FROM aula WHERE id = ?')->execute([$id_aula]);
        $mensagem = "Aula apagada com sucesso!";
    } catch (Exception $e) {
        $mensagem = "Erro ao apagar a aula.";
    }
}

// 2. LÓGICA PARA CRIAR NOVA AULA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_criar_aula'])) {
    $id_mod = (int)$_POST['modalidade'];
    $dia = $_POST['dia'];
    $hora = $_POST['hora'];
    $cap = (int)$_POST['capacidade'];

    try {
        $stmt = $db->prepare('INSERT INTO aula (id_modalidade, dia_semana, hora_inicio, capacidade_max) VALUES (?, ?, ?, ?)');
        $stmt->execute([$id_mod, $dia, $hora, $cap]);
        $mensagem = "Nova aula adicionada ao calendário!";
    } catch (Exception $e) {
        $mensagem = "Erro ao criar a aula. Verifica os dados.";
    }
}

// 3. BUSCAR DADOS PARA EXIBIR
$aulas = get_aulas(); // Usa a tua função pronta!
$modalidades = get_modalidades(); // Para o dropdown
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Aulas — TripasGYM Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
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
                <a href="#" class="nav-item">💳 Planos de Inscrição</a>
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
                <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <section class="admin-content-box" style="margin-bottom: 30px; background: #fff9e6; border: 1px solid #ffcc00;">
                <div class="box-header">
                    <h2>Adicionar Nova Aula</h2>
                </div>
                <form method="POST" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                    
                    <div>
                        <label style="font-size: 13px; font-weight: bold;">Modalidade:</label><br>
                        <select name="modalidade" required style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 180px;">
                            <?php foreach ($modalidades as $mod): ?>
                                <option value="<?php echo $mod['id']; ?>"><?php echo htmlspecialchars($mod['nome']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label style="font-size: 13px; font-weight: bold;">Dia da Semana:</label><br>
                        <select name="dia" required style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 150px;">
                            <option value="Segunda">Segunda-feira</option>
                            <option value="Terça">Terça-feira</option>
                            <option value="Quarta">Quarta-feira</option>
                            <option value="Quinta">Quinta-feira</option>
                            <option value="Sexta">Sexta-feira</option>
                            <option value="Sábado">Sábado</option>
                        </select>
                    </div>

                    <div>
                        <label style="font-size: 13px; font-weight: bold;">Hora (Ex: 18:00):</label><br>
                        <input type="time" name="hora" required style="padding: 9px; border-radius: 4px; border: 1px solid #ccc;">
                    </div>

                    <div>
                        <label style="font-size: 13px; font-weight: bold;">Lotação Max:</label><br>
                        <input type="number" name="capacidade" min="1" value="20" required style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 80px;">
                    </div>

                    <button type="submit" name="btn_criar_aula" style="background: #111e47; color: white; border: none; padding: 11px 20px; border-radius: 4px; font-weight: bold; cursor: pointer;">+ CRIAR AULA</button>
                </form>
            </section>

            <section class="admin-content-box">
                <div class="box-header">
                    <h2>Aulas Agendadas (<?php echo count($aulas); ?>)</h2>
                </div>
                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Modalidade</th>
                                <th>Dia</th>
                                <th>Hora</th>
                                <th>Inscritos</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($aulas)): ?>
                                <tr><td colspan="5" style="text-align:center;">Não existem aulas criadas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($aulas as $aula): ?>
                                    <?php 
                                        // Usa a tua função para contar quantos inscritos existem nesta aula
                                        $vagas_ocupadas = contar_inscritos($aula['id']); 
                                    ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($aula['modalidade']); ?></strong><br><small>Instrutor: <?php echo htmlspecialchars($aula['instrutor'] ?? 'N/A'); ?></small></td>
                                        <td><?php echo htmlspecialchars($aula['dia_semana']); ?></td>
                                        <td><?php echo htmlspecialchars($aula['hora_inicio']); ?></td>
                                        <td>
                                            <span style="background: #eee; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                                                <?php echo $vagas_ocupadas; ?> / <?php echo $aula['capacidade_max']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Apagar esta aula? As inscrições feitas serão perdidas.');">
                                                <input type="hidden" name="id_aula" value="<?php echo $aula['id']; ?>">
                                                <button type="submit" name="btn_apagar_aula" style="background: #d9534f; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold;">Apagar</button>
                                            </form>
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