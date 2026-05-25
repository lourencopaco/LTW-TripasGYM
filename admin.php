<?php
session_start();

// 1. TRANCA DE SEGURANÇA
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

// 2. IMPORTAR A BASE DE DADOS
require_once 'Database.inc.php';

// 3. CAPTURAR ESTATÍSTICAS RÁPIDAS
try {
    $db = get_db();
    
    // Contar total de MEMBROS (Registados mas sem plano, id_plano = 0 ou NULL)
    $totalMembros = $db->query("SELECT COUNT(*) FROM utilizador WHERE is_admin = 0 AND (id_plano IS NULL OR id_plano = 0)")->fetchColumn();
    
    // Contar total de SÓCIOS (Com plano ativo, id_plano > 0)
    $totalSocios = $db->query("SELECT COUNT(*) FROM utilizador WHERE is_admin = 0 AND id_plano > 0")->fetchColumn();
    
    // Contar total de aulas configuradas
    $totalAulas = $db->query("SELECT COUNT(*) FROM aula")->fetchColumn();
    
    // Procurar os últimos 5 utilizadores registados
    $ultimosRegistos = $db->query("SELECT id, username, nome, email, id_plano FROM utilizador WHERE is_admin = 0 ORDER BY id DESC LIMIT 5")->fetchAll();

} catch (Exception $e) {
    die("Erro ao carregar dados do painel: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Administração — TripasGYM</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin-body">

    <div class="admin-container">
        
        <aside class="admin-sidebar">
            <div class="sidebar-logo">
                🏋️ TRIPAS<span>GYM</span> <small class="badge-admin">ADMIN</small>
            </div>
            
            <nav class="sidebar-nav">
                <a href="admin.php" class="nav-item active">📊 Visão Geral</a>
                <a href="admin_membros.php" class="nav-item">👥 Gerir Utilizadores</a>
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
                <div class="welcome-text">
                    Olá, <strong><?php echo htmlspecialchars($_SESSION['nome']); ?></strong>! Bem-vindo ao backstage.
                </div>
                <div class="admin-avatar">👑 Admin</div>
            </header>

            <section class="admin-stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #e8f5e9; color: #5cb85c;">💳</div>
                    <div class="stat-info">
                        <h3><?php echo $totalSocios; ?></h3>
                        <p>Sócios (Com Plano)</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background: #fff3cd; color: #856404;">👤</div>
                    <div class="stat-info">
                        <h3><?php echo $totalMembros; ?></h3>
                        <p>Membros (Sem Plano)</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon">🏋️‍♂️</div>
                    <div class="stat-info">
                        <h3><?php echo $totalAulas; ?></h3>
                        <p>Aulas Criadas</p>
                    </div>
                </div>
            </section>

            <section class="admin-content-box">
                <div class="box-header">
                    <h2>Últimos Registos</h2>
                    <span class="subtext">Últimas 5 inscrições no site</span>
                </div>
                
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>Estatuto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ultimosRegistos)): ?>
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 20px; color: #888;">Ainda não há utilizadores registados.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ultimosRegistos as $registo): ?>
                                    <tr>
                                        <td>#<?php echo $registo['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($registo['nome']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($registo['email']); ?></td>
                                        <td>
                                            <?php if ($registo['id_plano'] > 0): ?>
                                                <span style="background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">Sócio</span>
                                            <?php else: ?>
                                                <span style="background: #e2e3e5; color: #383d41; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold;">Membro</span>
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