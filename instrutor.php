<?php
require_once 'Database.inc.php';
session_start();

// caso de segurança : caso dê um bug e apareça o botao a alguem que nao é de nivel ou nao está logado, manda o para a pagina inicial
if (!isset($_SESSION['user_id']) || !isset($_SESSION['nivel']) || $_SESSION['nivel'] != 2) {
    header("Location: index.php");
    exit;
}

$db = get_db();
$user_id = $_SESSION['user_id'];

//procura na database qual é o instrutor
$stmt = $db->prepare("SELECT id, nome FROM instrutor WHERE id_utilizador = ?");
$stmt->execute([$user_id]);
$dados_instrutor = $stmt->fetch();

if (!$dados_instrutor) {
    die("Erro: A tua conta tem nível 2, mas não estás associado a nenhum instrutor na base de dados!");
}

$id_instrutor_real = $dados_instrutor['id'];
$nome_instrutor = $dados_instrutor['nome'];

?>

<?php
//usar o CRUD para sacar as aulas do treinador- gracias professor 
$stmt_aulas = $db->prepare("
    SELECT aula.*, modalidade.nome AS nome_modalidade 
    FROM aula 
    JOIN modalidade ON aula.id_modalidade = modalidade.id 
    WHERE aula.id_instrutor = ?
    ORDER BY aula.dia_semana, aula.hora_inicio
");
$stmt_aulas->execute([$id_instrutor_real]);
$aulas = $stmt_aulas->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Área do Treinador — TripasGYM</title>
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
        <li><a href="index.php">INÍCIO</a></li>
        <li><a href="classes.php">AULAS</a></li>
        <li><a href="perfil.php">OLÁ, <?php echo htmlspecialchars($nome_instrutor); ?> (TREINADOR)</a></li>
        <li><a href="logout.php" class="nav-logout">SAIR</a></li>
      </ul>
    </nav>
  </header>

  <main class="container page-content">
    <h1 class="main-page-title">As Minhas Aulas</h1>
    <p style="text-align: center; margin-bottom: 30px; color: #666;">
        Bem-vindo, Treinador <b><?php echo htmlspecialchars($nome_instrutor); ?></b>. Aqui podes ver e gerir o teu mapa de aulas.
    </p>

    <!-- caso queiramos dar permissao ao instrutor para criar aulas, já fica (enquano tenho cabeça)-->
    <!--<div style="text-align: right; margin-bottom: 20px;"> 
        <a href="criar_aula.php" class="btn-yellow" style="font-size: 14px; padding: 10px 20px;">+ Criar Nova Aula</a>
    </div> -->

    <?php if (empty($aulas)): ?>
        <p style="text-align: center; color: #888; font-size: 1.1rem; margin-top: 40px;">
            Ainda não tens nenhuma aula agendada.
        </p>
    <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Modalidade</th>
              <th>Dia da Semana</th>
              <th>Hora de Início</th>
              <th>Duração</th>
              <th>Capacidade Max.</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($aulas as $aula): ?>
              <tr>
                <td><?php echo htmlspecialchars($aula['nome_modalidade']); ?></td>
                <td><?php echo htmlspecialchars($aula['dia_semana']); ?></td>
                <td><?php echo htmlspecialchars($aula['hora_inicio']); ?></td>
                <td><?php echo htmlspecialchars($aula['duração']);  ?></td>
                <td><?php echo htmlspecialchars($aula['capacidade_max']); ?></td>
                <td>
                  <a href="editar_aula.php?id=<?php echo $aula['id']; ?>" class="btn-yellow" style="padding: 6px 12px; font-size: 12px; margin-right: 5px;">Editar</a>
                  <a href="eliminar_aula.php?id=<?php echo $aula['id']; ?>" class="btn-danger" style="padding: 6px 12px; font-size: 12px; display: inline-block; width: auto; margin-top: 0;" onclick="return confirm('Tens a certeza que queres eliminar esta aula?');">Apagar</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
    <?php endif; ?>

  </main>

</body>
</html>