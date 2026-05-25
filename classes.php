<?php
require_once 'Database.inc.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;
$id_plano = $_SESSION['id_plano'] ?? null;

$mensagem = "";
$erro = "";

// ==========================================
// LÓGICA DE INSCRIÇÃO NAS AULAS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id) {
    if (isset($_POST['inscrever'])) {
        $id_aula = (int)$_POST['id_aula'];
        
        // Verifica se é Sócio com plano ativo
        if ($id_plano > 0) {
            if (inscrever_em_aula($user_id, $id_aula)) {
                $mensagem = "Inscrição confirmada com sucesso!";
            } else {
                $erro = "Não foi possível inscrever. A aula pode estar cheia ou já estás inscrito.";
            }
        } else {
            $erro = "Precisas de ter um plano ativo para te poderes inscrever nas aulas!";
        }
    } elseif (isset($_POST['cancelar'])) {
        $id_aula = (int)$_POST['id_aula'];
        if (cancelar_inscricao($user_id, $id_aula)) {
            $mensagem = "A tua inscrição foi cancelada.";
        } else {
            $erro = "Erro ao cancelar a inscrição.";
        }
    }
}

// ==========================================
// BUSCAR DADOS À BASE DE DADOS
// ==========================================
$aulas = get_aulas(); // Vai buscar todas as aulas configuradas
$minhas_inscricoes = [];

// Se estiver logado, vamos ver em que aulas ele já está inscrito
if ($user_id) {
    $inscricoes = get_inscricoes_utilizador($user_id);
    foreach ($inscricoes as $insc) {
        $minhas_inscricoes[] = $insc['id_aula'];
    }
}

// Buscar a foto de perfil do utilizador para o Header (caso esteja logado)
$foto_header = "";
if ($user_id) {
    $dados_header = get_utilizador_by_id($user_id);
    if ($dados_header && !empty($dados_header['foto']) && file_exists($dados_header['foto'])) {
        $foto_header = $dados_header['foto'];
    }
}

