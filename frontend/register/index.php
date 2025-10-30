<?php require __DIR__.'/../config.php'; ?>
<!doctype html><meta charset="utf-8"><title>Cadastrar — Terminal Mother</title>
<link rel="stylesheet" href="/terminal-mother/assets/matrix.css">
<body>
<div class="rain"></div>
<div class="wrapper">
  <div class="card">
    <img class="logo" src="/terminal-mother/assets/logomarca_orion_otimizada.jpg" alt="Orion">
    <h1 class="title">Novo Tripulante</h1>
    <p class="subtitle mono">Preencha os dados. A ativação é feita pela Mother.</p>

    <?php if (!empty($_GET['ok'])): ?>
      <div class="alert">Cadastro enviado. Aguarde ativação.</div>
    <?php endif; ?>

    <form method="post" action="/terminal-mother/register/save.php" enctype="multipart/form-data" id="formCad">
      <div class="form-row"><label>Nome*</label><input class="input" name="name" required></div>
      <div class="form-row"><label>E-mail*</label><input class="input" type="email" name="email" required></div>

      <div class="form-row"><label>Telefone</label>
        <input class="input" name="phone" id="phone" placeholder="(65) 98402-4891">
      </div>

      <div class="form-row"><label>CPF</label>
        <input class="input" name="cpf" id="cpf" placeholder="777.003.681-04">
      </div>

      <div class="form-row"><label>CEP</label>
        <input class="input" name="cep" id="cep" placeholder="78000-000">
      </div>

      <div class="form-row"><label>Endereço</label><input class="input" name="address"></div>

      <div class="form-row"><label>Cidade</label><input class="input" name="city" placeholder="Cuiabá"></div>

      <div class="form-row"><label>Estado (UF)</label>
        <select class="input" name="state" id="state">
          <option value="">Selecione</option>
          <option>AC</option><option>AL</option><option>AP</option><option>AM</option>
          <option>BA</option><option>CE</option><option>DF</option><option>ES</option>
          <option>GO</option><option>MA</option><option>MT</option><option>MS</option>
          <option>MG</option><option>PA</option><option>PB</option><option>PR</option>
          <option>PE</option><option>PI</option><option>RJ</option><option>RN</option>
          <option>RS</option><option>RO</option><option>RR</option><option>SC</option>
          <option>SP</option><option>SE</option><option>TO</option>
        </select>
      </div>

      <div class="form-row"><label>Senha*</label>
        <input class="input" type="password" name="password" required>
      </div>

      <div class="form-row"><label>Avatar</label>
        <input class="input" type="file" name="avatar" accept="image/*">
      </div>

      <div class="form-row"><button class="btn">Cadastrar</button></div>
    </form>

    <hr class="sep">
    <div class="row-actions small">
      <a class="link" href="/terminal-mother/login/">Voltar ao Login</a>
    </div>
    <div class="footer mono">MOTHER permanece em prontidão.</div>
  </div>
</div>

<script>
// Helpers de máscara (sem libs)
function onlyDigits(v){ return (v||'').replace(/\D+/g,''); }

// (65) 98402-4891
function maskPhone(v){
  v = onlyDigits(v).slice(0,11);
  if (v.length <= 10){
    // (DD) 9XXX-XXXX (ou fixo)
    return v.replace(/^(\d{0,2})(\d{0,4})(\d{0,4}).*/, function(_,a,b,c){
      let o=''; if(a) o+='('+a; if(a.length===2) o+=') ';
      if(b) o+=b; if(b.length===4 && c) o+='-';
      if(c) o+=c; return o;
    });
  } else {
    // 11 dígitos (celular)
    return v.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
  }
}

// 777.003.681-04
function maskCPF(v){
  v = onlyDigits(v).slice(0,11);
  return v
    .replace(/^(\d{3})(\d)/, '$1.$2')
    .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
    .replace(/^(\d{3})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3-$4');
}

// 78000-000 (opcional, melhora UX)
function maskCEP(v){
  v = onlyDigits(v).slice(0,8);
  return v.replace(/^(\d{5})(\d)/, '$1-$2');
}

const $phone = document.getElementById('phone');
const $cpf   = document.getElementById('cpf');
const $cep   = document.getElementById('cep');

if ($phone) $phone.addEventListener('input', e => e.target.value = maskPhone(e.target.value));
if ($cpf)   $cpf.addEventListener('input',   e => e.target.value   = maskCPF(e.target.value));
if ($cep)   $cep.addEventListener('input',   e => e.target.value   = maskCEP(e.target.value));
</script>
</body>
