
<!-- este ficheiro serve caso queiramos dar permissao aos intrutores para cirar aulas também -->
<?php
require_once 'Database.inc.php';
session_start();

//segurança: só entram treinadores (nível 2)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['nivel']) || $_SESSION['nivel'] != 2) {
    header("Location: index.php");
    exit;
}

$db = get_db();
$user_id = $_SESSION['user_id'];
$erro = "";

// procura o ID real do instrutor
$stmt = $db->prepare("SELECT id FROM instrutor WHERE id_utilizador = ?");
$stmt->execute([$user_id]);
$instrutor = $stmt->fetch();

if (!$instrutor) {
    die("Erro: Não estás associado a um instrutor.");
}
$id_instrutor = $instrutor['id'];

//procura modalidades para preencher as opções de escolha
$modalidades = get_modalidades();

//create do CRUD: guardar a aula na base de dados
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_modalidade = (int)$_POST['id_modalidade'];
    $dia_semana = $_POST['dia_semana'];
    $hora_inicio = $_POST['hora_inicio'];
    $duração = (int)$_POST['duração'];
    $capacidade_max = (int)$_POST['capacidade_max'];

    //pequena validação para garantir que não mandam campos vazios
    if ($id_modalidade > 0 && !empty($dia_semana) && !empty($hora_inicio) && $duração > 0 && $capacidade_max > 0) {
        try{
            //garantir que os dados vão para os sitios certos
            $stmt_insert = $db->prepare("INSERT INTO aula (id_modalidade, id_instrutor, dia_semana, hora_inicio, duração, capacidade_max) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_insert->execute([$id_modalidade, $id_instrutor, $dia_semana, $hora_inicio, $duração, $capacidade_max]);
            
            //sucesso! redireciona de volta para a tabela
            header("Location: instrutor.php");
            exit;
        } catch (Exception $e) {
            $erro = "Ocorreu um erro ao guardar na base de dados.";
        }
    } else {
        $erro = "Por favor, preenche todos os campos corretamente.";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Criar Nova Aula — TripasGYM</title>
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
        <li><a href="instrutor.php" class="btn-outline" style="padding: 5px 15px;">Voltar Atrás</a></li>
      </ul>
    </nav>
  </header>

  <main class="login-container">
    <div class="login-card" style="max-width: 500px;">
      <h2 class="login-title" style="margin-bottom: 20px;">CRIAR NOVA AULA</h2>
      
      <?php if ($erro): ?>
        <p style="color: red; text-align: center; margin-bottom: 15px;"><b><?php echo $erro; ?></b></p>
      <?php endif; ?>

      <form method="POST" action="criar_aula.php">
        
        <label class="form-label">Modalidade</label>
        <select name="id_modalidade" class="form-label" style="width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px;" required>
            <option value="">-- Escolhe uma Modalidade --</option>
            <?php foreach ($modalidades as $mod): ?>
                <option value="<?php echo $mod['id']; ?>"><?php echo htmlspecialchars($mod['nome']); ?></option>
            <?php endforeach; ?>
        </select>
        
        <label class="form-label">Dia da Semana</label>
        <select name="dia_semana" class="form-label" style="width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px;" required>
            <option value="Segunda">Segunda-feira</option>
            <option value="Terça">Terça-feira</option>
            <option value="Quarta">Quarta-feira</option>
            <option value="Quinta">Quinta-feira</option>
            <option value="Sexta">Sexta-feira</option>
            <option value="Sábado">Sábado</option>
        </select>
        
        <label class="form-label">Hora de Início</label>
        <input type="time" name="hora_inicio" required style="width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #ccc;">
        
        <label class="form-label">Duração (Minutos)</label>
        <input type="number" name="duração" placeholder="Ex: 60" value="60" required style="width: 100%; padding: 10px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #ccc;">

        <label class="form-label">Capacidade Máxima</label>
        <input type="number" name="capacidade_max" placeholder="Ex: 20" value="20" required style="width: 100%; padding: 10px; margin-bottom: 25px; border-radius: 5px; border: 1px solid #ccc;">
        
        <button type="submit" class="btn-yellow btn-full">GUARDAR AULA</button>
      </form>
    </div>
  </main>

</body>
</html>