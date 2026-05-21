<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Planos e Preços — TripasGYM</title>
  
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/planos.css">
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
        <li><a href="planos.php" class="ativo">PLANOS</a></li>
        <li><a href="login.php" class="btn-yellow">LOGIN</a></li>
      </ul>
    </nav>
  </header>

  <main class="planos-container">
    <section class="planos-header">
      <h2>ESCOLHE O TEU PLANO</h2>
      <p>Sem fidelização. Treina ao teu ritmo com o plano perfeito para ti.</p>
    </section>

    <section class="pricing-grid container">
      
      <article class="plan-card">
        <h3 class="plan-title">Plano Low Cost</h3>
        <p class="plan-price">29€<span>/mês</span></p>
        <ul class="plan-features">
          <li>Acesso à sala de musculação</li>
          <li>Horário restrito (até às 17h)</li>
          <li>Balneários e cacifos diários</li>
          <li>Acesso à app do ginásio</li>
        </ul>
        <a href="registo.php" class="btn-outline">Aderir</a>
      </article>

      <article class="plan-card card-destaque">
        <div class="badge">MAIS POPULAR</div>
        <h3 class="plan-title">Plano Base</h3>
        <p class="plan-price">39€<span>/mês</span></p>
        <ul class="plan-features">
          <li>Horário livre</li>
          <li>Acesso à sala de musculação</li>
          <li>Acesso a todas as aulas de grupo</li>
          <li>Avaliação física mensal</li>
        </ul>
        <a href="registo.php" class="btn-yellow btn-full">Aderir</a>
      </article>

      <article class="plan-card">
        <h3 class="plan-title">Plano Premium</h3>
        <p class="plan-price">59€<span>/mês</span></p>
        <ul class="plan-features">
          <li>Tudo o que o Plano Base inclui</li>
          <li>1 Treino Personalizado (PT) por semana</li>
          <li>Toalha de treino gratuita</li>
          <li>Consultas de nutrição trimestrais</li>
        </ul>
        <a href="registo.php" class="btn-outline">Aderir</a>
      </article>

    </section>
  </main>

</body>
</html>