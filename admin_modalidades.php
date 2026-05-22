<?php
require_once 'Database.inc.php';
session_start();

// segurança ( o professor tinha falado)
if (!isset($_SESSION['tipo']) || $_SESSION['tipo'] !== 'admin') {
    header("Location: login.php"); //e não for admin, vai para o login
    exit;
}

//ligação à base de dados
$db = get_db();

$acao = $_GET['acao'] ?? 'listar';
$id_editar = $_GET['id'] ?? null;
$mensagem = '';

// ─────────────────────────────────────────
// C & U: CREATE E UPDATE (Processar Formulário)
// ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'] ?? '';
    $descricao = $_POST['descricao'] ?? '';
    $imagem = $_POST['imagem'] ?? '';
    $id = $_POST['id'] ?? null;

    if ($id) {
        $stmt = $db->prepare("UPDATE modalidade SET nome = ?, descricao = ?, imagem = ? WHERE id = ?");
        $stmt->execute([$nome, $descricao, $imagem, $id]);
        $mensagem = "Modalidade atualizada com sucesso!";
    } else {
        $stmt = $db->prepare("INSERT INTO modalidade (nome, descricao, imagem) VALUES (?, ?, ?)");
        $stmt->execute([$nome, $descricao, $imagem]);
        $mensagem = "Nova modalidade adicionada!";
    }
    $acao = 'listar';
}

// ─────────────────────────────────────────
// D: DELETE (Apagar)
// ─────────────────────────────────────────
if ($acao === 'apagar' && $id_editar) {
    $stmt = $db->prepare("DELETE FROM modalidade WHERE id = ?");
    $stmt->execute([$id_editar]);
    $mensagem = "Modalidade apagada!";
    $acao = 'listar';
}

// ─────────────────────────────────────────
// R: READ (Ler dados para edição ou listagem)
// ─────────────────────────────────────────
$modalidade_editar = null;
if ($acao === 'editar' && $id_editar) {
    $stmt = $db->prepare("SELECT * FROM modalidade WHERE id = ?");
    $stmt->execute([$id_editar]);
    $modalidade_editar = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Ler as modalidades para preencher a tabela
$modalidades = $db->query("SELECT * FROM modalidade")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gestão de Modalidades - TripasGYM</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .crud-container { max-width: 1000px; margin: 40px auto; background: white; padding: 30px; border-radius: 8px; }
        .form-crud { display: flex; flex-direction: column; gap: 15px; margin-bottom: 30px; background: #f0f2f5; padding: 20px; border-radius: 4px;}
        .form-crud input, .form-crud textarea { padding: 10px; width: 100%; border: 1px solid #ccc; }
        .action-links a { margin-right: 10px; font-weight: bold; text-decoration: none; }
        .btn-apagar { color: red; }
        .btn-editar { color: #1a2a5e; }
        .msg-alerta { background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; text-align: center; font-weight: bold;}
    </style>
</head>
<body>
    <header>
        <nav class="container">
            <a href="index.php" class="logo"><span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span></a>
            <ul>
                <li><a href="index.php">Voltar ao Site</a></li>
            </ul>
        </nav>
    </header>

    <main class="crud-container">
        <h2>Gestão de Modalidades (CRUD)</h2>
        
        <?php if ($mensagem): ?>
            <div class="msg-alerta"><?php echo htmlspecialchars($mensagem); ?></div>
        <?php endif; ?>

        <form method="POST" action="admin_modalidades.php" class="form-crud">
            <h3><?php echo $modalidade_editar ? 'Editar Modalidade' : 'Adicionar Nova Modalidade'; ?></h3>
            
            <input type="hidden" name="id" value="<?php echo $modalidade_editar['id'] ?? ''; ?>">
            
            <label>Nome da Modalidade:</label>
            <input type="text" name="nome" value="<?php echo htmlspecialchars($modalidade_editar['nome'] ?? ''); ?>" required>
            
            <label>Descrição:</label>
            <textarea name="descricao" rows="3" required><?php echo htmlspecialchars($modalidade_editar['descricao'] ?? ''); ?></textarea>
            
            <label>Caminho da Imagem (Ex: assets/images/classes/nova.png):</label>
            <input type="text" name="imagem" value="<?php echo htmlspecialchars($modalidade_editar['imagem'] ?? ''); ?>">
            
            <button type="submit" class="btn-yellow" style="width: 200px;">
                <?php echo $modalidade_editar ? 'Guardar Alterações' : 'Adicionar'; ?>
            </button>
            <?php if($modalidade_editar): ?>
                <a href="admin_modalidades.php" style="margin-top:10px;">Cancelar Edição</a>
            <?php endif; ?>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Descrição</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($modalidades as $mod): ?>
                <tr>
                    <td><?php echo $mod['id']; ?></td>
                    <td><?php echo htmlspecialchars($mod['nome']); ?></td>
                    <td><?php echo htmlspecialchars($mod['descricao']); ?></td>
                    <td class="action-links">
                        <a href="admin_modalidades.php?acao=editar&id=<?php echo $mod['id']; ?>" class="btn-editar">Editar</a>
                        <a href="admin_modalidades.php?acao=apagar&id=<?php echo $mod['id']; ?>" class="btn-apagar" onclick="return confirm('Tens a certeza que queres apagar esta modalidade?');">Apagar</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </main>
</body>
</html>