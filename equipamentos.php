<?php
require_once 'Database.inc.php';
session_start();

$user_id = $_SESSION['user_id'] ?? null;

$foto_header = "";
if ($user_id) {
    $dados_header = get_utilizador_by_id($user_id);
    if ($dados_header && !empty($dados_header['foto']) && file_exists($dados_header['foto'])) {
        $foto_header = $dados_header['foto'];
    }
}

$equipamentos = get_equipamentos();
$categorias   = get_categorias_equipamentos();

$filtro_categoria = $_GET['categoria'] ?? 'todas';
$filtro_estado    = $_GET['estado']    ?? 'todos';

$equipamentos_filtrados = array_filter($equipamentos, function($eq) use ($filtro_categoria, $filtro_estado) {
    $pass_cat    = ($filtro_categoria === 'todas') || ($eq['categoria'] === $filtro_categoria);
    $pass_estado = ($filtro_estado   === 'todos')  || ($eq['estado']    === $filtro_estado);
    return $pass_cat && $pass_estado;
});
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipamentos — TripasGYM</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/equipamentos.css">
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
                <li><a href="equipamentos.php" class="nav-active">EQUIPAMENTOS</a></li>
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

        <div class="titulo-centrado-com-linhas mt-20">
            <div class="linha-decorativa"></div>
            <h1 class="main-page-title m-0">EQUIPAMENTOS</h1>
            <div class="linha-decorativa"></div>
        </div>

        <div class="eq-filtros">
            <div class="eq-filtro-grupo">
                <span class="eq-filtro-label">Categoria:</span>
                <div class="eq-filtro-btns">
                    <a href="?categoria=todas&estado=<?php echo urlencode($filtro_estado); ?>"
                       class="eq-filtro-btn <?php echo ($filtro_categoria === 'todas') ? 'ativo' : ''; ?>">
                        Todas
                    </a>
                    <?php foreach ($categorias as $cat): ?>
                        <a href="?categoria=<?php echo urlencode($cat); ?>&estado=<?php echo urlencode($filtro_estado); ?>"
                           class="eq-filtro-btn <?php echo ($filtro_categoria === $cat) ? 'ativo' : ''; ?>">
                            <?php echo htmlspecialchars($cat); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="eq-filtro-grupo">
                <span class="eq-filtro-label">Estado:</span>
                <div class="eq-filtro-btns">
                    <a href="?categoria=<?php echo urlencode($filtro_categoria); ?>&estado=todos"
                       class="eq-filtro-btn <?php echo ($filtro_estado === 'todos') ? 'ativo' : ''; ?>">
                        Todos
                    </a>
                    <a href="?categoria=<?php echo urlencode($filtro_categoria); ?>&estado=Disponível"
                       class="eq-filtro-btn eq-filtro-btn-disponivel <?php echo ($filtro_estado === 'Disponível') ? 'ativo' : ''; ?>">
                        Disponível
                    </a>
                    <a href="?categoria=<?php echo urlencode($filtro_categoria); ?>&estado=Em+Manutenção"
                       class="eq-filtro-btn eq-filtro-btn-manutencao <?php echo ($filtro_estado === 'Em Manutenção') ? 'ativo' : ''; ?>">
                        Em Manutenção
                    </a>
                    <a href="?categoria=<?php echo urlencode($filtro_categoria); ?>&estado=Fora+de+Serviço"
                       class="eq-filtro-btn eq-filtro-btn-fora <?php echo ($filtro_estado === 'Fora de Serviço') ? 'ativo' : ''; ?>">
                        Fora de Serviço
                    </a>
                </div>
            </div>
        </div>

        <?php if (empty($equipamentos_filtrados)): ?>
            <p class="text-center-muted">Nenhum equipamento encontrado com os filtros selecionados.</p>
        <?php else: ?>
            <div class="eq-grid">
                <?php foreach ($equipamentos_filtrados as $eq): ?>
                    <?php
                        $estado_class = match($eq['estado']) {
                            'Disponível'     => 'eq-estado-disponivel',
                            'Em Manutenção'  => 'eq-estado-manutencao',
                            'Fora de Serviço'=> 'eq-estado-fora',
                            default          => ''
                        };
                    ?>
                    <div class="eq-card">
                        <div class="eq-card-imagem">
                            <?php if (!empty($eq['imagem']) && file_exists($eq['imagem'])): ?>
                                <img src="<?php echo htmlspecialchars($eq['imagem']); ?>"
                                     alt="<?php echo htmlspecialchars($eq['nome']); ?>">
                            <?php else: ?>
                                <div class="eq-card-sem-imagem">🏋️</div>
                            <?php endif; ?>
                        </div>
                        <div class="eq-card-body">
                            <span class="eq-categoria-tag"><?php echo htmlspecialchars($eq['categoria']); ?></span>
                            <h3 class="eq-nome"><?php echo htmlspecialchars($eq['nome']); ?></h3>
                            <?php if (!empty($eq['descricao'])): ?>
                                <p class="eq-descricao"><?php echo htmlspecialchars($eq['descricao']); ?></p>
                            <?php endif; ?>
                            <div class="eq-card-footer">
                                <span class="eq-quantidade">
                                    <strong><?php echo $eq['quantidade']; ?></strong>
                                    unidade<?php echo ($eq['quantidade'] != 1) ? 's' : ''; ?>
                                </span>
                                <span class="eq-estado-badge <?php echo $estado_class; ?>">
                                    <?php echo htmlspecialchars($eq['estado']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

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
            const menuLista  = document.querySelector('nav ul');
            if (menuToggle && menuLista) {
                menuToggle.addEventListener('click', function() {
                    menuLista.classList.toggle('menu-aberto');
                });
            }
        });
    </script>
</body>
</html>