<?php
require_once 'Database.inc.php';
session_start();

$mensagem = "";
$erro = "";

$user_id = $_SESSION['user_id'] ?? null;
$plano_atual = isset($_SESSION['id_plano']) ? (int)$_SESSION['id_plano'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user_id) {
        header("Location: login.php");
        exit;
    }

    if (isset($_POST['aderir_plano'])) {
        $novo_plano = (int)$_POST['id_plano'];
        try {
            $db = get_db();
            $stmt = $db->prepare("UPDATE utilizador SET id_plano = ? WHERE id = ?");
            $stmt->execute([$novo_plano, $user_id]);

            $_SESSION['id_plano'] = $novo_plano;
            $plano_atual = $novo_plano;
            $mensagem = "Parabéns! A tua adesão foi concluída com sucesso. Agora és Sócio do TripasGYM!";
        } catch (Exception $e) {
            $erro = "Ocorreu um erro ao processar a tua adesão: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['cancelar_plano'])) {
        if (cancelar_plano_utilizador($user_id)) {
            $_SESSION['id_plano'] = 0;
            $plano_atual = 0;
            $mensagem = "A tua subscrição foi cancelada com sucesso. As tuas inscrições em aulas foram removidas.";
        } else {
            $erro = "Erro ao processar o cancelamento do plano e das aulas. Tenta novamente.";
        }
    }
}

$planos_db = [];
try {
    $planos_db = get_planos_completo();
} catch (Exception $e) {
    $planos_db = get_db()->query("SELECT id, nome, preco_mensal, descricao FROM plano")->fetchAll();
}

$planos = [];
foreach ($planos_db as $p) {
    $planos[$p['id']] = $p;
}

$p1_nome = $planos[1]['nome'] ?? 'Plano Low Cost';
$p1_preco = isset($planos[1]['preco_mensal']) ? number_format($planos[1]['preco_mensal'], 0, ',', '.') : '19';

$p2_nome = $planos[2]['nome'] ?? 'Plano Base';
$p2_preco = isset($planos[2]['preco_mensal']) ? number_format($planos[2]['preco_mensal'], 0, ',', '.') : '29';

$p3_nome = $planos[3]['nome'] ?? 'Plano Premium';
$p3_preco = isset($planos[3]['preco_mensal']) ? number_format($planos[3]['preco_mensal'], 0, ',', '.') : '49';

