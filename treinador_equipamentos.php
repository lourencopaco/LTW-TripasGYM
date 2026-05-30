<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_treinador']) || $_SESSION['is_treinador'] !== 1) {
    header("Location: login.php");
    exit;
}

require_once 'Database.inc.php';

$mensagem = "";
$erro      = "";

function processar_upload_imagem_eq(): string {
    if (empty($_FILES['imagem']['name'])) return '';
    $upload_dir = 'assets/images/equipamentos/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
    $ext        = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
    $permitidos = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $permitidos)) return '';
    $nome_ficheiro = 'eq_' . time() . '_' . rand(100, 999) . '.' . $ext;
    $caminho       = $upload_dir . $nome_ficheiro;
    if (move_uploaded_file($_FILES['imagem']['tmp_name'], $caminho)) return $caminho;
    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['btn_criar'])) {
        $nome       = trim($_POST['nome']       ?? '');
        $categoria  = trim($_POST['categoria']  ?? 'Geral');
        $descricao  = trim($_POST['descricao']  ?? '');
        $quantidade = max(1, (int)($_POST['quantidade'] ?? 1));
        $estado     = $_POST['estado']          ?? 'Disponível';
        $imagem     = processar_upload_imagem_eq();

        if ($nome === '') {
            $erro = "O nome do equipamento é obrigatório.";
        } elseif (criar_equipamento($nome, $categoria, $descricao, $quantidade, $estado, $imagem)) {
            $mensagem = "Equipamento adicionado com sucesso!";
        } else {
            $erro = "Erro ao adicionar o equipamento.";
        }
    }

    if (isset($_POST['btn_editar'])) {
        $id           = (int)($_POST['id']           ?? 0);
        $nome         = trim($_POST['nome']           ?? '');
        $categoria    = trim($_POST['categoria']      ?? 'Geral');
        $descricao    = trim($_POST['descricao']      ?? '');
        $quantidade   = max(1, (int)($_POST['quantidade'] ?? 1));
        $estado       = $_POST['estado']              ?? 'Disponível';
        $imagem_atual = $_POST['imagem_atual']        ?? '';
        $imagem_nova  = processar_upload_imagem_eq();
        $imagem       = $imagem_nova ?: $imagem_atual;

        if ($nome === '') {
            $erro = "O nome do equipamento é obrigatório.";
        } elseif (editar_equipamento($id, $nome, $categoria, $descricao, $quantidade, $estado, $imagem)) {
            $mensagem = "Equipamento atualizado com sucesso!";
        } else {
            $erro = "Erro ao atualizar o equipamento.";
        }
    }

    if (isset($_POST['btn_apagar'])) {
        $id = (int)($_POST['id'] ?? 0);
        if (apagar_equipamento($id)) {
            $mensagem = "Equipamento apagado.";
        } else {
            $erro = "Erro ao apagar o equipamento.";
        }
    }

    if (isset($_POST['btn_estado'])) {
        $id     = (int)($_POST['id']         ?? 0);
        $estado = $_POST['novo_estado']      ?? 'Disponível';
        if (alterar_estado_equipamento($id, $estado)) {
            $mensagem = "Estado atualizado.";
        } else {
            $erro = "Erro ao atualizar o estado.";
        }
    }
}

$equipamentos     = get_equipamentos();
$estados_possiveis = ['Disponível', 'Em Manutenção', 'Fora de Serviço'];

