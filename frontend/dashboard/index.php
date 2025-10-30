<?php
require __DIR__.'/../config.php';
session_start();

/**
 * Estratégia de autenticação:
 * - Se já existe sessão: usa.
 * - Se chamar ?demo=1: carrega o último usuário ATIVO do banco (para teste).
 * - Caso contrário: redireciona ao login.
 */
$user = null;

if (!empty($_SESSION['user_id'])) {
  $st = $pdo->prepare('SELECT id,matricula,name,COALESCE(avatar_path,"") AS avatar_path FROM users WHERE id=? LIMIT 1');
  $st->execute([$_SESSION['user_id']]);
  $user = $st->fetch(PDO::FETCH_ASSOC);
} elseif (isset($_GET['demo'])) {
  $st = $pdo->query('SELECT id,matricula,name,COALESCE(avatar_path,"") AS avatar_path FROM users WHERE is_active=1 ORDER BY id DESC LIMIT 1');
  $user = $st->fetch(PDO::FETCH_ASSOC);
}

if (!$user) {
  header('Location: /terminal-mother/login/?err=auth');
  exit;
}

$name       = htmlspecialchars($user['name'] ?: 'Tripulante');
$matricula  = htmlspecialchars($user['matricula'] ?: '----');
$avatarPath = $user['avatar_path'] ?: '/terminal-mother/assets/logomarca_orion_otimizada.jpg';
?>
<!doctype html>
<meta charset="utf-8">
<title>Orion Robotics — Dashboard</title>
<link rel="stylesheet" href="/terminal-mother/assets/matrix.css">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;800&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet">
<style>
  :root{
    --radar:#00FF41; --electric:#00D4FF; --steel:#0b1213; --panel:#0a0a0a;
  }
  body{overflow:hidden}
  .topbar{
    display:flex; align-items:center; justify-content:space-between;
    padding:10px 16px; border-bottom:1px solid #124; background:#050909;
    font-family:'Orbitron', system-ui; letter-spacing:.5px;
  }
  .topbar .brand{color:var(--radar); text-shadow:0 0 10px rgba(0,255,65,.35)}
  .topbar .who{color:#cfe}
  .topbar a{color:#8ef; text-decoration:none}
  .shell{
    height:calc(100vh - 54px); padding:16px; display:grid; gap:16px;
    grid-template-columns: 1fr 360px; grid-template-rows: 1fr auto;
  }
  /* Área livre grande (esquerda) */
  .free{
    background:linear-gradient(180deg,var(--panel),#060909);
    border:1px solid #133; border-radius:12px; box-shadow:0 0 20px rgba(0,255,65,.07) inset;
    position:relative; overflow:hidden;
  }
  .free::after{ /* grade sutil */
    content:""; position:absolute; inset:0; pointer-events:none;
    background:
      linear-gradient(transparent 31px,#0e2622 32px),
      linear-gradient(90deg, transparent 31px,#0e2622 32px);
    background-size:32px 32px; opacity:.25;
  }
  /* Coluna direita: animação + soldado */
  .rightcol{display:flex; flex-direction:column; gap:16px}
  .panel{
    background:var(--steel); border:1px solid #144; border-radius:12px; padding:14px; position:relative;
    box-shadow:0 0 20px rgba(0,212,255,.15);
  }
  .panel h3{
    margin:0 0 10px; font-family:'Orbitron', system-ui; color:var(--electric); font-weight:800; font-size:1rem;
  }

  /* RADAR (aproveitando seu código) */
  .radar{
    height:260px; overflow:hidden; position:relative; border:1px solid #155; border-radius:10px; background:#0a0e0f;
  }
  .radar::before{
    content:""; position:absolute; top:50%; left:50%; width:200px; height:200px; border:2px solid var(--radar);
    border-radius:50%; transform:translate(-50%,-50%); animation:pulse 2s infinite; opacity:.8;
  }
  @keyframes pulse{0%{transform:translate(-50%,-50%) scale(1);opacity:.8}100%{transform:translate(-50%,-50%) scale(1.5);opacity:0}}
  .drone{
    position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); width:68px; animation:float 3s ease-in-out infinite;
  }
  @keyframes float{0%,100%{transform:translate(-50%,-50%) translateY(0)}50%{transform:translate(-50%,-50%) translateY(-10px)}}
  .hud{position:absolute; top:8px; left:10px; color:#cfe; font:600 .9rem 'Rajdhani',system-ui}

  /* Soldado logado */
  .soldier{
    display:flex; gap:12px; align-items:center;
    border:1px solid #165; border-radius:12px; padding:12px; background:linear-gradient(180deg,#06110d,#091614);
  }
  .soldier img{
    width:64px; height:64px; object-fit:cover; border-radius:10px; border:1px solid #1a5; box-shadow:0 0 12px rgba(0,255,65,.2);
  }
  .soldier .info{line-height:1.25}
  .soldier .info .name{font-weight:800; color:#e6ffe6; font-family:'Rajdhani',system-ui; font-size:1.05rem}
  .soldier .info .mat{color:#a7d8d8; font-family:ui-monospace,monospace}
  .actions{display:flex; gap:8px; margin-top:8px}
  .btn-min{
    padding:8px 10px; border-radius:8px; border:1px solid #1a5; color:#fff; background:linear-gradient(180deg,#17823f,#0f6e36);
    font-weight:700; letter-spacing:.3px; cursor:pointer;
  }
  .scanline{position:absolute; inset:0; pointer-events:none; background:linear-gradient(0deg,transparent 50%, rgba(0,255,65,.05) 50%); background-size:100% 4px; animation:scan 4s linear infinite}
  @keyframes scan{0%{transform:translateY(-4px)}100%{transform:translateY(0)}}
.rightcol .soldier-panel{order:-1}

  .quick-cards{position:absolute;top:12px;left:12px;display:flex;gap:10px;z-index:5}
  .qcard{padding:10px 14px;border:1px solid #1a5;border-radius:10px; 
    background:linear-gradient(180deg,#0a1a16,#062019);color:#eaffee;text-decoration:none; 
    font-weight:800;letter-spacing:.3px;box-shadow:0 0 12px rgba(0,255,65,.12)}
  .qcard:hover{box-shadow:0 0 16px rgba(0,255,65,.32)}
  .qcard.admin{border-color:#0ad;background:linear-gradient(180deg,#071722,#082235)}

  .quick-cards{position:absolute;top:12px;left:12px;display:flex;gap:10px;z-index:5}
  .qcard{padding:10px 14px;border:1px solid #1a5;border-radius:10px; 
    background:linear-gradient(180deg,#0a1a16,#062019);color:#eaffee;text-decoration:none; 
    font-weight:800;letter-spacing:.3px;box-shadow:0 0 12px rgba(0,255,65,.12)}
  .qcard:hover{box-shadow:0 0 16px rgba(0,255,65,.32)}
  .qcard.admin{border-color:#0ad;background:linear-gradient(180deg,#071722,#082235)}

  .quick-cards{position:absolute;top:12px;left:12px;display:flex;gap:10px;z-index:5}
  .qcard{padding:10px 14px;border:1px solid #1a5;border-radius:10px; 
    background:linear-gradient(180deg,#0a1a16,#062019);color:#eaffee;text-decoration:none; 
    font-weight:800;letter-spacing:.3px;box-shadow:0 0 12px rgba(0,255,65,.12)}
  .qcard:hover{box-shadow:0 0 16px rgba(0,255,65,.32)}
  .qcard.admin{border-color:#0ad;background:linear-gradient(180deg,#071722,#082235)}

  .qcard{display:inline-flex;align-items:center;gap:8px}
  .qcard .ico{width:18px;height:18px;display:inline-block}

  .quick-cards{position:absolute;top:12px;left:12px;display:flex;gap:10px;z-index:5}
  .qcard{padding:10px 14px;border:1px solid #1a5;border-radius:10px; 
    background:linear-gradient(180deg,#0a1a16,#062019);color:#eaffee;text-decoration:none; 
    font-weight:800;letter-spacing:.3px;box-shadow:0 0 12px rgba(0,255,65,.12)}
  .qcard:hover{box-shadow:0 0 16px rgba(0,255,65,.32)}
  .qcard.admin{border-color:#0ad;background:linear-gradient(180deg,#071722,#082235)}

  .quick-cards{position:absolute;top:12px;left:12px;display:flex;gap:10px;z-index:5}
  .qcard{padding:10px 14px;border:1px solid #1a5;border-radius:10px; 
    background:linear-gradient(180deg,#0a1a16,#062019);color:#eaffee;text-decoration:none; 
    font-weight:800;letter-spacing:.3px;box-shadow:0 0 12px rgba(0,255,65,.12)}
  .qcard:hover{box-shadow:0 0 16px rgba(0,255,65,.32)}
  .qcard.admin{border-color:#0ad;background:linear-gradient(180deg,#071722,#082235)}

  .quick-cards{position:absolute;top:12px;left:12px;display:flex;gap:14px;flex-wrap:wrap;z-index:5}
  .qcard{display:flex;flex-direction:column;align-items:center;justify-content:center; 
    gap:10px;width:180px;height:140px;text-align:center; 
    border:1px solid #1a5;border-radius:14px; 
    background:linear-gradient(180deg,#0a1a16,#062019); 
    color:#eaffee;text-decoration:none;font-weight:800;letter-spacing:.2px; 
    box-shadow:0 0 12px rgba(0,255,65,.12); transition:.2s}
  .qcard:hover{box-shadow:0 0 18px rgba(0,255,65,.35); transform:translateY(-1px)}
  .qcard.admin{border-color:#0ad;background:linear-gradient(180deg,#071722,#082235)}
  .qcard .ico-lg{width:48px;height:48px;display:block}
  .qcard .qtext{font-size:.95rem;line-height:1.1}
  @media (max-width: 520px){ .qcard{width:150px;height:120px} .qcard .ico-lg{width:42px;height:42px} }

  .version-badge{position:fixed;top:8px;right:10px;z-index:9999;font:600 12px ui-monospace,monospace; 
  color:#9ff;background:rgba(0,30,20,.75);border:1px solid #146;border-radius:10px;padding:6px 10px; 
  box-shadow:0 0 10px rgba(0,255,160,.15)}
</style>

<body>
<div class="topbar">
  <div class="brand">ORION ROBOTICS COMMAND</div>
  <div class="who">Bem-vindo, <strong><?=$name?></strong> • Matrícula <span class="mono"><?=$matricula?></span> — <a href="/terminal-mother/login/">Sair</a></div>
</div>

<div class="shell">
  <!-- Área livre (grande) -->
  <section class="free panel">
    <!-- QUICK-CARDS:START -->
    <!-- QUICK-CARDS:START -->
    <div class="quick-cards">
      <a class="qcard" href="/terminal-mother/profile/" aria-label="Editar Perfil">
        <svg class="ico ico-lg" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 12c2.761 0 5-2.686 5-6s-2.239-5-5-5-5 2.239-5 5 2.239 6 5 6zm0 2c-4.418 0-8 2.239-8 5v3h16v-3c0-2.761-3.582-5-8-5z" fill="currentColor"/>
        </svg>
        <span class="qtext">Editar Perfil</span>
      </a>

      <?php if (isset($matricula) && $matricula==='0101'): ?>
      <a class="qcard admin" href="/terminal-mother/admin/users/" aria-label="Admin · Editar Usuários">
        <svg class="ico ico-lg" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M16 11c2.209 0 4-2.239 4-5s-1.791-5-4-5-4 2.239-4 5 1.791 5 4 5zm-8 0c2.209 0 4-2.239 4-5S10.209 1 8 1 4 3.239 4 6s1.791 5 4 5zm0 2c-3.866 0-7 2.239-7 5v3h10v-3c0-2.761-3.134-5-7-5zm8 0c-.684 0-1.342.06-1.968.172 1.802 1.051 2.968 2.59 2.968 4.328V21h9v-3c0-2.761-3.134-5-7-5z" fill="currentColor"/>
        </svg>
        <span class="qtext">Admin · Editar Usuários</span>
      </a>
      <?php endif; ?>
    </div>
    <!-- QUICK-CARDS:END -->
    <!-- QUICK-CARDS:START -->
    <!-- QUICK-CARDS:START -->
    <div class="quick-cards">
      <a class="qcard" href="/terminal-mother/profile/" aria-label="Editar Perfil">
        <svg class="ico ico-lg" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 12c2.761 0 5-2.686 5-6s-2.239-5-5-5-5 2.239-5 5 2.239 6 5 6zm0 2c-4.418 0-8 2.239-8 5v3h16v-3c0-2.761-3.582-5-8-5z" fill="currentColor"/>
        </svg>
        <span class="qtext">Editar Perfil</span>
      </a>

      <?php if (isset($matricula) && $matricula==='0101'): ?>
      <a class="qcard admin" href="/terminal-mother/admin/users/" aria-label="Admin · Editar Usuários">
        <svg class="ico ico-lg" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M16 11c2.209 0 4-2.239 4-5s-1.791-5-4-5-4 2.239-4 5 1.791 5 4 5zm-8 0c2.209 0 4-2.239 4-5S10.209 1 8 1 4 3.239 4 6s1.791 5 4 5zm0 2c-3.866 0-7 2.239-7 5v3h10v-3c0-2.761-3.134-5-7-5zm8 0c-.684 0-1.342.06-1.968.172 1.802 1.051 2.968 2.59 2.968 4.328V21h9v-3c0-2.761-3.134-5-7-5z" fill="currentColor"/>
        </svg>
        <span class="qtext">Admin · Editar Usuários</span>
      </a>
      <?php endif; ?>
    </div>
    <!-- QUICK-CARDS:END -->
    <div class="scanline"></div>
    <!-- aqui entraremos com widgets, mapas, tabelas etc -->
  </section>

  <!-- Coluna direita -->
  <aside class="rightcol">
    <section class="panel">
      <h3>Animação / Radar</h3>
      <div class="radar">
        <svg class="drone" viewBox="0 0 100 100">
          <path d="M50,15 L35,40 L45,50 L35,60 L50,85 L65,60 L55,50 L65,40 Z" fill="none" stroke="#00FF41" stroke-width="4"/>
          <circle cx="50" cy="50" r="12" fill="#0a0e0f" stroke="#00FF41" stroke-width="2"/>
          <circle cx="50" cy="50" r="6" fill="#00FF41"/>
        </svg>
        <div class="hud">GRID: 12A-7B • ALT: 12.3m</div>
      </div>
    </section>

    <section class="panel soldier-panel"><h3>Soldado Logado</h3>
      <div class="soldier">
        <img src="<?=$avatarPath?>" alt="avatar">
        <div class="info">
          <div class="name"><?=$name?></div>
          <div class="mat">ID: <?=$matricula?></div>
          <div class="actions">
            <a class="btn-min" href="/terminal-mother/profile/">Perfil</a>
            <a class="btn-min" href="/terminal-mother/admin/users/">Admin</a>
          </div>
        </div>
      </div>
    </section>
  </aside>
</div>
</body>
