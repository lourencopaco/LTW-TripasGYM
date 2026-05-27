<?php
require_once 'Database.inc.php';
session_start();

//seguranla: só adms e instrutores
$is_admin = (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === 1);
$is_instrutor = (isset($_SESSION['nivel']) && $_SESSION['nivel'] == 2);

if (!$is_admin && !$is_instrutor) {
    header("Location: index.php");
    exit;
}

$db = get_db();
$erro = "";
$sucesso = "";

//verifica se o link traz o ID da aula
if (!isset($_GET['id'])) {
    die("Erro: ID da aula não fornecido.");
}
$id_aula = (int)$_GET['id'];

//procura dados da aula para preencher
$stmt_aula = $db->prepare("SELECT * FROM aula WHERE id = ?");
$stmt_aula->execute([$id_aula]);
$aula_atual = $stmt_aula->fetch();

if (!$aula_atual) {
    die("Erro: Aula não encontrada.");
}

//se for instrutor, garante que ele só edita as próprias aulas
if ($is_instrutor) {
    $stmt_inst = $db->prepare("SELECT id FROM instrutor WHERE id_utilizador = ?");
    $stmt_inst->execute([$_SESSION['user_id']]);
    $inst = $stmt_inst->fetch();
    
    if (!$inst || $aula_atual['id_instrutor'] != $inst['id']) {
        die("Erro: Não tens permissão para editar a aula de outro colega.");
    }
}

//atualiza os dados (quando o utilizador clica no botão guardar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $novo_dia = $_POST['dia_semana'];
    $nova_hora = $_POST['hora_inicio'];
    $nova_duracao = (int)$_POST['duração'];
    $nova_capacidade = (int)$_POST['capacidade_max'];

    if (!empty($novo_dia) && !empty($nova_hora) && $nova_duracao > 0 && $nova_capacidade > 0) {
        try {
            $stmt_update = $db->prepare("UPDATE aula SET dia_semana = ?, hora_inicio = ?, duração = ?, capacidade_max = ? WHERE id = ?");
            $stmt_update->execute([$novo_dia, $nova_hora, $nova_duracao, $nova_capacidade, $id_aula]);
            
            //manda para o sítio certo
            if ($is_admin) {
                header("Location: admin_aulas.php");
            } else {
                header("Location: instrutor.php");
            }
            exit;
        } catch (Exception $e) {
            $erro = "Erro ao atualizar a aula.";
        }
    } else {
        $erro = "Preenche todos os campos corretamente.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Editar Aula — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/layout.css">
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span>
      </a>
      <ul>
        <li><a href="<?php echo $is_admin ? 'admin_aulas.php' : 'instrutor.php'; ?>" class="btn-outline" style="padding: 5px 15px;">Voltar Atrás</a></li>
      </ul>
    </nav>
  </header>

  <main class="login-container">
    <div class="login-card" style="max-width: 500px;">
      <h2 class="login-title" style="margin-bottom: 20px;">EDITAR AULA</h2>
      
      <?php if ($erro): ?>
        <p style="color: red; text-align: center; margin-bottom: 15px;"><b><?php echo $erro; ?></b></p>
      <?php endif; ?>

      <form method="POST" action="editar_aula.php?id=<?php echo $id_aula; ?>">
        
        <label class="form-label">Dia da Semana</label>
        <select name="dia_semana" class="form-label" style="width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px;" required>
            <option value="Segunda" <?php echo ($aula_atual['dia_semana'] == 'Segunda') ? 'selected' : ''; ?>>Segunda-feira</option>
            <option value="Terça" <?php echo ($aula_atual['dia_semana'] == 'Terça') ? 'selected' : ''; ?>>Terça-feira</option>
            <option value="Quarta" <?php echo ($aula_atual['dia_semana'] == 'Quarta') ? 'selected' : ''; ?>>Quarta-feira</option>
            <option value="Quinta" <?php echo ($aula_atual['dia_semana'] == 'Quinta') ? 'selected' : ''; ?>>Quinta-feira</option>
            <option value="Sexta" <?php echo ($aula_atual['dia_semana'] == 'Sexta') ? 'selected' : ''; ?>>Sexta-feira</option>
            <option value="Sábado" <?php echo ($aula_atual['dia_semana'] == 'Sábado') ? 'selected' : ''; ?>>Sábado</option>
        </select>
        
        <label class="form-label">Hora de Início</label>
        <input type="time" name="hora_inicio" value="<?php echo htmlspecialchars($aula_atual['hora_inicio']); ?>" required style="width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #ccc;">
        
        <label class="form-label">Duração (Minutos)</label>
        <input type="number" name="duração" value="<?php echo htmlspecialchars($aula_atual['duração']); ?>" required style="width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #ccc;">
        <label class="form-label">Capacidade Máxima</label>
        <input type="number" name="capacidade_max" value="<?php echo htmlspecialchars($aula_atual['capacidade_max']); ?>" required style="width: 100%; padding: 10px; margin-bottom: 25px; border-radius: 5px; border: 1px solid #ccc;">
        
        <button type="submit" class="btn-yellow btn-full">GUARDAR ALTERAÇÕES</button>
      </form>
    </div>
  </main>

</body>
</html>