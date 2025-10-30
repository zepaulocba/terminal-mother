<?php
require __DIR__.'/../../config.php';
if (empty($_SESSION['user_id'])) { header('Location: /terminal-mother/login/?err=auth'); exit; }

// Permissão provisória: só 0101 (ajustaremos depois com is_admin)
$me = $pdo->prepare('SELECT matricula,name FROM users WHERE id=?');
$me->execute([$_SESSION['user_id']]);
$me = $me->fetch();
if (!$me || $me['matricula']!=='0101') { http_response_code(403); exit('Acesso restrito'); }

// CSRF
if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];

// Helpers
function onlyDigits($s){ return preg_replace('/\D+/','',$s ?? ''); }
function maskPhone($v){
  $v=onlyDigits($v);
  if(strlen($v)==11) return '('.substr($v,0,2).') '.substr($v,2,5).'-'.substr($v,7,4);
  if(strlen($v)==10) return '('.substr($v,0,2).') '.substr($v,2,4).'-'.substr($v,6,4);
  return $v;
}
function maskCPF($v){
  $v=onlyDigits($v);
  if(strlen($v)==11) return substr($v,0,3).'.'.substr($v,3,3).'.'.substr($v,6,3).'-'.substr($v,9,2);
  return $v;
}
function maskCEP($v){
  $v=onlyDigits($v);
  if(strlen($v)==8) return substr($v,0,5).'-'.substr($v,5,3);
  return $v;
}

// Ações (POST) — bulk activate/deactivate
$msg=''; $err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { $err='Sessão expirada'; }
  else {
    $op = $_POST['op'] ?? '';
    $ids = array_map('intval', $_POST['ids'] ?? []);
    if (!$ids) { $err='Selecione ao menos 1 usuário'; }
    else {
      $in = implode(',', array_fill(0,count($ids),'?'));
      if ($op==='activate' || $op==='deactivate') {
        $v = ($op==='activate') ? 1 : 0;
        $st=$pdo->prepare("UPDATE users SET is_active=?, updated_at=NOW() WHERE id IN ($in)");
        $ok=$st->execute(array_merge([$v], $ids));
        if ($ok) $msg = ($v? 'Ativados' : 'Desativados')." com sucesso (".count($ids).")";
        else $err='Falha ao atualizar';
      } else {
        $err='Operação inválida';
      }
    }
  }
}

// Filtros
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? ''; // '', '1', '0'
$w=[]; $p=[];
if ($q!==''){
  // busca por name/email/matricula
  $w[]='(name LIKE ? OR email LIKE ? OR matricula LIKE ?)';
  $p[]="%$q%"; $p[]="%$q%"; $p[]="%$q%";
}
if ($status==='1' || $status==='0'){ $w[]='is_active=?'; $p[]=(int)$status; }
$where = $w ? ('WHERE '.implode(' AND ',$w)) : '';

// Export (CSV/TXT da visão atual)
if (isset($_GET['export']) && in_array($_GET['export'],['csv','txt'],true)) {
  $fmt = $_GET['export'];
  $rs = $pdo->prepare("SELECT id,matricula,name,email,phone,cpf,cep,city,state,is_active,created_at,last_login_at FROM users $where ORDER BY id DESC LIMIT 1000");
  $rs->execute($p);
  if ($fmt==='csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=usuarios.csv');
    $out = fopen('php://output','w');
    fputcsv($out, ['id','matricula','name','email','phone','cpf','cep','city','state','is_active','created_at','last_login_at']);
    while($r=$rs->fetch()){
      fputcsv($out, $r);
    }
    fclose($out); exit;
  } else {
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename=usuarios.txt');
    echo "id\tmatricula\tname\temail\tphone\tcpf\tcep\tcity\tstate\tis_active\tcreated_at\tlast_login_at\n";
    while($r=$rs->fetch()){
      echo implode("\t", [
        $r['id'],$r['matricula'],$r['name'],$r['email'],
        maskPhone($r['phone']), maskCPF($r['cpf']), maskCEP($r['cep']),
        $r['city'],$r['state'],$r['is_active'],$r['created_at'],$r['last_login_at']
      ])."\n";
    }
    exit;
  }
}

// Listagem (paginada simples)
$limit = 50;
$page = max(1, (int)($_GET['page'] ?? 1));
$off = ($page-1)*$limit;

