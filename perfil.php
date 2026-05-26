<?php
require_once 'Database.inc.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$erro = "";
$sucesso = "";

// ==========================================
// R - READ (LER DADOS ANTES PARA USAR NO UPDATE/HTML)
// ==========================================
$dados_user = get_utilizador_by_id($user_id);

if (!$dados_user) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// ==========================================
// U - UPDATE (ATUALIZAR PERFIL E FOTO)
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_atualizar'])) {
    $novo_nome = trim($_POST['nome']);
    $novo_email = trim($_POST['email']);
    
    $caminho_foto = $dados_user['foto'] ?? null;

    if (empty($novo_nome) || empty($novo_email)) {
        $erro = "Por favor, preenche o nome e o e-mail.";
    } else {
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $pasta_destino = 'uploads/perfis/';
            if (!is_dir($pasta_destino)) {
                mkdir($pasta_destino, 0777, true);
            }

            $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($extensao, $extensoes_permitidas)) {
                $novo_nome_foto = 'user_' . $user_id . '_' . time() . '.' . $extensao;
                $destino_final = $pasta_destino . $novo_nome_foto;

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino_final)) {
                    $caminho_foto = $destino_final;
                } else {
                    $erro = "Erro ao guardar a imagem no servidor.";
                }
            } else {
                $erro = "Formato inválido. Usa apenas JPG, PNG ou GIF.";
            }
        }

        if (empty($erro)) {
            try {
                atualizar_utilizador($user_id, $novo_nome, $novo_email, $caminho_foto);
                $sucesso = "Perfil atualizado com sucesso!";
                $_SESSION['nome'] = $novo_nome; 
                // Atualiza os dados locais para refletir na página instantaneamente
                $dados_user['nome'] = $novo_nome;
                $dados_user['email'] = $novo_email;
                $dados_user['foto'] = $caminho_foto;
            } catch (PDOException $e) {
                $erro = "Erro ao atualizar. O e-mail já pode estar em uso.";
            }
        }
    }
}

// ==========================================
// D - DELETE (APAGAR CONTA)
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_apagar'])) {
    try {
        apagar_utilizador($user_id);
        session_destroy();
        header("Location: index.php");
        exit;
    } catch (PDOException $e) {
        $erro = "Erro ao eliminar a conta.";
    }
}

$nome_utilizador = $_SESSION['nome'];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>O Meu Perfil — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/perfil.css">
  <link rel="stylesheet" href="assets/css/layout.css">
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
        <li><a href="planos.php">PLANOS</a></li>
        <li><a href="index.php#horarios">HORÁRIOS</a></li>
        <li><a href="index.php#contactos">CONTACTOS</a></li>
        <li><a href="perfil.php" class="nav-user-greeting">OLÁ, <?php echo htmlspecialchars($nome_utilizador); ?></a></li>
        <li><a href="logout.php" class="nav-logout">SAIR</a></li>
      </ul>
    </nav>
  </header>

  <main>
    <div class="container">
      <div class="perfil-container">
        <h2>O Meu Perfil</h2>
        <p class="perfil-desc">Gere os teus dados de associado aqui.</p>

        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === 1): ?>
            <div class="role-banner admin">
                <h3 class="role-banner-title">👑 Modo Administrador Ativo</h3>
                <p class="role-banner-desc">Acede ao backstage do ginásio para gerir sócios, aulas e muito mais.</p>
                <a href="admin.php" class="btn-yellow">⚙️ ENTRAR NO PAINEL ADMIN</a>
            </div>
        <?php endif; ?>

        <?php if (isset($dados_user['is_treinador']) && $dados_user['is_treinador'] == 1): ?>
            <div class="role-banner treinador">
                <h3 class="role-banner-title">🏋️ Portal do Treinador</h3>
                <p class="role-banner-desc">Acede ao teu painel para consultar horários e gerir as listas de inscritos nas tuas aulas.</p>
                <a href="treinador.php" class="btn-role-treinador">📋 ENTRAR NO PORTAL</a>
            </div>
        <?php endif; ?>

        <?php if (!empty($erro)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>
        <?php if (!empty($sucesso)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($sucesso); ?></div>
        <?php endif; ?>

        <form action="perfil.php" method="POST" enctype="multipart/form-data">
          
          <div class="form-group foto-group">
            <?php if (!empty($dados_user['foto']) && file_exists($dados_user['foto'])): ?>
                <img src="<?php echo htmlspecialchars($dados_user['foto']); ?>" alt="Foto de Perfil" class="foto-perfil-preview">
            <?php else: ?>
                <div class="foto-placeholder">👤</div>
            <?php endif; ?>
            
            <input type="file" name="foto" id="foto_upload" class="file-input-hidden" accept="image/png, image/jpeg, image/jpg, image/gif">
            <label for="foto_upload" class="btn-foto-custom">ALTERAR FOTO</label>
          </div>
          
          <div class="form-group">
            <label>Nome Completo</label>
            <input type="text" name="nome" value="<?php echo htmlspecialchars($dados_user['nome'] ?? ''); ?>" required>
          </div>
          
          <div class="form-group">
            <label>E-mail</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($dados_user['email'] ?? ''); ?>" required>
          </div>

          <button type="submit" name="btn_atualizar" class="btn-yellow btn-update">ATUALIZAR DADOS</button>
        </form>

        <form action="perfil.php" method="POST" onsubmit="return confirm('Tens a certeza de que desejas apagar permanentemente a tua conta?');">
          <button type="submit" name="btn_apagar" class="btn-danger">ELIMINAR CONTA</button>
        </form>

      </div>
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
            <li><a href="index.php#contactos">• Contactos</a></li>
          </ul>
        </div>

        <div class="footer-column" id="contactos">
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