$eq_editar = null;
if (isset($_GET['editar'])) {
    $eq_editar = get_equipamento_by_id((int)$_GET['editar']);
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Equipamentos — TripasGYM</title>
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/admin_equipamentos.css">
    <link rel="stylesheet" href="assets/css/treinador.css?v=<?php echo time(); ?>">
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
                <a href="treinador_aulas.php">✏️ Gerir Horários</a>
                <a href="treinador_avaliacoes.php">⭐ O Meu Feedback</a>
                <a href="treinador_equipamentos.php" class="active">🏋️ Equipamentos</a>
                <a href="index.php" class="view-site">🌐 Ver Website</a>
                <a href="logout.php" class="logout">🚪 Terminar Sessão</a>
            </nav>
        </aside>

        <main class="trainer-main">
            <header class="trainer-header">
                <h1>Gerir Equipamentos</h1>
                <p>Adiciona, edita ou verifica o estado das máquinas do ginásio.</p>
            </header>

            <?php if ($mensagem): ?>
                <div class="eq-alerta eq-alerta-sucesso"><?php echo htmlspecialchars($mensagem); ?></div>
            <?php endif; ?>
            <?php if ($erro): ?>
                <div class="eq-alerta eq-alerta-erro"><?php echo htmlspecialchars($erro); ?></div>
            <?php endif; ?>

            <?php if ($eq_editar): ?>
                <div class="trainer-section">
                    <h3 class="section-title">Editar Equipamento: <?php echo htmlspecialchars($eq_editar['nome']); ?></h3>
                    
                    <form method="POST" enctype="multipart/form-data" class="eq-form">
                        <input type="hidden" name="id" value="<?php echo $eq_editar['id']; ?>">
                        <input type="hidden" name="imagem_atual" value="<?php echo htmlspecialchars($eq_editar['imagem'] ?? ''); ?>">
                        
                        <div class="eq-form-grid">
                            <div class="eq-campo">
                                <label class="eq-label">Nome *</label>
                                <input type="text" name="nome" required class="eq-input" value="<?php echo htmlspecialchars($eq_editar['nome']); ?>">
                            </div>
                            <div class="eq-campo">
                                <label class="eq-label">Categoria</label>
                                <input type="text" name="categoria" class="eq-input" value="<?php echo htmlspecialchars($eq_editar['categoria']); ?>">
                            </div>
                            <div class="eq-campo eq-campo-largo">
                                <label class="eq-label">Descrição</label>
                                <textarea name="descricao" rows="3" class="eq-input eq-textarea"><?php echo htmlspecialchars($eq_editar['descricao'] ?? ''); ?></textarea>
                            </div>
                            <div class="eq-campo">
                                <label class="eq-label">Quantidade</label>
                                <input type="number" name="quantidade" min="1" class="eq-input" value="<?php echo $eq_editar['quantidade']; ?>">
                            </div>
                            <div class="eq-campo">
                                <label class="eq-label">Estado</label>
                                <select name="estado" class="eq-input">
                                    <?php foreach ($estados_possiveis as $est): ?>
                                        <option value="<?php echo $est; ?>" <?php echo ($eq_editar['estado'] === $est) ? 'selected' : ''; ?>>
                                            <?php echo $est; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="eq-campo eq-campo-largo">
                                <label class="eq-label">Imagem do Equipamento</label>
                                <input type="file" name="imagem" accept="image/*" class="eq-input">
                            </div>
                        </div>
                        <div class="eq-acoes-celula eq-form-actions">
                            <button type="submit" name="btn_editar" class="btn-yellow">💾 Guardar Alterações</button>
                            <a href="treinador_equipamentos.php" class="btn-dark btn-cancelar">✕ Cancelar</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="trainer-section">
                    <h3 class="section-title">Adicionar Novo Equipamento</h3>
                    <form method="POST" enctype="multipart/form-data" class="eq-form">
                        <div class="eq-form-grid">
                            <div class="eq-campo">
                                <label class="eq-label">Nome *</label>
                                <input type="text" name="nome" required class="eq-input" placeholder="Ex: Passadeira Pro">
                            </div>
                            <div class="eq-campo">
                                <label class="eq-label">Categoria</label>
                                <input type="text" name="categoria" class="eq-input" placeholder="Ex: Cardio">
                            </div>
                            <div class="eq-campo eq-campo-largo">
                                <label class="eq-label">Descrição</label>
                                <textarea name="descricao" rows="2" class="eq-input eq-textarea" placeholder="Descrição opcional..."></textarea>
                            </div>
                            <div class="eq-campo">
                                <label class="eq-label">Quantidade</label>
                                <input type="number" name="quantidade" min="1" value="1" class="eq-input">
                            </div>
                            <div class="eq-campo">
                                <label class="eq-label">Estado Inicial</label>
                                <select name="estado" class="eq-input">
                                    <?php foreach ($estados_possiveis as $est): ?>
                                        <option value="<?php echo $est; ?>"><?php echo $est; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="eq-campo eq-campo-largo">
                                <label class="eq-label">Imagem do Equipamento</label>
                                <input type="file" name="imagem" accept="image/*" class="eq-input">
                            </div>
                        </div>
                        <button type="submit" name="btn_criar" class="btn-yellow eq-btn-submit-mt">+ ADICIONAR EQUIPAMENTO</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="trainer-section">
                <h3 class="section-title">Equipamentos Registados</h3>
                
                <div class="table-responsive">
                    <table class="trainer-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nome</th>
                                <th>Categoria</th>
                                <th>Qtd</th>
                                <th>Estado</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($equipamentos)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted" data-label="Mensagem:">Nenhum equipamento registado.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($equipamentos as $eq): ?>
                                    <tr>
                                        <td data-label="ID:">#<?php echo $eq['id']; ?></td>
                                        <td data-label="Nome:">
                                            <strong><?php echo htmlspecialchars($eq['nome']); ?></strong>
                                            <?php if (!empty($eq['descricao'])): ?>
                                                <br><span class="text-muted eq-descricao-sm"><?php echo htmlspecialchars($eq['descricao']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Categoria:">
                                            <span class="badge-vagas"><?php echo htmlspecialchars($eq['categoria']); ?></span>
                                        </td>
                                        <td data-label="Qtd:"><?php echo $eq['quantidade']; ?></td>
                                        <td data-label="Estado:">
                                            <form method="POST" class="eq-form-inline">
                                                <input type="hidden" name="id" value="<?php echo $eq['id']; ?>">
                                                <select name="novo_estado" class="eq-input eq-input-sm">
                                                    <?php foreach ($estados_possiveis as $est): ?>
                                                        <option value="<?php echo $est; ?>" <?php echo ($eq['estado'] === $est) ? 'selected' : ''; ?>>
                                                            <?php echo $est; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" name="btn_estado" class="eq-btn-tick m-0">✓</button>
                                            </form>
                                        </td>
                                        <td data-label="Ações:">
                                            <div class="eq-acoes-celula eq-acoes-right">
                                                <a href="?editar=<?php echo $eq['id']; ?>" class="eq-btn-editar">Editar</a>
                                                <form method="POST" onsubmit="return confirm('Apagar este equipamento?');" class="m-0">
                                                    <input type="hidden" name="id" value="<?php echo $eq['id']; ?>">
                                                    <button type="submit" name="btn_apagar" class="eq-btn-apagar">Apagar</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>
</body>
</html>