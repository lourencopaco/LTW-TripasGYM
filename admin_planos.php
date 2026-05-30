<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';

$sucesso = "";
$erro = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_editar_plano'])) {
    $id_plano = (int)$_POST['id_plano'];
    $nome_plano = trim($_POST['nome']);
    $preco_mensal = (float)$_POST['preco_mensal'];
    $descricao = trim($_POST['descricao']);

    if (empty($nome_plano) || $preco_mensal < 0) {
        $erro = "Por favor, introduz um nome válido e um preço maior ou igual a 0.";
    } else {
        if (atualizar_plano_completo($id_plano, $nome_plano, $preco_mensal, $descricao)) {
            $sucesso = "Plano \"" . htmlspecialchars($nome_plano) . "\" atualizado com sucesso!";
        } else {
            $erro = "Erro ao atualizar o plano na base de dados.";
        }
    }
}

$lista_planos = get_planos_completo(); 
$lista_socios = get_socios_com_planos();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Painel Admin — Planos & Sócios</title>
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="assets/css/admin_planos.css"> 
</head>
<body class="admin-body">

    <div class="admin-container">
        
        <aside class="admin-sidebar">
            <div class="sidebar-logo">
                🏋️ TRIPAS<span>GYM</span> <small class="badge-admin">ADMIN</small>
            </div>
            
            <nav class="sidebar-nav">
                <a href="admin.php" class="nav-item">📊 Visão Geral</a>
                <a href="admin_membros.php" class="nav-item">👥 Gerir Utilizadores</a>
                <a href="admin_aulas.php" class="nav-item">📅 Aulas e Horários</a>
                <a href="admin_modalidades.php" class="nav-item">🏷️ Gerir Modalidades</a>
                <a href="admin_planos.php" class="nav-item active">💳 Planos de Inscrição</a>
                <a href="admin_equipamentos.php" class="nav-item">🏋️ Equipamentos</a>
                <a href="admin_avaliacoes.php" class="nav-item">⭐ Feedback dos Sócios</a>
                <hr class="sidebar-divider">
                <a href="index.php" class="nav-item view-site">🌐 Ver Site Público</a>
                <a href="logout.php" class="nav-item logout">🚪 Sair</a>
            </nav>
        </aside>

        <main class="admin-main admin-main-planos">
            
            <header class="admin-planos-header">
                <h1>Gestão de Planos e Inscrições</h1>
                <p>Modifique os valores, nomes e caraterísticas separadas por ponto e vírgula (<strong>;</strong>).</p>
            </header>

            <?php if (!empty($sucesso)): ?>
                <div class="alert alert-success"><?php echo $sucesso; ?></div>
            <?php endif; ?>
            <?php if (!empty($erro)): ?>
                <div class="alert alert-danger"><?php echo $erro; ?></div>
            <?php endif; ?>

            <section class="admin-section section-planos">
                <h2 class="section-title">Modificar Planos Disponíveis</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Configuração Completa do Plano</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lista_planos)): ?>
                                <tr>
                                    <td colspan="3" class="text-center">Nenhum plano encontrado.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lista_planos as $plano): ?>
                                    <tr>
                                        <td><strong>#<?php echo $plano['id']; ?></strong></td>
                                        <td>
                                            <form action="admin_planos.php" method="POST" class="form-editar-plano">
                                                <input type="hidden" name="id_plano" value="<?php echo $plano['id']; ?>">
                                                
                                                <input type="text" name="nome" class="input-nome" value="<?php echo htmlspecialchars($plano['nome']); ?>" required placeholder="Nome">
                                                
                                                <input type="number" name="preco_mensal" class="input-preco" step="0.01" value="<?php echo htmlspecialchars($plano['preco_mensal']); ?>" required placeholder="Preço">
                                                
                                                <input type="text" name="descricao" class="input-descricao" value="<?php echo htmlspecialchars($plano['descricao'] ?? ''); ?>" placeholder="Detalhes do plano (separe com ; )" required>
                                        </td>
                                        <td>
                                                <button type="submit" name="btn_editar_plano" class="btn-salvar">Gravar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="admin-section">
                <h2 class="section-title">Lista de Sócios e Planos Ativos</h2>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome do Utilizador</th>
                                <th>E-mail</th>
                                <th>Telemóvel</th>
                                <th>Plano Subscrito</th>
                                <th>Mensalidade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lista_socios)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">Não existem utilizadores registados de momento.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($lista_socios as $socio): ?>
                                    <tr>
                                        <td>#<?php echo $socio['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($socio['nome']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($socio['email']); ?></td>
                                        <td><?php echo htmlspecialchars($socio['telemovel'] ?? '—'); ?></td>
                                        <td>
                                            <?php if (!empty($socio['nome_plano'])): ?>
                                                <span class="badge-plano"><?php echo htmlspecialchars($socio['nome_plano']); ?></span>
                                            <?php else: ?>
                                                <span class="badge-nenhum">Sem Plano Ativo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong>
                                                <?php echo !empty($socio['preco_mensal']) ? number_format($socio['preco_mensal'], 2, ',', '.') . '€' : '0,00€'; ?>
                                            </strong>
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