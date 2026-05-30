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

$db = get_db();
$dados_user = get_utilizador_by_id($user_id);

if (!$dados_user) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Verifica se o utilizador logado é um treinador
$is_treinador = (isset($dados_user['is_treinador']) && $dados_user['is_treinador'] == 1);
$dados_instrutor = null;

// Se for treinador, vai buscar os dados extra à tabela instrutor
if ($is_treinador) {
    $stmt_ins = $db->prepare('SELECT biografia, especializacoes, certificacoes FROM instrutor WHERE id_utilizador = ?');
    $stmt_ins->execute([$user_id]);
    $dados_instrutor = $stmt_ins->fetch();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_atualizar'])) {
    $novo_nome = trim($_POST['nome']);
    $novo_email = trim($_POST['email']);
    $novo_telemovel = trim($_POST['telemovel'] ?? '');
    $nova_password = $_POST['password'] ?? '';
    $confirmar_password = $_POST['confirmar_password'] ?? '';
    
    $caminho_foto = $dados_user['foto'] ?? null;

    if (empty($novo_nome) || empty($novo_email)) {
        $erro = "Por favor, preenche o nome e o e-mail.";
    } elseif (!filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
        $erro = "Por favor, introduz um endereço de e-mail válido.";
    } elseif (!empty($novo_telemovel) && !preg_match('/^[0-9]{9}$/', $novo_telemovel)) {
        $erro = "O número de telemóvel deve conter exatamente 9 dígitos numéricos.";
    } else {
        if (!empty($nova_password) || !empty($confirmar_password)) {
            if ($nova_password !== $confirmar_password) {
                $erro = "As palavras-passe introduzidas não coincidem.";
            } elseif (strlen($nova_password) < 8) {
                $erro = "A nova palavra-passe deve ter pelo menos 8 caracteres.";
            } elseif (!preg_match('/[A-Z]/', $nova_password)) {
                $erro = "A nova palavra-passe deve conter pelo menos uma letra maiúscula.";
            } elseif (!preg_match('/[a-z]/', $nova_password)) {
                $erro = "A nova palavra-passe deve conter pelo menos uma letra minúscula.";
            } elseif (!preg_match('/[0-9]/', $nova_password)) {
                $erro = "A nova palavra-passe deve conter pelo menos um número.";
            } elseif (!preg_match('/[^a-zA-Z0-9]/', $nova_password)) {
                $erro = "A nova palavra-passe deve conter pelo menos um caractere especial (ex: ! @ # $ % & *).";
            }
        }

        if (empty($erro)) {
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
        }

        if (empty($erro)) {
            try {
                // Atualiza a tabela base de utilizador
                $stmt = $db->prepare('UPDATE utilizador SET nome = ?, email = ?, telemovel = ?, foto = ? WHERE id = ?');
                $stmt->execute([$novo_nome, $novo_email, $novo_telemovel, $caminho_foto, $user_id]);

                if (!empty($nova_password)) {
                    $hash = password_hash($nova_password, PASSWORD_BCRYPT);
                    $stmt_pass = $db->prepare('UPDATE utilizador SET password = ? WHERE id = ?');
                    $stmt_pass->execute([$hash, $user_id]);
                }

                // Se for treinador, atualiza também a tabela instrutor
                if ($is_treinador) {
                    $bio = trim($_POST['biografia'] ?? '');
                    $esp = trim($_POST['especializacoes'] ?? '');
                    $cert = trim($_POST['certificacoes'] ?? '');
                    
                    $stmt_update_ins = $db->prepare('UPDATE instrutor SET biografia = ?, especializacoes = ?, certificacoes = ? WHERE id_utilizador = ?');
                    $stmt_update_ins->execute([$bio, $esp, $cert, $user_id]);
                    
                    // Atualiza os dados na variável para mostrar no formulário imediatamente
                    $dados_instrutor['biografia'] = $bio;
                    $dados_instrutor['especializacoes'] = $esp;
                    $dados_instrutor['certificacoes'] = $cert;
                }

                $sucesso = "Perfil atualizado com sucesso!";
                $_SESSION['nome'] = $novo_nome; 
                $dados_user['nome'] = $novo_nome;
                $dados_user['email'] = $novo_email;
                $dados_user['telemovel'] = $novo_telemovel;
                $dados_user['foto'] = $caminho_foto;
            } catch (PDOException $e) {
                $erro = "Erro ao atualizar. O e-mail já pode estar em uso.";
            }
        }
    }
}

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
        <li><a href="equipamentos.php">EQUIPAMENTOS</a></li>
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

        <?php if ($is_treinador): ?>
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

          <div class="form-group">
            <label>Número de Telemóvel</label>
            <input type="text" name="telemovel" value="<?php echo htmlspecialchars($dados_user['telemovel'] ?? ''); ?>" placeholder="Ex: 912345678" pattern="[0-9]{9}" title="O número de telemóvel deve conter exatamente 9 dígitos.">
          </div>

          <?php if ($is_treinador): ?>
              <hr class="perfil-divider">
              <h3 style="margin-bottom: 15px; color: #111e47;">Dados Profissionais (Público)</h3>
              
              <div class="form-group">
                <label>Biografia Curta</label>
                <textarea name="biografia" class="input-perfil-textarea" placeholder="Fala um pouco sobre ti, a tua experiência e método de treino..."><?php echo htmlspecialchars($dados_instrutor['biografia'] ?? ''); ?></textarea>
              </div>

              <div class="form-group">
                <label>Especializações (separadas por vírgula)</label>
                <input type="text" name="especializacoes" value="<?php echo htmlspecialchars($dados_instrutor['especializacoes'] ?? ''); ?>" placeholder="Ex: Musculação, Perda de Peso, CrossFit">
              </div>

              <div class="form-group">
                <label>Certificações (separadas por vírgula)</label>
                <input type="text" name="certificacoes" value="<?php echo htmlspecialchars($dados_instrutor['certificacoes'] ?? ''); ?>" placeholder="Ex: Cédula PROANDI, Licenciatura em Desporto">
              </div>
              <hr class="perfil-divider">
          <?php endif; ?>

          <div class="form-group">
            <label>Nova Palavra-Passe <small class="text-small-muted">(Mín. 8 caracteres, 1 maiúscula, 1 número, 1 símbolo)</small></label>
            <input type="password" name="password" placeholder="Preenche apenas se quiseres mudar">
          </div>

          <div class="form-group">
            <label>Confirmar Nova Palavra-Passe</label>
            <input type="password" name="confirmar_password" placeholder="Repete a nova palavra-passe">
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
        </div>

        <div class="footer-column">
          <h3>LINKS ÚTEIS</h3>
          <ul>
            <li><a href="index.php#sobre">• Sobre Nós</a></li>
            <li><a href="classes.php">• Aulas</a></li>
            <li><a href="equipamentos.php">• Equipamentos</a></li>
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