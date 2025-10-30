<?php
require __DIR__.'/../config.php';
if (empty($_SESSION['user_id'])) { header('Location: /terminal-mother/login/?err=auth'); exit; }

$uid = (int)$_SESSION['user_id'];
// CSRF simples
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

// Carregar dados atuais
$st = $pdo->prepare('SELECT matricula,name,email,phone,cpf,cep,address,city,state,COALESCE(avatar_path,"") AS avatar_path FROM users WHERE id=?');
$st->execute([$uid]);
$me = $st->fetch();
if (!$me) { session_destroy(); header('Location: /terminal-mother/login/?err=auth'); exit; }

// Salvar (POST)
$msg = $err = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400); $err = 'Sessão expirada. Recarregue a página.'; 
  } else {
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $phone   = preg_replace('/\D+/', '', $_POST['phone'] ?? '') ?: null;
    $cpf     = preg_replace('/\D+/', '', $_POST['cpf']   ?? '') ?: null;
    $cep     = preg_replace('/\D+/', '', $_POST['cep']   ?? '') ?: null;
    $address = trim($_POST['address'] ?? '');
    $city    = trim($_POST['city'] ?? '');
    $state   = strtoupper(substr(trim($_POST['state'] ?? ''),0,2)) ?: null;

    // validações básicas
    if ($name==='')               $err = 'Informe o nome.';
    elseif ($email==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)) $err = 'E-mail inválido.';

    // Novo avatar (opcional)
    $avatarPath = $me['avatar_path'];
    if (!$err && !empty($_FILES['avatar']['tmp_name'])) {
      if ($_FILES['avatar']['error']===UPLOAD_ERR_OK) {
        if ($_FILES['avatar']['size'] > 3*1024*1024) { $err='Avatar acima de 3MB.'; }
        else {
          $finfo = finfo_open(FILEINFO_MIME_TYPE);
          $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']); finfo_close($finfo);
          if (!in_array($mime, ['image/png','image/jpeg','image/webp'])) { $err='Formato de avatar inválido.'; }
          else {
            $ext = ['image/png'=>'.png','image/jpeg'=>'.jpg','image/webp'=>'.webp'][$mime];
            $fname = bin2hex(random_bytes(8)).$ext;
            $dest = __DIR__.'/../avatars/'.$fname;
            if (!is_dir(__DIR__.'/../avatars')) mkdir(__DIR__.'/../avatars',0775,true);
            if (!@move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) { $err='Falha ao salvar avatar.'; }
            else {
              // apaga antigo (se era nos avatars)
              if ($avatarPath && str_starts_with($avatarPath,'/terminal-mother/avatars/')) {
                @unlink(__DIR__.'/..'.str_replace('/terminal-mother','',$avatarPath));
              }
              $avatarPath = '/terminal-mother/avatars/'.$fname;
            }
          }
        }
      } elseif ($_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $err = 'Erro no upload do avatar.';
      }
    }

    // Troca de senha (opcional)
    $newpass = (string)($_POST['newpass'] ?? '');
    $conf    = (string)($_POST['conf'] ?? '');
    $hashSet = null;
    if (!$err && ($newpass!=='' || $conf!=='')) {
      if (strlen($newpass) < 6)        $err = 'Senha mínima de 6 caracteres.';
      elseif ($newpass !== $conf)      $err = 'Confirmação de senha não confere.';
      else $hashSet = password_hash($newpass, PASSWORD_ARGON2ID);
    }

    if (!$err) {
      // Checagens de unicidade (email/cpf) para outros usuários
      $dup = $pdo->prepare('SELECT email,cpf FROM users WHERE (email=? OR ( ? IS NOT NULL AND cpf=? )) AND id<>? LIMIT 1');
      $dup->execute([$email, $cpf, $cpf, $uid]);
      if ($d = $dup->fetch()) {
        if ($d['email'] === $email) $err='E-mail já em uso.';
        elseif ($cpf && $d['cpf'] === $cpf) $err='CPF já em uso.';
      }
    }

    if (!$err) {
      // Monta UPDATE dinâmico
      $sql = 'UPDATE users SET name=?, email=?, phone=?, cpf=?, cep=?, address=?, city=?, state=?, avatar_path=?, updated_at=NOW()';
      $params = [$name,$email,$phone,$cpf,$cep,$address,$city,$state,$avatarPath];
      if ($hashSet) { $sql .= ', password_hash=?'; $params[] = $hashSet; }
      $sql .= ' WHERE id=?';
      $params[] = $uid;
      $upd = $pdo->prepare($sql);
      $upd->execute($params);
      $msg = 'Perfil atualizado com sucesso.';
      // Reflete nome/avatar atuais na sessão
      $_SESSION['name'] = $name;
      $_SESSION['avatar_path'] = $avatarPath;
      $me = array_merge($me, [
        'name'=>$name,'email'=>$email,'phone'=>$phone,'cpf'=>$cpf,'cep'=>$cep,
        'address'=>$address,'city'=>$city,'state'=>$state,'avatar_path'=>$avatarPath
      ]);
    }
  }
