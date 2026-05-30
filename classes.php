<?php
require_once 'Database.inc.php';
session_start();

$user_id  = $_SESSION['user_id']  ?? null;
$id_plano = $_SESSION['id_plano'] ?? null;

$mensagem = "";
$erro     = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_id) {
    if (isset($_POST['inscrever'])) {
        $id_aula = (int)$_POST['id_aula'];

        if ($id_plano > 0) {
            if (verificar_conflito_horario($user_id, $id_aula)) {
                $erro = "Não podes inscrever-te nesta aula porque tens outra marcação com menos de 1 hora de intervalo.";
            } else {
                if (inscrever_em_aula($user_id, $id_aula)) {
                    $mensagem = "Inscrição confirmada com sucesso!";
                } else {
                    $erro = "Não foi possível inscrever. A aula pode estar cheia ou já estás inscrito.";
                }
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

$aulas            = get_aulas();
$minhas_inscricoes = [];

// Lógica de filtro
$f_modalidade = $_GET['f_modalidade'] ?? '';
$f_treinador  = $_GET['f_treinador'] ?? '';
$f_dia        = $_GET['f_dia'] ?? '';
$f_hora       = $_GET['f_hora'] ?? '';

$aulas_filtradas = $aulas;

if ($f_modalidade !== '' || $f_treinador !== '' || $f_dia !== '' || $f_hora !== '') {
    $aulas_filtradas = array_filter($aulas, function($aula) use ($f_modalidade, $f_treinador, $f_dia, $f_hora) {
        $match = true;
        
        if ($f_modalidade !== '' && strcasecmp($aula['modalidade'] ?? '', $f_modalidade) !== 0) {
            $match = false;
        }
        if ($f_treinador !== '' && stripos($aula['instrutor'] ?? '', $f_treinador) === false) {
            $match = false;
        }
        if ($f_dia !== '') {
            $dia_aula = $aula['dia_semana'] ?? '';
            if (stripos($dia_aula, $f_dia) === false && stripos($f_dia, $dia_aula) === false) {
                $match = false;
            }
        }
        if ($f_hora !== '' && strpos($aula['hora_inicio'] ?? '', $f_hora) !== 0) {
            $match = false;
        }
        
        return $match;
    });
}

if ($user_id) {
    $inscricoes = get_inscricoes_utilizador($user_id);
    foreach ($inscricoes as $insc) {
        $minhas_inscricoes[] = $insc['id_aula'];
    }
}

$foto_header = "";
if ($user_id) {
    $dados_header = get_utilizador_by_id($user_id);
    if ($dados_header && !empty($dados_header['foto']) && file_exists($dados_header['foto'])) {
        $foto_header = $dados_header['foto'];
    }
}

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aulas e Horários — TripasGYM</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/classes.css">
    <link rel="stylesheet" href="assets/css/filter_classes.css">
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

    <main class="container page-content">

        <?php if ($mensagem): ?>
            <div class="alert-box success"><?php echo htmlspecialchars($mensagem); ?></div>
        <?php endif; ?>
        <?php if ($erro): ?>
            <div class="alert-box error"><?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <div class="titulo-centrado-com-linhas mt-20">
            <div class="linha-decorativa"></div>
            <h1 class="main-page-title m-0">MODALIDADES</h1>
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
                        <img src="<?php echo htmlspecialchars($mod['imagem'] ?? 'assets/images/classes/default.png'); ?>"
                             alt="<?php echo htmlspecialchars($mod['nome']); ?>">
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="eq-banner-link">
            <div class="eq-banner-texto">
                <span>🏋️ Consulta os equipamentos disponíveis no ginásio</span>
            </div>
            <a href="equipamentos.php" class="btn-yellow">VER EQUIPAMENTOS</a>
        </div>

        <div class="titulo-centrado-com-linhas mt-60">
            <div class="linha-decorativa"></div>
            <h2 class="main-page-title m-0 fs-28">PRÓXIMAS AULAS</h2>
            <div class="linha-decorativa"></div>
        </div>

        <div class="filters-container">
            <form method="GET" action="classes.php" class="filters-form">
                <div class="filter-group">
                    <label for="f_modalidade">Modalidade:</label>
                    <select name="f_modalidade" id="f_modalidade" class="filter-input">
                        <option value="">Todas</option>
                        <?php foreach ($modalidades_todas as $mod): ?>
                            <option value="<?php echo htmlspecialchars($mod['nome']); ?>" <?php echo $f_modalidade === $mod['nome'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($mod['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="f_treinador">Treinador:</label>
                    <input type="text" name="f_treinador" id="f_treinador" value="<?php echo htmlspecialchars($f_treinador); ?>" placeholder="Ex: João" class="filter-input">
                </div>

                <div class="filter-group">
                    <label for="f_dia">Dia da Semana:</label>
                    <select name="f_dia" id="f_dia" class="filter-input">
                        <option value="">Todos</option>
                        <option value="Segunda" <?php echo (stripos($f_dia, 'Segunda') !== false) ? 'selected' : ''; ?>>Segunda-feira</option>
                        <option value="Terca" <?php echo (stripos($f_dia, 'Terca') !== false || stripos($f_dia, 'Terça') !== false) ? 'selected' : ''; ?>>Terça-feira</option>
                        <option value="Quarta" <?php echo (stripos($f_dia, 'Quarta') !== false) ? 'selected' : ''; ?>>Quarta-feira</option>
                        <option value="Quinta" <?php echo (stripos($f_dia, 'Quinta') !== false) ? 'selected' : ''; ?>>Quinta-feira</option>
                        <option value="Sexta" <?php echo (stripos($f_dia, 'Sexta') !== false) ? 'selected' : ''; ?>>Sexta-feira</option>
                        <option value="Sabado" <?php echo (stripos($f_dia, 'Sabado') !== false || stripos($f_dia, 'Sábado') !== false) ? 'selected' : ''; ?>>Sábado</option>
                        <option value="Domingo" <?php echo (stripos($f_dia, 'Domingo') !== false) ? 'selected' : ''; ?>>Domingo</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label for="f_hora">Hora (Início):</label>
                    <input type="time" name="f_hora" id="f_hora" value="<?php echo htmlspecialchars($f_hora); ?>" class="filter-input">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn-yellow btn-filter">Filtrar</button>
                    <a href="classes.php" class="btn-dark btn-filter-clear">Limpar</a>
                </div>
            </form>
        </div>

        <div class="schedule-grid">
            <?php if (empty($aulas_filtradas)): ?>
                <p class="text-center-muted">Não foram encontradas aulas com estes filtros.</p>
            <?php else: ?>
                <?php foreach ($aulas_filtradas as $aula): ?>
                    <?php
                        $inscritos       = contar_inscritos($aula['id']);
                        $capacidade      = $aula['capacidade_max'];
                        $vagas_restantes = $capacidade - $inscritos;
                        $is_cheio        = ($vagas_restantes <= 0);
                        $ja_inscrito     = in_array($aula['id'], $minhas_inscricoes);

                        $estado_eq_class = '';
                        if (!empty($aula['equipamento_nome'])) {
                            $estado_eq_class = match($aula['equipamento_estado'] ?? '') {
                                'Disponível'      => 'eq-aula-disponivel',
                                'Em Manutenção'   => 'eq-aula-manutencao',
                                'Fora de Serviço' => 'eq-aula-fora',
                                default           => ''
                            };
                        }
                    ?>
                    <div class="aula-card">
                        <h3><?php echo htmlspecialchars($aula['modalidade'] ?? 'Aula Geral'); ?></h3>
                        <p class="aula-info"><strong>Dia:</strong> <?php echo htmlspecialchars($aula['dia_semana']); ?></p>
                        <p class="aula-info"><strong>Hora:</strong> <?php echo htmlspecialchars($aula['hora_inicio']); ?></p>
                        <p class="aula-info"><strong>Instrutor:</strong> 
                            <?php if (!empty($aula['id_instrutor'])): ?>
                                <a href="treinador_detalhe.php?id=<?php echo $aula['id_instrutor']; ?>" class="link-treinador">
                                    <?php echo htmlspecialchars($aula['instrutor'] ?? 'A definir'); ?>
                                </a>
                            <?php else: ?>
                                <?php echo htmlspecialchars($aula['instrutor'] ?? 'A definir'); ?>
                            <?php endif; ?>
                        </p>

                        <?php if (!empty($aula['equipamento_nome'])): ?>
                            <p class="aula-info">
                                <strong>Equipamento:</strong>
                                <span class="eq-aula-badge <?php echo $estado_eq_class; ?>">
                                    <?php echo htmlspecialchars($aula['equipamento_nome']); ?>
                                    — <?php echo htmlspecialchars($aula['equipamento_estado']); ?>
                                </span>
                            </p>
                        <?php endif; ?>

                        <div class="vagas-info <?php echo $is_cheio ? 'vagas-cheio' : 'vagas-livres'; ?>">
                            <?php echo $inscritos; ?> / <?php echo $capacidade; ?> Inscritos
                        </div>
                        <br>

                        <?php if (!$user_id): ?>
                            <a href="login.php" class="btn-dark btn-small-inline">Login para Marcar</a>

                        <?php elseif ($id_plano == 0 || $id_plano == null): ?>
                            <a href="planos.php" class="btn-yellow btn-small-inline">Aderir a um Plano</a>

                        <?php else: ?>
                            <?php if ($ja_inscrito): ?>
                                <form method="POST">
                                    <input type="hidden" name="id_aula" value="<?php echo $aula['id']; ?>">
                                    <button type="submit" name="cancelar" class="btn-danger btn-small-full">Cancelar Inscrição</button>
                                </form>
                            <?php elseif ($is_cheio): ?>
                                <button disabled class="btn-disabled btn-small-full">Lotação Esgotada</button>
                            <?php else: ?>
                                <form method="POST">
                                    <input type="hidden" name="id_aula" value="<?php echo $aula['id']; ?>">
                                    <button type="submit" name="inscrever" class="btn-yellow btn-small-full">Inscrever na Aula</button>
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