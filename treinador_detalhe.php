<?php
require_once 'Database.inc.php';
session_start();

$user_id_logado = $_SESSION['user_id'] ?? null;
$nome_utilizador_logado = $_SESSION['nome'] ?? '';
$foto_header_logado = "";

$db = get_db();

if ($user_id_logado) {
    $dados_header = get_utilizador_by_id($user_id_logado);
    if ($dados_header && !empty($dados_header['foto']) && file_exists($dados_header['foto'])) {
        $foto_header_logado = $dados_header['foto'];
    }
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: classes.php");
    exit;
}
$id_instrutor = (int)$_GET['id'];

$stmt_info = $db->prepare('
    SELECT instrutor.*, utilizador.nome, utilizador.foto 
    FROM instrutor 
    JOIN utilizador ON instrutor.id_utilizador = utilizador.id 
    WHERE instrutor.id = ?
');
$stmt_info->execute([$id_instrutor]);
$treinador = $stmt_info->fetch(PDO::FETCH_ASSOC);

if (!$treinador) {
    echo "Treinador não encontrado.";
    exit;
}

$minhas_inscricoes = [];
if ($user_id_logado) {
    $inscricoes = get_inscricoes_utilizador($user_id_logado);
    foreach ($inscricoes as $insc) {
        $minhas_inscricoes[] = $insc['id_aula'];
    }
}

$stmt_aulas = $db->prepare('
    SELECT aula.id, aula.dia_semana, aula.hora_inicio, modalidade.nome AS modalidade 
    FROM aula 
    JOIN modalidade ON aula.id_modalidade = modalidade.id 
    WHERE aula.id_instrutor = ?
    ORDER BY 
        CASE aula.dia_semana
            WHEN "Segunda" THEN 1 WHEN "Segunda-feira" THEN 1
            WHEN "Terca" THEN 2   WHEN "Terça-feira" THEN 2
            WHEN "Quarta" THEN 3  WHEN "Quarta-feira" THEN 3
            WHEN "Quinta" THEN 4  WHEN "Quinta-feira" THEN 4
            WHEN "Sexta" THEN 5   WHEN "Sexta-feira" THEN 5
            WHEN "Sabado" THEN 6  WHEN "Sábado" THEN 6
            ELSE 7
        END, aula.hora_inicio ASC
');
$stmt_aulas->execute([$id_instrutor]);
$aulas_do_treinador = $stmt_aulas->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Perfil do Treinador: <?= htmlspecialchars($treinador['nome']) ?> — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <link rel="stylesheet" href="assets/css/perfil.css">
  <link rel="stylesheet" href="assets/css/admin.css"> 
  <link rel="stylesheet" href="assets/css/treinador.css"> 
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span>
      </a>
      <div class="menu-toggle">⋮</div>
      <ul>
        <li><a href="index.php#sobre">SOBRE NÓS</a></li>
        <li><a href="classes.php" class="nav-active">AULAS</a></li>
        <li><a href="planos.php">PLANOS</a></li>
        <li><a href="index.php#contactos">CONTACTOS</a></li>
    
        <?php if ($user_id_logado): ?>
          <li class="nav-item-avatar">
              <a href="perfil.php" class="nav-avatar-link">
                  <?php if (!empty($foto_header_logado)): ?>
                      <img src="<?php echo htmlspecialchars($foto_header_logado); ?>" alt="O Meu Perfil" class="nav-avatar-img">
                  <?php else: ?>
                      <div class="nav-avatar-placeholder">👤</div>
                  <?php endif; ?>
              </a>
          </li>
          <li><a href="logout.php" class="nav-logout">SAIR</a></li>
        <?php else: ?>
          <li><a href="login.php" class="btn-yellow">LOGIN</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main class="container page-content">
    
    <a href="classes.php" class="nav-logout fs-14 mt-20 btn-voltar-link">
        &larr; Voltar às Aulas
    </a>

    <section class="admin-content-box mt-20 trainer-card-wrapper">
        
        <div class="perfil-container trainer-photo-col">
            <div class="foto-group trainer-foto-margin">
                <?php if (!empty($treinador['foto']) && file_exists($treinador['foto'])): ?>
                    <img src="<?= htmlspecialchars($treinador['foto']) ?>" alt="Foto de <?= htmlspecialchars($treinador['nome']) ?>" class="foto-perfil-preview foto-treinador-lg">
                <?php else: ?>
                    <div class="foto-placeholder placeholder-lg">👤</div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="trainer-info-col">
            <h1 class="main-page-title trainer-name-title"><?= htmlspecialchars($treinador['nome']) ?></h1>
            
            <?php if (!empty($treinador['biografia'])): ?>
                <p class="trainer-bio-text"><?= htmlspecialchars($treinador['biografia']) ?></p>
            <?php else: ?>
                <p class="trainer-bio-empty">Este treinador ainda não adicionou uma biografia.</p>
            <?php endif; ?>

            <?php if (!empty($treinador['especializacoes'])): ?>
                <div class="trainer-tags-section">
                    <strong class="trainer-tags-title">Especializações:</strong>
                    <div class="trainer-tags-list">
                        <?php 
                            $especializacoes = explode(',', $treinador['especializacoes']);
                            foreach ($especializacoes as $esp) {
                                if (trim($esp) !== '') {
                                    echo '<span class="tag-spec">' . htmlspecialchars(trim($esp)) . '</span>';
                                }
                            }
                        ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($treinador['certificacoes'])): ?>
                <div class="trainer-tags-section">
                    <strong class="trainer-tags-title">Certificações:</strong>
                    <div class="trainer-tags-list">
                        <?php 
                            $certificacoes = explode(',', $treinador['certificacoes']);
                            foreach ($certificacoes as $cert) {
                                if (trim($cert) !== '') {
                                    echo '<span class="tag-cert">🎓 ' . htmlspecialchars(trim($cert)) . '</span>';
                                }
                            }
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="admin-content-box mt-40">
        <div class="box-header">
            <h2>Aulas lecionadas por <?= htmlspecialchars($treinador['nome']) ?></h2>
        </div>
        
        <div class="table-responsive trainer-classes-table">
            <?php if (empty($aulas_do_treinador)): ?>
                <p class="text-center-muted p-20">Não existem aulas agendadas para este treinador.</p>
            <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Modalidade</th>
                            <th>Dia da Semana</th>
                            <th>Hora de Início</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aulas_do_treinador as $aula): ?>
                            <?php 
                                $ja_inscrito = in_array($aula['id'], $minhas_inscricoes);
                                
                                $dias_formatados = [
                                    'Segunda' => 'Segunda-feira',
                                    'Terca'   => 'Terça-feira',
                                    'Quarta'  => 'Quarta-feira',
                                    'Quinta'  => 'Quinta-feira',
                                    'Sexta'   => 'Sexta-feira',
                                    'Sabado'  => 'Sábado',
                                    'Domingo' => 'Domingo'
                                ];
                                $dia_bonito = $dias_formatados[$aula['dia_semana']] ?? $aula['dia_semana'];
                            ?>
                            <tr>
                                <td class="td-modalidade"><?= htmlspecialchars($aula['modalidade']) ?></td>
                                <td><?= htmlspecialchars($dia_bonito) ?></td>
                                <td><?= htmlspecialchars($aula['hora_inicio']) ?></td>
                                <td>
                                    <?php if ($ja_inscrito): ?>
                                        <span class="badge-status-inscrito">✓ Inscrito</span>
                                    <?php else: ?>
                                        <a href="classes.php" class="btn-yellow btn-action-small">Ver e Inscrever</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>

  </main>

  <footer>
    <div class="container">
      <div class="footer-grid">
        <div class="footer-cta">
          <h2>ADERE AO <span>TRIPASGYM!</span></h2>
          <p>Inscreve-te já e começa a transformar o teu corpo hoje!</p>
          <a href="planos.php" class="btn-yellow">VER PLANOS</a>
        </div>
        <div class="footer-column">
          <h3>LINKS ÚTEIS</h3>
          <ul>
            <li><a href="index.php#sobre">• Sobre Nós</a></li>
            <li><a href="classes.php">• Aulas</a></li>
          </ul>
        </div>
        <div class="footer-column">
          <h3>CONTACTOS</h3>
          <ul class="contact-info">
            <li><span class="contact-icon">📍</span> Rua do Porto, 123</li>
            <li><span class="contact-icon">🌐</span> Porto, Portugal</li>
            <li><span class="contact-icon">📞</span> +351 912 336 678</li>
            <li><span class="contact-icon">✉️</span> info@tripasgym.pt</li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        &copy; 2026 TripasGYM. Todos os direitos reservados.
      </div>
    </div>
  </footer>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const menuToggle = document.querySelector('.menu-toggle');
        const menuLista = document.querySelector('nav ul');

        if (menuToggle && menuLista) {
            menuToggle.addEventListener('click', function() {
                menuLista.classList.toggle('menu-aberto');
            });
        }
    });
  </script>
</body>
</html>