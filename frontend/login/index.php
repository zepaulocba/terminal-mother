<?php require __DIR__.'/../config.php'; ?>
<!doctype html><meta charset="utf-8"><title>Login — Terminal Mother</title>
<link rel="stylesheet" href="/terminal-mother/assets/matrix.css">
<body>
<div class="version-badge">Terminal-Orion v1.0.1</div>
<div class="wrapper" style="min-height:100vh;display:flex;align-items:center;justify-content:center;">
  <div class="card" style="max-width:420px;width:100%;">
    <img class="logo" src="/terminal-mother/assets/logomarca_orion_otimizada.jpg" alt="Orion">
    <h1 class="title">Mother Terminal</h1>
    <p class="subtitle mono">Bem-vindo. Entre com sua matrícula (ex.: 0101) ou e-mail.</p>

    <?php if (!empty($_GET['err'])): ?>
      <div class="alert">Credenciais inválidas ou usuário inativo.</div>
    <?php elseif (!empty($_GET['s'])): ?>
      <div class="alert">Bem vindo a bordo! Autenticação confirmada.</div>
    <?php endif; ?>

    <form method="post" action="/terminal-mother/login/do.php">
      <div class="form-row"><label>Matrícula ou e-mail</label>
        <input class="input" name="ident" required placeholder="0101 ou seu@email">
      </div>
      <div class="form-row"><label>Senha</label>
        <input class="input" type="password" name="password" required>
      </div>
      <div class="form-row"><button class="btn" style="width:100%;">Entrar</button></div>
    </form>

    <hr class="sep">
    <div class="row-actions small">
      <a class="link" href="/terminal-mother/register/">Cadastrar</a>
    </div>
    <div class="footer mono">MOTHER permanece em prontidão.</div>
  </div>
</div>
</body>