$st = $pdo->prepare("SELECT SQL_CALC_FOUND_ROWS id,matricula,name,email,phone,cpf,cep,city,state,is_active,created_at,last_login_at
                     FROM users $where ORDER BY id DESC LIMIT $limit OFFSET $off");
$st->execute($p);
$rows = $st->fetchAll();
$total = (int)$pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
$pages = max(1, (int)ceil($total/$limit));
?>
<!doctype html>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin — Usuários</title>
<link rel="stylesheet" href="/terminal-mother/assets/matrix.css">
<style>
  .page{width:100%;max-width:none;margin:0 auto;padding:12px}
  .toolbar{display:flex;gap:8px;align-items:center;justify-content:space-between;margin-bottom:10px}
  .filters{display:flex;gap:8px;align-items:center}
  table{width:100%;border-collapse:separate;border-spacing:0 6px}
  th,td{padding:10px 12px; text-align:left}
  thead th{font-family:ui-monospace,monospace;color:#9fd;border-bottom:1px solid #134}
  tbody tr{background:linear-gradient(180deg,#081012,#050b0c);border:1px solid #133}
  tbody tr td{border-top:1px solid #0b1f1f;border-bottom:1px solid #0b1f1f}
  .badge{padding:2px 8px;border-radius:999px;border:1px solid #1a5; background:#0c1c16; color:#cfe; font-size:.85rem}
  .badge.off{border-color:#733;background:#1a0d0d;color:#fbb}
  .muted{color:#89a}
  .actions a,.actions button{border:1px solid #1a5;padding:6px 8px;border-radius:8px;background:#0f6e36;color:#fff;cursor:pointer;text-decoration:none}
  .actions a.off,.actions button.off{border-color:#733;background:#7a1b1b}
  .export a{color:#8ef;text-decoration:none}
  .pagination{display:flex;gap:6px;justify-content:flex-end;margin-top:8px}
  .pagination a{color:#8ef;text-decoration:none;border:1px solid #134;padding:6px 10px;border-radius:8px}
  .msg{margin:10px 0}
  .ok{border:1px solid #187a3e;background:#0c2217;color:#bdf5cf;padding:10px;border-radius:8px}
  .err{border:1px solid #7a1818;background:#220c0c;color:#f5bdbd;padding:10px;border-radius:8px}
  .table-wrap{width:100%;overflow-x:auto;overflow-y:hidden}
  table{min-width:980px}
  @media (max-width: 900px){
    .toolbar{flex-direction:column;align-items:stretch}
    .filters{flex-wrap:wrap}
    .filters .input{flex:1}
    .page{padding:8px}
  }

</style>

<div class="page card">
  <img class="logo" src="/terminal-mother/assets/logomarca_orion_otimizada.jpg" alt="Orion" style="width:140px">
  <h1 class="title">Admin · Usuários</h1>
  <p class="subtitle mono">Comandante: <?=htmlspecialchars($me['name'])?> · Matrícula 0101</p>

  <?php if($msg):?><div class="msg ok"><?=$msg?></div><?php endif;?>
  <?php if($err):?><div class="msg err"><?=$err?></div><?php endif;?>

  <div class="toolbar">
    <form class="filters" method="get">
      <input class="input" style="width:280px" type="search" name="q" value="<?=htmlspecialchars($q)?>" placeholder="Buscar: nome, e-mail ou matrícula">
      <select class="input" name="status" style="width:160px">
        <option value="">Status: Todos</option>
        <option value="1" <?=$status==='1'?'selected':''?>>Ativos</option>
        <option value="0" <?=$status==='0'?'selected':''?>>Inativos</option>
      </select>
      <button class="btn">Filtrar</button>
    </form>

    <div class="export small mono">
      Exportar visão:
      <a href="?<?=http_build_query(array_filter(['q'=>$q,'status'=>$status,'export'=>'csv']))?>">CSV</a> ·
      <a href="?<?=http_build_query(array_filter(['q'=>$q,'status'=>$status,'export'=>'txt']))?>">TXT</a>
    </div>
  </div>

  <form method="post">
    <input type="hidden" name="csrf" value="<?=$csrf?>">
    <div class="actions" style="margin-bottom:8px; display:flex; gap:8px;">
      <button name="op" value="activate" type="submit">Ativar selecionados</button>
      <button name="op" value="deactivate" type="submit" class="off">Desativar selecionados</button>
    </div>

    <div class="table-wrap"><table>
      <thead>
        <tr>
          <th><input type="checkbox" id="chkAll"></th>
          <th>ID</th><th>Matrícula</th><th>Nome</th><th>E-mail</th>
          <th>Fone</th><th>CPF</th><th>CEP</th><th>Cidade/UF</th>
          <th>Status</th><th>Criado</th><th>Último login</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><input type="checkbox" name="ids[]" value="<?=$r['id']?>"></td>
            <td class="muted"><?=$r['id']?></td>
            <td class="mono"><?=$r['matricula']?></td>
            <td><?=$r['name']?></td>
            <td class="muted"><?=$r['email']?></td>
            <td class="mono"><?=maskPhone($r['phone'])?></td>
            <td class="mono"><?=maskCPF($r['cpf'])?></td>
            <td class="mono"><?=maskCEP($r['cep'])?></td>
            <td><?=$r['city']?> <?php if($r['state']) echo '/ '.$r['state']; ?></td>
            <td>
              <?php if($r['is_active']): ?>
                <span class="badge">ATIVO</span>
              <?php else: ?>
                <span class="badge off">INATIVO</span>
              <?php endif; ?>
            </td>
            <td class="muted"><?=substr($r['created_at'],0,16)?></td>
            <td class="muted"><?=substr($r['last_login_at'],0,16)?></td>
          </tr>
        <?php endforeach; ?>
        <?php if(!$rows): ?>
          <tr><td colspan="12" class="muted">Nenhum usuário encontrado.</td></tr>
        <?php endif; ?>
      </tbody>
    </table></div>

    <div class="pagination">
      <?php
        $qs = ['q'=>$q,'status'=>$status];
        if ($page>1) { $qs['page']=$page-1; echo '<a href="?'.http_build_query($qs).'">‹ Anterior</a>'; }
        if ($page<$pages){ $qs['page']=$page+1; echo '<a href="?'.http_build_query($qs).'">Próxima ›</a>'; }
        echo "<span class='muted' style='padding:8px'>Página $page de $pages — $total registro(s)</span>";
      ?>
    </div>
  </form>
</div>

<script>
const chkAll = document.getElementById('chkAll');
if (chkAll){ chkAll.addEventListener('change', e=>{
  document.querySelectorAll('input[name="ids[]"]').forEach(el=> el.checked = e.target.checked);
});}
</script>
