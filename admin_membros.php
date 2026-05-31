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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_criar_conta'])) {
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $nome      = trim($_POST['nome'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telemovel = trim($_POST['telemovel'] ?? '');
    $id_plano  = (int)($_POST['id_plano'] ?? 0);

    if (empty($username) || empty($password) || empty($nome) || empty($email)) {
        $mensagem_erro = "Por favor, preencha todos os campos obrigatórios (*).";
    
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem_erro = "O formato do email introduzido é inválido.";
    
    } elseif (!empty($telemovel) && !preg_match('/^[0-9]{9}$/', $telemovel)) {
        $mensagem_erro = "O número de telemóvel deve conter exatamente 9 dígitos numéricos.";
    
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{8,}$/', $password)) {
        $mensagem_erro = "A password deve ter pelo menos 8 caracteres, incluindo uma letra maiúscula, uma minúscula e um símbolo.";
    
    } else {
        if (get_utilizador_by_username($username)) {
            $mensagem_erro = "O username introduzido já está em uso.";
        } else {
            $criado = criar_utilizador($username, $password, $nome, $email, $telemovel, $id_plano);
            if ($criado) {
                $mensagem_sucesso = "Nova conta criada com sucesso!";
            } else {
                $mensagem_erro = "Erro ao tentar registar a conta.";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_atualizar_conta'])) {
    $id_editar = (int)$_POST['id_utilizador_editar'];
    $username  = trim($_POST['username'] ?? '');
    $nome      = trim($_POST['nome'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telemovel = trim($_POST['telemovel'] ?? '');
    $id_plano  = (int)($_POST['id_plano'] ?? 0);

    $plano_val = ($id_plano === 0) ? null : $id_plano;

    if (empty($username) || empty($nome) || empty($email)) {
        $mensagem_erro = "Os campos Username, Nome e Email são de preenchimento obrigatório.";
    
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem_erro = "O formato do email introduzido é inválido.";
        
    } elseif (!empty($telemovel) && !preg_match('/^[0-9]{9}$/', $telemovel)) {
        $mensagem_erro = "O número de telemóvel deve conter exatamente 9 dígitos numéricos.";
        
    } else {
        $existente = get_utilizador_by_username($username);
        if ($existente && (int)$existente['id'] !== $id_editar) {
            $mensagem_erro = "Este username já está atribuído a outra conta.";
        } else {
            if (admin_atualizar_utilizador($id_editar, $username, $nome, $email, $telemovel, $plano_val)) {
                $mensagem_sucesso = "Dados da conta atualizados com sucesso!";
            } else {
                $mensagem_erro = "Não foi possível atualizar os dados.";
            }
        }
    }
}

$user_a_editar = null;
if (isset($_GET['edit_id'])) {
    $id_get = (int)$_GET['edit_id'];
    $user_a_editar = get_utilizador_by_id($id_get);
}

$planos = get_planos();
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
            <div class="sidebar-logo">
                🏋️ TRIPAS<span>GYM</span> <small class="badge-admin">ADMIN</small>
            </div>
            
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

            <section class="admin-content-box form-membro-box">
                <div class="box-header">
                    <?php if ($user_a_editar): ?>
                        <h2>Editar Dados da Conta (#<?php echo $user_a_editar['id']; ?>)</h2>
                        <span class="subtext">Altere as informações básicas de registo do utilizador</span>
                    <?php else: ?>
                        <h2>Criar Nova Conta</h2>
                        <span class="subtext">Registe manualmente uma nova conta no sistema</span>
                    <?php endif; ?>
                </div>

                <form method="POST" action="admin_membros.php">
                    <?php if ($user_a_editar): ?>
                        <input type="hidden" name="id_utilizador_editar" value="<?php echo $user_a_editar['id']; ?>">
                    <?php endif; ?>

                    <div class="admin-form-row">
                        <div class="admin-form-group">
                            <label for="username">Username *</label>
                            <input type="text" id="username" name="username" class="admin-form-input" required value="<?php echo htmlspecialchars($user_a_editar['username'] ?? ''); ?>">
                        </div>

                        <?php if (!$user_a_editar): ?>
                            <div class="admin-form-group">
                                <label for="password">Password *</label>
                                <input type="password" id="password" name="password" class="admin-form-input" required 
                                       pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).{8,}" 
                                       title="A password deve ter pelo menos 8 caracteres, uma letra maiúscula, uma minúscula e um símbolo.">
                            </div>
                        <?php endif; ?>

                        <div class="admin-form-group">
                            <label for="nome">Nome Completo *</label>
                            <input type="text" id="nome" name="nome" class="admin-form-input" required value="<?php echo htmlspecialchars($user_a_editar['nome'] ?? ''); ?>">
                        </div>

                        <div class="admin-form-group">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" class="admin-form-input" required value="<?php echo htmlspecialchars($user_a_editar['email'] ?? ''); ?>">
                        </div>

                        <div class="admin-form-group">
                            <label for="telemovel">Telemóvel</label>
                            <input type="text" id="telemovel" name="telemovel" class="admin-form-input" 
                                   pattern="[0-9]{9}" 
                                   title="O número deve conter exatamente 9 dígitos numéricos."
                                   value="<?php echo htmlspecialchars($user_a_editar['telemovel'] ?? ''); ?>">
                        </div>

                        <div class="admin-form-group">
                            <label for="id_plano">Plano Associado</label>
                            <select id="id_plano" name="id_plano" class="admin-form-input">
                                <option value="0">Nenhum (Membro Regular)</option>
                                <?php foreach ($planos as $p): ?>
                                    <?php 
                                        $sel = ($user_a_editar && (int)$user_a_editar['id_plano'] === (int)$p['id']) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo $p['id']; ?>" <?php echo $sel; ?>>
                                        <?php echo htmlspecialchars($p['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="admin-form-actions">
                        <?php if ($user_a_editar): ?>
                            <button type="submit" name="btn_atualizar_conta" class="btn-submit-membro">Guardar Alterações</button>
                            <a href="admin_membros.php" class="btn-cancelar-membro">Cancelar Edição</a>
                        <?php else: ?>
                            <button type="submit" name="btn_criar_conta" class="btn-submit-membro">Criar Utilizador</button>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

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
                                            <a href="admin_membros.php?edit_id=<?php echo $user['id']; ?>" class="btn-edit-membro">Editar Dados</a>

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
