<?php
session_start();
include "db.php"; // mysqli $conn

/* ===== LOGIN ===== */
if(isset($_POST['login'])){
    if($_POST['password']=="xirusfamily977"){
        $_SESSION['admin']=true;
        header("Location: admin.php"); exit;
    } else $err="ACCESS DENIED";
}

/* ===== LOGOUT ===== */
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: admin.php"); exit;
}

/* ===== CREATE VIP ===== */
if(isset($_POST['create_vip']) && isset($_SESSION['admin'])){
    $days=(int)$_POST['days']; if($days<=0)$days=1;
    $max=(int)$_POST['max_devices']; if($max<=0)$max=1;
    $custom=trim($_POST['custom']);
    $key=$custom!=""?$custom:"XIRUS-".strtoupper(bin2hex(random_bytes(3)));
    $expiry=date("Y-m-d H:i:s",strtotime("+$days days"));
    mysqli_query($conn,"INSERT INTO vip_keys (key_code,days,max_devices,expiry,used_devices) VALUES ('$key','$days','$max','$expiry',0)");
    $_SESSION['msg']="VIP KEY GENERATED";
    header("Location: admin.php"); exit;
}

/* ===== DELETE VIP ===== */
if(isset($_GET['del_vip']) && isset($_SESSION['admin'])){
    $id=(int)$_GET['del_vip'];
    mysqli_query($conn,"DELETE FROM vip_keys WHERE id=$id");
    header("Location: admin.php"); exit;
}

/* ===== DELETE ALL VIP ===== */
if(isset($_POST['del_all_vip'])){
    mysqli_query($conn,"TRUNCATE vip_keys");
    mysqli_query($conn,"TRUNCATE vip_devices");
    header("Location: admin.php"); exit;
}

/* ===== DELETE RANDOM ===== */
if(isset($_POST['del_selected_random'])){
    if(!empty($_POST['rid'])){
        $ids=implode(",",array_map('intval',$_POST['rid']));
        mysqli_query($conn,"DELETE FROM random_keys WHERE id IN($ids)");
    }
    header("Location: admin.php"); exit;
}
if(isset($_POST['del_all_random'])){
    mysqli_query($conn,"TRUNCATE random_keys");
    header("Location: admin.php"); exit;
}