$foto_header = "";
if ($user_id) {
    $dados_header = get_utilizador_by_id($user_id);
    if ($dados_header && !empty($dados_header['foto']) && file_exists($dados_header['foto'])) {
        $foto_header = $dados_header['foto'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Planos e Preços — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/layout.css">
  <link rel="stylesheet" href="assets/css/planos.css">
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
        <li><a href="classes.php">AULAS</a></li>
        <li><a href="planos.php" class="nav-active">PLANOS</a></li>
        <li><a href="equipamentos.php">EQUIPAMENTOS</a></li>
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

  <main class="planos-container">
    <section class="planos-header">
      <h2>ESCOLHE O TEU PLANO</h2>
      <p>Sem fidelização. Treina ao teu ritmo com o plano perfeito para ti.</p>
      <?php if (!empty($mensagem)): ?>
          <div class="msg-box msg-sucesso"><?php echo htmlspecialchars($mensagem); ?></div>
      <?php endif; ?>
      <?php if (!empty($erro)): ?>
          <div class="msg-box msg-erro"><?php echo htmlspecialchars($erro); ?></div>
      <?php endif; ?>
    </section>

    <section class="pricing-grid container">
      
      <article class="plan-card <?php echo ($plano_atual === 1) ? 'card-ativo' : ''; ?>">
        <h3 class="plan-title"><?php echo htmlspecialchars($p1_nome); ?></h3>
        <p class="plan-price"><?php echo $p1_preco; ?>€<span>/mês</span></p>
        
        <ul class="plan-features">
          <?php 
          $caracteristicas1 = !empty($planos[1]['descricao']) ? explode(';', $planos[1]['descricao']) : [];
          foreach ($caracteristicas1 as $item):
              if (trim($item) !== ''):
          ?>
              <li><?php echo htmlspecialchars(trim($item)); ?></li>
          <?php 
              endif;
          endforeach; 
          ?>
        </ul>
        
        <div class="acoes-plano">
          <?php if (!$user_id): ?>
              <a href="login.php" class="btn-outline btn-full text-center">Fazer Login para Aderir</a>
          <?php elseif ($plano_atual === 1): ?>
              <div class="status-atual">O TEU PLANO ATUAL</div>
              <form method="POST" onsubmit="return confirm('Tens a certeza que desejas cancelar? As tuas inscrições em aulas também serão removidas.');">
                  <button type="submit" name="cancelar_plano" class="btn-cancelar btn-full">CANCELAR ADESÃO</button>
              </form>
          <?php else: ?>
              <form method="POST">
                  <input type="hidden" name="id_plano" value="1">
                  <button type="submit" name="aderir_plano" class="btn-outline btn-full">ADERE AGORA</button>
              </form>
          <?php endif; ?>
        </div>
      </article>

      <article class="plan-card card-destaque <?php echo ($plano_atual === 2) ? 'card-ativo' : ''; ?>">
        <div class="badge">MAIS POPULAR</div>
        <h3 class="plan-title"><?php echo htmlspecialchars($p2_nome); ?></h3>
        <p class="plan-price"><?php echo $p2_preco; ?>€<span>/mês</span></p>
        
        <ul class="plan-features">
          <?php 
          $caracteristicas2 = !empty($planos[2]['descricao']) ? explode(';', $planos[2]['descricao']) : [];
          foreach ($caracteristicas2 as $item):
              if (trim($item) !== ''):
          ?>
              <li><?php echo htmlspecialchars(trim($item)); ?></li>
          <?php 
              endif;
          endforeach; 
          ?>
        </ul>
        
        <div class="acoes-plano">
          <?php if (!$user_id): ?>
              <a href="login.php" class="btn-yellow btn-full text-center">Fazer Login para Aderir</a>
          <?php elseif ($plano_atual === 2): ?>
              <div class="status-atual">O TEU PLANO ATUAL</div>
              <form method="POST" onsubmit="return confirm('Tens a certeza que desejas cancelar? As tuas inscrições em aulas também serão removidas.');">
                  <button type="submit" name="cancelar_plano" class="btn-cancelar btn-full">CANCELAR ADESÃO</button>
              </form>
          <?php else: ?>
              <form method="POST">
                  <input type="hidden" name="id_plano" value="2">
                  <button type="submit" name="aderir_plano" class="btn-yellow btn-full">ADERE AGORA</button>
              </form>
          <?php endif; ?>
        </div>
      </article>

      <article class="plan-card <?php echo ($plano_atual === 3) ? 'card-ativo' : ''; ?>">
        <h3 class="plan-title"><?php echo htmlspecialchars($p3_nome); ?></h3>
        <p class="plan-price"><?php echo $p3_preco; ?>€<span>/mês</span></p>
        
        <ul class="plan-features">
          <?php 
          $caracteristicas3 = !empty($planos[3]['descricao']) ? explode(';', $planos[3]['descricao']) : [];
          foreach ($caracteristicas3 as $item):
              if (trim($item) !== ''):
          ?>
              <li><?php echo htmlspecialchars(trim($item)); ?></li>
          <?php 
              endif;
          endforeach; 
          ?>
        </ul>
        
        <div class="acoes-plano">
          <?php if (!$user_id): ?>
              <a href="login.php" class="btn-outline btn-full text-center">Fazer Login para Aderir</a>
          <?php elseif ($plano_atual === 3): ?>
              <div class="status-atual">O TEU PLANO ATUAL</div>
              <form method="POST" onsubmit="return confirm('Tens a certeza que desejas cancelar? As tuas inscrições em aulas também serão removidas.');">
                  <button type="submit" name="cancelar_plano" class="btn-cancelar btn-full">CANCELAR ADESÃO</button>
              </form>
          <?php else: ?>
              <form method="POST">
                  <input type="hidden" name="id_plano" value="3">
                  <button type="submit" name="aderir_plano" class="btn-outline btn-full">ADERE AGORA</button>
              </form>
          <?php endif; ?>
        </div>
      </article>

    </section>
  </main>

  <footer>
    <div class="container">
      <div class="footer-grid">
        <div class="footer-cta">
          <h2>ADERE AO <span>TRIPASGYM!</span></h2>
          <p>Inscreve-te já e começa a transformar o teu corpo hoje!</p>
        </div>
        <div class="footer-column">
          <h3>LINKS ÚTEIS</h3>
          <ul>
            <li><a href="index.php#sobre">• Sobre Nós</a></li>
            <li><a href="classes.php">• Aulas</a></li>
            <li><a href="equipamentos.php">• Equipamentos</a></li>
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