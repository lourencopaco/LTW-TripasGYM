<?php
session_start();

// 1. TRANCA DE SEGURANÇA
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';
$db = get_db();
$mensagem = "";

// 2. LÓGICA PARA APAGAR UTILIZADOR
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apagar'])) {
    $id_apagar = (int)$_POST['id_utilizador'];
    try {
        apagar_utilizador($id_apagar);
        $mensagem = "Utilizador #$id_apagar apagado com sucesso!";
    } catch (Exception $e) {
        $mensagem = "Erro ao apagar utilizador. Pode ter registos associados.";
    }
}

// 3. BUSCAR TODOS OS UTILIZADORES (Exceto outros Admins)
$utilizadores = $db->query("SELECT id, username, nome, email, telemovel, id_plano FROM utilizador WHERE is_admin = 0 ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Membros — TripasGYM Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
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
                <a href="#" class="nav-item">💳 Planos de Inscrição</a>
                <hr class="sidebar-divider">
                <a href="index.php" class="nav-item view-site">🌐 Ver Site Público</a>
                <a href="logout.php" class="nav-item logout">🚪 Sair</a>
            </nav>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div class="welcome-text"><strong>Gestão de Utilizadores</strong></div>
            </header>

            <?php if ($mensagem): ?>
                <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($mensagem); ?>
                </div>
            <?php endif; ?>

            <section class="admin-content-box">
                <div class="box-header">
                    <h2>Todos os Registos (<?php echo count($utilizadores); ?>)</h2>
                </div>
                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Email / Telemóvel</th>
                                <th>Estatuto</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($utilizadores as $user): ?>
                                <tr>
                                    <td>#<?php echo $user['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($user['nome']); ?></strong><br><small style="color: #888;">@<?php echo htmlspecialchars($user['username']); ?></small></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?><br><small><?php echo htmlspecialchars($user['telemovel'] ?? '---'); ?></small></td>
                                    <td>
                                        <?php if ($user['id_plano'] > 0): ?>
                                            <span style="background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">Sócio</span>
                                        <?php else: ?>
                                            <span style="background: #e2e3e5; color: #383d41; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">Membro</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Apagar definitivamente o utilizador <?php echo htmlspecialchars($user['nome']); ?>?');">
                                            <input type="hidden" name="id_utilizador" value="<?php echo $user['id']; ?>">
                                            <button type="submit" name="btn_apagar" style="background: #d9534f; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold;">Apagar</button>
                                        </form>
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