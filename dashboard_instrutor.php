<?php
session_start();
$instrutor = [
    'nome' => 'Marta Rodrigues',
    'iniciais' => 'MR',
    'especialidade' => 'HIIT • Pilates',
    'bio' => 'Apaixonada por ajudar as pessoas a atingir os seus objetivos. Com 8 anos de experiência em treino funcional e pilates.',
    'email' => 'marta@tripasgym.pt',
    'certificacoes' => 'Certificada ACSM • CPT • PMA-CPT'
];

$stats = [
    'aulas_semana' => 3,
    'total_inscritos' => 38,
    'taxa_ocupacao' => 76
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Instrutor — TripasGYM</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <header style="background: var(--color-primary-dark); padding: 15px 0;">
    <nav class="container" style="display: flex; justify-content: space-between; align-items: center;">
      <a href="index.php" class="logo" style="color: white; text-decoration: none; font-size: 24px;">
        <span class="logo-icon">🏋️</span>TRIPAS<span style="color: var(--color-accent);">GYM</span>
      </a>
      
      <div style="display: flex; align-items: center; gap: 15px;">
        <div class="avatar avatar-yellow" style="width: 35px; height: 35px; font-size: 14px;">MR</div>
        <div style="color: white; text-align: right; line-height: 1.2;">
          <div style="font-family: var(--font-heading); font-weight: 700; letter-spacing: 1px;">MARTA RODRIGUES</div>
          <span class="badge badge-yellow" style="font-size: 10px; padding: 2px 6px;">INSTRUTOR</span>
        </div>
        <a href="logout.php" style="color: white; margin-left: 20px; font-size: 20px; text-decoration: none;">🚪</a>
      </div>
    </nav>
  </header>

  <main class="dashboard-main">
    <div class="container">
      
      <div class="dashboard-header">
        <h1>O MEU DASHBOARD</h1>
        <p>Bem-vinda de volta, <?php echo explode(' ', $instrutor['nome'])[0]; ?>. Tens <?php echo $stats['aulas_semana']; ?> aulas esta semana.</p>
      </div>

      <div class="dashboard-tabs">
        <a href="#" class="tab-btn active">VISÃO GERAL</a>
        <a href="#" class="tab-btn">AS MINHAS AULAS</a>
        <a href="#" class="tab-btn">INSCRITOS</a>
        <a href="#" class="tab-btn">PERFIL</a>
      </div>

      <div class="stats-grid">
        <div class="stat-card">
          <h4>AULAS ESTA SEMANA</h4>
          <div class="stat-value"><?php echo $stats['aulas_semana']; ?></div>
          <p>Segunda, Quarta, Sexta</p>
        </div>
        <div class="stat-card">
          <h4>TOTAL DE INSCRITOS</h4>
          <div class="stat-value"><?php echo $stats['total_inscritos']; ?></div>
          <p>nas tuas aulas</p>
        </div>
        <div class="stat-card">
          <h4>TAXA DE OCUPAÇÃO</h4>
          <div class="stat-value"><?php echo $stats['taxa_ocupacao']; ?>%</div>
          <p>média nas aulas</p>
        </div>
      </div>

      <div class="dashboard-grid">
        
        <div>
          <h2 class="section-title-dash">AS MINHAS AULAS</h2>
          
          <div class="aulas-list">
            <div class="aula-header">
              <div>DIA</div>
              <div>HORA</div>
              <div>MODALIDADE</div>
              <div>VAGAS</div>
              <div></div>
            </div>
            
            <div class="aula-row">
              <div><span class="badge badge-dark">SEGUNDA</span></div>
              <div class="aula-hora">18:00</div>
              <div><span class="badge badge-light">HIIT</span></div>
              <div class="vagas-container">
                <div class="progress-bar"><div class="progress-fill" style="width: 80%;"></div></div>
                12/15
              </div>
              <div><a href="#" class="btn-outline-light">VER INSCRITOS</a></div>
            </div>

            <div class="aula-row">
              <div><span class="badge badge-dark">QUARTA</span></div>
              <div class="aula-hora">10:00</div>
              <div><span class="badge badge-light">PILATES</span></div>
              <div class="vagas-container">
                <div class="progress-bar"><div class="progress-fill" style="width: 70%;"></div></div>
                7/10
              </div>
              <div><a href="#" class="btn-outline-light">VER INSCRITOS</a></div>
            </div>

            <div class="aula-row">
              <div><span class="badge badge-dark">SEXTA</span></div>
              <div class="aula-hora">18:00</div>
              <div><span class="badge badge-light">ZUMBA</span></div>
              <div class="vagas-container">
                <div class="progress-bar"><div class="progress-fill full" style="width: 100%;"></div></div>
                <span style="color: #ff4d4d;">20/20</span>
              </div>
              <div><a href="#" class="btn-outline-light">VER INSCRITOS</a></div>
            </div>
          </div>

          <h2 class="section-title-dash">INSCRITOS RECENTES</h2>
          <div class="inscritos-card">
            <div class="inscritos-header">
              <h4>HIIT — SEGUNDA 18H</h4>
              <span>12 inscritos</span>
            </div>
            
            <div class="inscrito-row">
              <div class="avatar">JS</div>
              <div class="inscrito-info">
                <div class="inscrito-nome">João Silva</div>
                <div class="inscrito-plano">Plano Premium</div>
              </div>
              <div class="inscrito-data">12 mai</div>
            </div>
            
            <div class="inscrito-row">
              <div class="avatar">AC</div>
              <div class="inscrito-info">
                <div class="inscrito-nome">Ana Costa</div>
                <div class="inscrito-plano">Plano Standard</div>
              </div>
              <div class="inscrito-data">14 mai</div>
            </div>

            <div class="inscrito-row">
              <div class="avatar">RM</div>
              <div class="inscrito-info">
                <div class="inscrito-nome">Rui Mendes</div>
                <div class="inscrito-plano">Plano Low Cost</div>
              </div>
              <div class="inscrito-data">18 mai</div>
            </div>
            
            <a href="#" class="ver-todos">+ 9 inscritos — <strong>Ver todos</strong></a>
          </div>

        </div>

        <div>
          <h2 class="section-title-dash">O MEU PERFIL</h2>
          
          <div class="profile-card">
            <div class="profile-top">
              <div class="avatar avatar-dark"><?php echo $instrutor['iniciais']; ?></div>
              <div>
                <h3><?php echo $instrutor['nome']; ?></h3>
                <p>Especialidade: <?php echo $instrutor['especialidade']; ?></p>
              </div>
            </div>
          </div>

          <div class="profile-details">
            <div class="profile-quote">"<?php echo $instrutor['bio']; ?>"</div>
            <ul class="profile-list">
              <li>✉️ <?php echo $instrutor['email']; ?></li>
              <li>🎓 <?php echo $instrutor['certificacoes']; ?></li>
            </ul>
            <a href="#" class="btn-full-outline">EDITAR PERFIL</a>
          </div>
        </div>

      </div>
    </div>
  </main>

</body>
</html>