?>
<!doctype html>
<meta charset="utf-8"><title>Perfil — Terminal Mother</title>
<link rel="stylesheet" href="/terminal-mother/assets/matrix.css">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;800&family=Rajdhani:wght@600;700&display=swap" rel="stylesheet">
<style>
  .wrap{max-width:860px;margin:30px auto;padding:16px}
  .grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  .full{grid-column:1/-1}
  .avatar{display:flex;gap:16px;align-items:center}
  .avatar img{width:84px;height:84px;object-fit:cover;border-radius:12px;border:1px solid #1a5;box-shadow:0 0 12px rgba(0,255,65,.2)}
  .alert-ok{border:1px solid #187a3e;background:#0c2217;color:#bdf5cf;padding:10px;border-radius:8px;margin-bottom:10px}
  .alert-err{border:1px solid #7a1818;background:#220c0c;color:#f5bdbd;padding:10px;border-radius:8px;margin-bottom:10px}
</style>
<body>
<div class="wrap card">
  <img class="logo" src="/terminal-mother/assets/logomarca_orion_otimizada.jpg" alt="Orion">
  <h1 class="title">Perfil do Tripulante</h1>
  <p class="subtitle mono">Matrícula: <strong><?=htmlspecialchars($me['matricula'])?></strong></p>

  <?php if($msg):?><div class="alert-ok"><?=$msg?></div><?php endif;?>
  <?php if($err):?><div class="alert-err"><?=$err?></div><?php endif;?>

  <form method="post" enctype="multipart/form-data" class="grid" id="formPerfil">
    <input type="hidden" name="csrf" value="<?=$csrf?>">

    <div class="form-row"><label>Nome*</label><input class="input" name="name" required value="<?=htmlspecialchars($me['name'])?>"></div>
    <div class="form-row"><label>E-mail*</label><input class="input" type="email" name="email" required value="<?=htmlspecialchars($me['email'])?>"></div>

    <div class="form-row"><label>Telefone</label>
      <input class="input" id="phone" name="phone" placeholder="(65) 98402-4891" value="<?=htmlspecialchars($me['phone'])?>">
    </div>

    <div class="form-row"><label>CPF</label>
      <input class="input" id="cpf" name="cpf" placeholder="777.003.681-04" value="<?=htmlspecialchars($me['cpf'])?>">
    </div>

    <div class="form-row"><label>CEP</label>
      <input class="input" id="cep" name="cep" placeholder="78000-000" value="<?=htmlspecialchars($me['cep'])?>">
    </div>

    <div class="form-row"><label>Estado (UF)</label>
      <select class="input" name="state" id="state">
        <?php
          $ufs = ['','AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
          foreach($ufs as $uf){
            $sel = ($uf === ($me['state'] ?? '')) ? 'selected' : '';
            echo "<option value=\"$uf\" $sel>$uf</option>";
          }
        ?>
      </select>
    </div>

    <div class="full form-row"><label>Endereço</label>
      <input class="input" name="address" value="<?=htmlspecialchars($me['address'])?>">
    </div>

    <div class="form-row full"><label>Cidade</label>
      <input class="input" name="city" value="<?=htmlspecialchars($me['city'])?>">
    </div>

    <div class="full avatar">
      <img src="<?= $me['avatar_path'] ?: '/terminal-mother/assets/logomarca_orion_otimizada.jpg' ?>" alt="avatar">
      <div class="form-row full"><label>Avatar (jpg, png, webp, até 3MB)</label>
        <input class="input" type="file" name="avatar" accept="image/*">
      </div>
    </div>

    <div class="full"><hr class="sep"></div>

    <div class="form-row"><label>Nova senha</label><input class="input" type="password" name="newpass" placeholder="(opcional)"></div>
    <div class="form-row"><label>Confirmar</label><input class="input" type="password" name="conf" placeholder="Repita a nova senha"></div>

    <div class="full form-row"><button class="btn">Salvar alterações</button></div>
  </form>

  <div class="row-actions small"><a class="link" href="/terminal-mother/dashboard/">← Voltar ao Dashboard</a></div>
  <div class="footer mono">MOTHER permanece em prontidão.</div>
</div>

<script>
function onlyDigits(v){ return (v||'').replace(/\D+/g,''); }
function maskPhone(v){
  v = onlyDigits(v).slice(0,11);
  if (v.length<=10) return v.replace(/^(\d{0,2})(\d{0,4})(\d{0,4}).*/, function(_,a,b,c){
    let o=''; if(a) o+='('+a; if(a.length===2) o+=') ';
    if(b) o+=b; if(b.length===4 && c) o+='-'; if(c) o+=c; return o;
  });
  return v.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
}
function maskCPF(v){ v=onlyDigits(v).slice(0,11);
  return v.replace(/^(\d{3})(\d)/,'$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/,'$1.$2.$3').replace(/^(\d{3})\.(\d{3})\.(\d{3})(\d)/,'$1.$2.$3-$4'); }
function maskCEP(v){ v=onlyDigits(v).slice(0,8); return v.replace(/^(\d{5})(\d)/,'$1-$2'); }
const $phone=document.getElementById('phone'), $cpf=document.getElementById('cpf'), $cep=document.getElementById('cep');
if ($phone) $phone.value = maskPhone($phone.value);
if ($cpf)   $cpf.value   = maskCPF($cpf.value);
if ($cep)   $cep.value   = maskCEP($cep.value);
if ($phone) $phone.addEventListener('input', e=> e.target.value = maskPhone(e.target.value));
if ($cpf)   $cpf.addEventListener('input',   e=> e.target.value = maskCPF(e.target.value));
if ($cep)   $cep.addEventListener('input',   e=> e.target.value = maskCEP(e.target.value));
</script>