// 🌟 DADOS DINÂMICOS: Buscar a lista completa de todas as modalidades
$modalidades_todas = [];
try {
    $modalidades_todas = get_modalidades();
} catch (Exception $e) {
    $modalidades_todas = [];
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Aulas e Horários — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <style>
      /* Estilos rápidos para a grelha de horários das aulas */
      .schedule-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 30px; }
      .aula-card { background: #f8f9fa; border-radius: 8px; padding: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); text-align: center; border: 1px solid #eaeaea; }
      .aula-card h3 { color: #111e47; margin-top: 0; font-size: 22px; text-transform: uppercase; }
      .aula-info { margin: 10px 0; color: #555; font-size: 15px; }
      .aula-info strong { color: #333; }
      .vagas-info { display: inline-block; background: #eee; padding: 4px 10px; border-radius: 20px; font-size: 13px; font-weight: bold; margin-bottom: 15px; }
      .vagas-cheio { background: #ffebeb; color: #d9534f; }
      .vagas-livres { background: #e8f5e9; color: #5cb85c; }
      .alert-box { padding: 15px; text-align: center; border-radius: 5px; font-weight: bold; margin-bottom: 20px; }
      .alert-box.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
      .alert-box.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
  </style>
</head>
<body>

  <header>
    <nav class="container">
      <a href="index.php" class="logo">
        <span class="logo-icon">🏋️</span>TRIPAS<span>GYM</span>
      </a>
      <ul>
        <li><a href="index.php#sobre">SOBRE NÓS</a></li>
        <li><a href="classes.php" class="nav-active">AULAS</a></li>
        <li><a href="planos.php">PLANOS</a></li>
        <li><a href="index.php#instalacoes">INSTALAÇÕES</a></li>
        <li><a href="index.php#horarios">HORÁRIOS</a></li>
        <li><a href="index.php#contactos">CONTACTOS</a></li>
    
        <?php if ($user_id): ?>
          <li class="nav-item-avatar">
              <a href="perfil.php" class="nav-avatar-link">
                  <?php if (!empty($foto_header)): ?>
                      <img src="<?php echo htmlspecialchars($foto_header); ?>" alt="O Meu Perfil" class="nav-avatar-img">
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
    
    <?php if ($mensagem): ?><div class="alert-box success"><?= htmlspecialchars($mensagem) ?></div><?php endif; ?>
    <?php if ($erro): ?><div class="alert-box error"><?= htmlspecialchars($erro) ?></div><?php endif; ?>

    <div class="titulo-centrado-com-linhas" style="margin-top: 20px;">
      <div class="linha-decorativa"></div>
      <h1 class="main-page-title" style="margin: 0;">MODALIDADES</h1>
      <div class="linha-decorativa"></div>
    </div>
    <div class="classes-grid">
      <?php if (empty($modalidades_todas)): ?>
        <div class="class-card"><h3>CYCLING</h3><img src="assets/images/classes/cycling.png" alt="Cycling"></div>
        <div class="class-card"><h3>HIIT</h3><img src="assets/images/classes/HIIT.png" alt="HIIT"></div>
        <div class="class-card"><h3>ZUMBA</h3><img src="assets/images/classes/zumba.png" alt="Zumba"></div>
        <div class="class-card"><h3>CROSSFIT</h3><img src="assets/images/classes/crossfit.png" alt="Crossfit"></div>
        <div class="class-card"><h3>PILATES</h3><img src="assets/images/classes/pilates.png" alt="Pilates"></div>
      <?php else: ?>
        <?php foreach ($modalidades_todas as $mod): ?>
          <div class="class-card">
            <h3><?php echo htmlspecialchars($mod['nome']); ?></h3>
            <img src="<?php echo htmlspecialchars($mod['imagem'] ?? 'assets/images/classes/default.png'); ?>" alt="<?php echo htmlspecialchars($mod['nome']); ?>">
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="titulo-centrado-com-linhas" style="margin-top: 60px;">
      <div class="linha-decorativa"></div>
      <h2 class="main-page-title" style="margin: 0; font-size: 28px;">PRÓXIMAS AULAS</h2>
      <div class="linha-decorativa"></div>
    </div>
    
    <div class="schedule-grid">
        <?php if (empty($aulas)): ?>
            <p style="text-align: center; width: 100%; color: #777;">De momento, não existem aulas agendadas.</p>
        <?php else: ?>
            <?php foreach ($aulas as $aula): ?>
                <?php 
                    // Calcular vagas
                    $inscritos = contar_inscritos($aula['id']);
                    $capacidade = $aula['capacidade_max'];
                    $vagas_restantes = $capacidade - $inscritos;
                    $is_cheio = ($vagas_restantes <= 0);
                    $ja_inscrito = in_array($aula['id'], $minhas_inscricoes);
                ?>
                
                <div class="aula-card">
                    <h3><?= htmlspecialchars($aula['modalidade'] ?? 'Aula Geral') ?></h3>
                    <p class="aula-info"><strong>Dia:</strong> <?= htmlspecialchars($aula['dia_semana']) ?></p>
                    <p class="aula-info"><strong>Hora:</strong> <?= htmlspecialchars($aula['hora_inicio']) ?></p>
                    <p class="aula-info"><strong>Instrutor:</strong> <?= htmlspecialchars($aula['instrutor'] ?? 'A definir') ?></p>
                    
                    <div class="vagas-info <?= $is_cheio ? 'vagas-cheio' : 'vagas-livres' ?>">
                        <?= $inscritos ?> / <?= $capacidade ?> Inscritos
                    </div>
                    <br>

                    <?php if (!$user_id): ?>
                        <a href="login.php" class="btn-outline" style="background:#111e47; border:none; padding:10px 20px; font-size:13px;">Login para Marcar</a>
                    
                    <?php elseif ($id_plano == 0 || $id_plano == null): ?>
                        <a href="planos.php" class="btn-yellow" style="padding:10px 20px; font-size:13px;">Aderir a um Plano</a>
                    
                    <?php else: ?>
                        <?php if ($ja_inscrito): ?>
                            <form method="POST">
                                <input type="hidden" name="id_aula" value="<?= $aula['id'] ?>">
                                <button type="submit" name="cancelar" class="btn-danger" style="padding:10px 20px; font-size:13px; width: 100%;">Cancelar Inscrição</button>
                            </form>
                        <?php elseif ($is_cheio): ?>
                            <button disabled class="btn-outline" style="background:#ccc; color:#666; border:none; padding:10px 20px; font-size:13px; cursor:not-allowed;">Lotação Esgotada</button>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="id_aula" value="<?= $aula['id'] ?>">
                                <button type="submit" name="inscrever" class="btn-yellow" style="padding:10px 20px; font-size:13px; width: 100%;">Inscrever na Aula</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>

                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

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
            <li><a href="index.php#horarios">• Horários</a></li>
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

</body>
</html>