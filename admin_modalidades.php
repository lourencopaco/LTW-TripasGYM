<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';
$db = get_db();
$mensagem = "";
$erro = "";

// LÓGICA PARA ADICIONAR MODALIDADE COM IMAGEM
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_criar_modalidade'])) {
    $nome_modalidade = trim($_POST['nome_modalidade']);
    $destaque = isset($_POST['destaque']) ? 1 : 0;
    
    // Lógica de Upload da Imagem
    $caminho_imagem = 'assets/images/classes/default.png'; // Imagem por defeito
    
    if (isset($_FILES['imagem_mod']) && $_FILES['imagem_mod']['error'] === UPLOAD_ERR_OK) {
        $pasta_destino = 'assets/images/classes/';
        if (!is_dir($pasta_destino)) { mkdir($pasta_destino, 0777, true); }

        $extensao = strtolower(pathinfo($_FILES['imagem_mod']['name'], PATHINFO_EXTENSION));
        $novo_nome_foto = 'mod_' . time() . '.' . $extensao;
        $destino_final = $pasta_destino . $novo_nome_foto;

        if (move_uploaded_file($_FILES['imagem_mod']['tmp_name'], $destino_final)) {
            $caminho_imagem = $destino_final;
        }
    }

    if (!empty($nome_modalidade)) {
        try {
            if (criar_modalidade($nome_modalidade, $caminho_imagem, $destaque)) {
                $mensagem = "Modalidade '" . htmlspecialchars($nome_modalidade) . "' adicionada com sucesso!";
            } else {
                $erro = "Não foi possível adicionar a modalidade.";
            }
        } catch (Exception $e) {
            $erro = "Erro ao inserir na base de dados.";
        }
    } else {
        $erro = "O nome não pode estar vazio.";
    }
}

// LÓGICA PARA APAGAR MODALIDADE (Mantém-se igual)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_apagar_modalidade'])) {
    $id_modalidade = (int)$_POST['id_modalidade'];
    try {
        if (apagar_modalidade($id_modalidade)) {
            $mensagem = "Modalidade removida com sucesso!";
        } else {
            $erro = "Erro ao tentar remover a modalidade.";
        }
    } catch (Exception $e) {
        $erro = "Impossível apagar! Existem aulas agendadas que dependem desta modalidade.";
    }
}

$modalidades = get_modalidades();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Modalidades — TripasGYM Admin</title>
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
                <a href="admin_aulas.php" class="nav-item">📅 Aulas e Horários</a>
                <a href="admin_modalidades.php" class="nav-item active">🏷️ Gerir Modalidades</a>
                <a href="#" class="nav-item">💳 Planos de Inscrição</a>
                <hr class="sidebar-divider">
                <a href="index.php" class="nav-item view-site">🌐 Ver Site Público</a>
                <a href="logout.php" class="nav-item logout">🚪 Sair</a>
            </nav>
        </aside>

        <main class="admin-main">
            <header class="admin-header">
                <div class="welcome-text"><strong>Configuração de Modalidades</strong></div>
            </header>

            <?php if ($mensagem): ?>
                <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><strong><?php echo htmlspecialchars($mensagem); ?></strong></div>
            <?php endif; ?>
            <?php if ($erro): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin-bottom: 20px;"><strong><?php echo htmlspecialchars($erro); ?></strong></div>
            <?php endif; ?>

            <section class="admin-content-box" style="margin-bottom: 30px; background: #f1f3f9; border: 1px solid #111e47;">
                <div class="box-header">
                    <h2>Adicionar Nova Modalidade</h2>
                </div>
                <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                    
                    <div style="flex-grow: 1;">
                        <label style="font-size: 13px; font-weight: bold;">Nome (Ex: CROSSFIT):</label><br>
                        <input type="text" name="nome_modalidade" required style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%;">
                    </div>

                    <div>
                        <label style="font-size: 13px; font-weight: bold;">Imagem Promocional:</label><br>
                        <input type="file" name="imagem_mod" accept="image/png, image/jpeg" style="padding: 7px; border-radius: 4px; border: 1px solid #ccc; background: white;">
                    </div>

                    <div style="background: white; padding: 10px; border-radius: 4px; border: 1px solid #ccc;">
                        <label style="font-size: 13px; font-weight: bold; cursor: pointer;">
                            <input type="checkbox" name="destaque" value="1"> 🌟 Mostrar na Homepage? (Máx. 3)
                        </label>
                    </div>

                    <button type="submit" name="btn_criar_modalidade" style="background: #111e47; color: white; border: none; padding: 11px 25px; border-radius: 4px; font-weight: bold; cursor: pointer;">+ ADICIONAR</button>
                </form>
            </section>

            <section class="admin-content-box">
                <div class="box-header">
                    <h2>Modalidades no Sistema</h2>
                </div>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Imagem</th>
                                <th>Nome</th>
                                <th>Homepage?</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($modalidades as $mod): ?>
                                <tr>
                                    <td><img src="<?php echo htmlspecialchars($mod['imagem'] ?? 'assets/images/classes/default.png'); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;"></td>
                                    <td><strong><?php echo htmlspecialchars($mod['nome']); ?></strong></td>
                                    <td>
                                        <?php if (isset($mod['destaque']) && $mod['destaque'] == 1): ?>
                                            <span style="background:#ffcc00; color:#111e47; padding:3px 8px; border-radius:4px; font-size:11px; font-weight:bold;">Sim</span>
                                        <?php else: ?>
                                            <span style="color:#aaa;">Não</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Apagar <?php echo htmlspecialchars($mod['nome']); ?>?');">
                                            <input type="hidden" name="id_modalidade" value="<?php echo $mod['id']; ?>">
                                            <button type="submit" name="btn_apagar_modalidade" style="background: #d9534f; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">Apagar</button>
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