/* ===== DOWNLOAD RANDOM ===== */
if(isset($_POST['download_random'])){
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="random_keys.csv"');
    $out=fopen('php://output','w');
    fputcsv($out,['ID','KEY','IP','DEVICE','CREATED_AT']);
    $q=mysqli_query($conn,"SELECT * FROM random_keys ORDER BY id DESC");
    while($r=mysqli_fetch_assoc($q)) fputcsv($out,[$r['id'],$r['rkey'],$r['ip'],$r['device'],$r['created_at']]);
    fclose($out); exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<title>XIRUS MODZ • ADMIN</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&display=swap" rel="stylesheet">
<style>
body{margin:0;background:#05000f;font-family:Orbitron;color:#fff;padding:20px}
h1{text-align:center;color:#ff00ff;text-shadow:0 0 20px #ff00ff,0 0 40px #ff00ff,0 0 60px #ff00ff}
.card{background:#0b0018;padding:20px;border-radius:20px;box-shadow:0 0 35px rgba(255,0,255,.5);margin-bottom:30px}
input,select,button{width:100%;padding:12px;border:none;border-radius:10px;font-family:Orbitron;margin-bottom:10px}
button{background:linear-gradient(90deg,#ff00ff,#00ff41);color:#000;font-weight:bold;cursor:pointer;transition:.3s}
button:hover{box-shadow:0 0 15px #ff00ff,0 0 25px #00ff41; transform:scale(1.02);}
table{width:100%;border-collapse:collapse}
th,td{padding:10px;font-size:12px;text-align:center}
th{color:#00f2ff;border-bottom:1px solid #00f2ff}
tr:hover{background:rgba(255,0,255,.1)}
.red{color:#ff1744}
.green{color:#00ff41}
.chk{transform:scale(1.3)}
.logout{color:red;text-decoration:none;float:right;margin-bottom:10px}
</style>
</head>
<body>

<?php if(!isset($_SESSION['admin'])){ ?>
<div class="card" style="max-width:400px;margin:auto">
<h1>ADMIN LOGIN</h1>
<form method="post">
<input type="password" name="password" placeholder="Admin Password">
<button name="login">LOGIN</button>
</form>
<p style="color:red;text-align:center"><?= $err??"" ?></p>
</div>

<?php } else { ?>

<h1>XIRUS MODZ OWNER PANEL</h1>
<a class="logout" href="?logout=true">LOGOUT</a>

<?php if(isset($_SESSION['msg'])){ ?>
<p style="text-align:center;color:#00ff41"><?= $_SESSION['msg']; unset($_SESSION['msg']); ?></p>
<?php } ?>

<!-- CREATE VIP -->
<div class="card">
<h3 style="color:#ff00ff; text-shadow:0 0 15px #ff00ff;">CREATE VIP KEY</h3>
<form method="post">
<input name="custom" placeholder="Custom Key (optional)">
<input type="number" name="days" placeholder="Validity Days" required>
<select name="max_devices" required>
<option value="">Select Max Devices</option>
<option value="1">1 Device</option>
<option value="2">2 Devices</option>
<option value="3">3 Devices</option>
<option value="5">5 Devices</option>
<option value="10">10 Devices</option>
</select>
<button name="create_vip">GENERATE VIP KEY</button>
</form>
</div>

<!-- VIP LIST -->
<div class="card">
<h3 style="color:#00ff41; text-shadow:0 0 15px #00ff41;">VIP KEYS STATS</h3>
<form method="post">
<button name="del_all_vip" style="background:#ff1744;color:#fff">DELETE ALL VIP</button>
</form>
<table>
<tr>
<th>KEY</th>
<th>DEVICES</th>
<th>EXPIRES</th>
<th>STATUS</th>
<th>ACTION</th>
</tr>
<?php
$v=mysqli_query($conn,"SELECT * FROM vip_keys ORDER BY id DESC");
while($r=mysqli_fetch_assoc($v)){
$left=floor((strtotime($r['expiry'])-time())/86400);
$status=($left<0)?"<span class='red'>EXPIRED</span>":
(($r['used_devices']>=$r['max_devices'])?"<span class='red'>LOCKED</span>":"<span class='green'>ACTIVE</span>");
echo "<tr>
<td>{$r['key_code']}</td>
<td>{$r['used_devices']} / {$r['max_devices']}</td>
<td>".($left<0?"Expired":$left." Days")."</td>
<td>$status</td>
<td><a href='?del_vip={$r['id']}' class='red'>DEL</a></td>
</tr>";
}
?>
</table>
</div>

<!-- RANDOM KEYS -->
<div class="card" style="background:#05000f; border:2px solid #ff00ff; box-shadow:0 0 35px #ff00ff;">
<h3 style="color:#ff00ff; text-shadow:0 0 15px #ff00ff;">RANDOM KEYS (WEBSITE)</h3>

<!-- BUTTONS TOP -->
<form method="post" style="margin-bottom:15px; display:flex; gap:10px;">
<button name="del_selected_random" style="flex:1; background:#ff1744; color:#fff; font-weight:bold; padding:10px; border-radius:8px; cursor:pointer;">DELETE SELECTED</button>
<button name="del_all_random" style="flex:1; background:#ff00ff; color:#000; font-weight:bold; padding:10px; border-radius:8px; cursor:pointer;">DELETE ALL RANDOM</button>
<button name="download_random" style="flex:1; background:#00ff41; color:#000; font-weight:bold; padding:10px; border-radius:8px; cursor:pointer;">DOWNLOAD RANDOM</button>
</form>

<form method="post">
<table>
<tr style="background:#0b0018; text-shadow:0 0 5px #ff00ff;">
<th><input type="checkbox" id="checkAllRandom" class="chk"></th>
<th>KEY</th>
<th>IP</th>
<th>DEVICE</th>
<th>TIME</th>
</tr>
<?php
$q=mysqli_query($conn,"SELECT * FROM random_keys ORDER BY id DESC");
while($r=mysqli_fetch_assoc($q)){
echo "<tr style='background:#0d001a; border-bottom:1px solid #ff00ff;'>
<td><input class='chk' type='checkbox' name='rid[]' value='{$r['id']}'></td>
<td style='color:#00f2ff;'>{$r['rkey']}</td>
<td>{$r['ip']}</td>
<td>{$r['device']}</td>
<td>{$r['created_at']}</td>
</tr>";
}
?>
</table>
</form>
</div>

<script>
document.getElementById('checkAllRandom').onclick=function(){
var checks=document.querySelectorAll('input[name="rid[]"]');
for(var c of checks){ c.checked=this.checked; }
}
</script>

</body>
</html>
