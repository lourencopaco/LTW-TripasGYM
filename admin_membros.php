<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';
$db = get_db();

$mensagem_sucesso = "";
$mensagem_erro = "";

if (function_exists('verificar_e_criar_sistema_treinadores')) {
    verificar_e_criar_sistema_treinadores();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apagar'])) {
    $id_apagar = (int)$_POST['id_utilizador'];
    try {
        apagar_utilizador($id_apagar);
        $mensagem_sucesso = "Utilizador #$id_apagar apagado com sucesso!";
    } catch (Exception $e) {
        $mensagem_erro = "Erro ao apagar utilizador. Pode ter registos associados.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_toggle_instrutor'])) {
    $id_user = (int)$_POST['id_utilizador'];
    $status_atual = (int)$_POST['status_atual'];
    
    $novo_status = ($status_atual === 1) ? 0 : 1;
    
    try {
        alterar_estatuto_treinador($id_user, $novo_status);
        
        $mensagem_sucesso = ($novo_status === 1) 
            ? "Utilizador promovido a Treinador com sucesso!" 
            : "Estatuto de Treinador removido com sucesso.";
    } catch (Exception $e) {
        $mensagem_erro = "Erro ao atualizar o cargo do utilizador: " . $e->getMessage();
    }
}

// NOVO: Lógica para Tornar / Remover Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_toggle_admin'])) {
    $id_user = (int)$_POST['id_utilizador'];
    $status_admin_atual = (int)$_POST['status_admin_atual'];
    
    $novo_status = ($status_admin_atual === 1) ? 0 : 1;
    
    try {
        $stmt = $db->prepare("UPDATE utilizador SET is_admin = ? WHERE id = ?");
        $stmt->execute([$novo_status, $id_user]);
        
        $mensagem_sucesso = ($novo_status === 1) 
            ? "Membro promovido a Administrador com sucesso!" 
            : "Privilégios de Administrador removidos com sucesso.";
    } catch (Exception $e) {
        $mensagem_erro = "Erro ao atualizar os privilégios: " . $e->getMessage();
    }
}

// NOVO: Busca todos os utilizadores (incluindo admins), mas exclui o admin que tem a sessão iniciada no momento para segurança.
$id_atual = (int)$_SESSION['user_id'];
$utilizadores = $db->query("SELECT id, username, nome, email, telemovel, id_plano, is_treinador, is_admin FROM utilizador WHERE id != $id_atual ORDER BY is_admin DESC, id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Utilizadores — TripasGYM Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/admin_membros.css">
</head>
<body class="admin-body">

    <div class="admin-container">
        
        <aside class="admin-sidebar">
            <div class="sidebar-logo">🏋️ TRIPAS<span>GYM</span> <small class="badge-admin">ADMIN</small></div>
            <nav class="sidebar-nav">
                <a href="admin.php" class="nav-item">📊 Visão Geral</a>
                <a href="admin_membros.php" class="nav-item active">👥 Gerir Utilizadores</a>
                <a href="admin_aulas.php" class="nav-item">📅 Aulas e Horários</a>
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
                <div class="welcome-text"><strong>Gestão de Utilizadores e Sócios</strong></div>
            </header>

            <?php if ($mensagem_sucesso): ?>
                <div class="alert-success-membro">
                    <?php echo htmlspecialchars($mensagem_sucesso); ?>
                </div>
            <?php endif; ?>

            <?php if ($mensagem_erro): ?>
                <div class="alert-danger-membro">
                    ⚠️ <?php echo htmlspecialchars($mensagem_erro); ?>
                </div>
            <?php endif; ?>

            <section class="admin-content-box">
                <div class="box-header">
                    <h2>Utilizadores Registados</h2>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Telemóvel</th>
                                <th>Estatuto</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($utilizadores as $user): ?>
                                <tr>
                                    <td>#<?php echo $user['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($user['nome']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['telemovel'] ?? '---'); ?></td>
                                    <td>
                                        <?php if (isset($user['is_admin']) && $user['is_admin'] == 1): ?>
                                            <span class="badge-admin">👑 Admin</span>
                                        <?php endif; ?>

                                        <?php if ($user['id_plano'] > 0): ?>
                                            <span class="badge-socio">Sócio</span>
                                        <?php else: ?>
                                            <span class="badge-membro">Membro</span>
                                        <?php endif; ?>
                                        
                                        <?php if (isset($user['is_treinador']) && $user['is_treinador'] == 1): ?>
                                            <span class="badge-treinador">🏋️ Treinador</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons-container">
                                            
                                            <form method="POST" onsubmit="return confirm('<?php echo ($user['is_admin'] == 1) ? 'Remover privilégios de Admin deste utilizador?' : 'Dar privilégios totais de Administrador a este utilizador?'; ?>');">
                                                <input type="hidden" name="id_utilizador" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="status_admin_atual" value="<?php echo $user['is_admin'] ?? 0; ?>">
                                                
                                                <?php if (isset($user['is_admin']) && $user['is_admin'] == 1): ?>
                                                    <button type="submit" name="btn_toggle_admin" class="btn-toggle-admin-remove">Remover Admin</button>
                                                <?php else: ?>
                                                    <button type="submit" name="btn_toggle_admin" class="btn-toggle-admin-add">Tornar Admin</button>
                                                <?php endif; ?>
                                            </form>

                                            <form method="POST">
                                                <input type="hidden" name="id_utilizador" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="status_atual" value="<?php echo $user['is_treinador'] ?? 0; ?>">
                                                
                                                <?php if (isset($user['is_treinador']) && $user['is_treinador'] == 1): ?>
                                                    <button type="submit" name="btn_toggle_instrutor" class="btn-toggle-treinador-remove">Remover Treinador</button>
                                                <?php else: ?>
                                                    <button type="submit" name="btn_toggle_instrutor" class="btn-toggle-treinador-add">Tornar Treinador</button>
                                                <?php endif; ?>
                                            </form>

                                            <form method="POST" onsubmit="return confirm('Apagar definitivamente o utilizador <?php echo htmlspecialchars($user['nome']); ?>?');">
                                                <input type="hidden" name="id_utilizador" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="btn_apagar" class="btn-delete-membro">Apagar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>

