<?php
require __DIR__.'/config.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username=trim((string)($_POST['username']??'')); $password=(string)($_POST['password']??''); $confirm=(string)($_POST['confirm_password']??'');
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/',$username)) $error='Username must be 3–30 characters and use letters, numbers, or underscores.';
    elseif (strlen($password)<8) $error='Password must be at least 8 characters.';
    elseif ($password!==$confirm) $error='Passwords do not match.';
    else {
        $taken=false; foreach($store['users'] as $account) if(strcasecmp($account['username'],$username)===0){$taken=true;break;}
        if($taken) $error='That username is already taken.';
        else {
            $id=(int)$store['next_id']; $store['next_id']=$id+1;
            $store['users'][(string)$id]=[
                'username'=>$username,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'created_at'=>date('Y-m-d H:i:s'),
                'profile'=>['level'=>1,'exp'=>0,'stat_points'=>0,'strength'=>10,'agility'=>10,'vitality'=>10,'intelligence'=>10,'total_exp_earned'=>0,'total_quests_completed'=>0,'monsters_defeated'=>0,'dungeons_cleared'=>0,'selected_title'=>'New Hunter'],
                'daily_claims'=>[],'repeatable_quest_state'=>[],'achievements'=>[]
            ];
            save_store(); session_regenerate_id(true); $_SESSION['user_id']=$id; $_SESSION['intro_seen']=false; header('Location: dashboard.php'); exit;
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Register | The System</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="style.css"></head><body class="auth-page"><main class="auth-card"><p class="subtitle">[ PLAYER REGISTRATION ]</p><h1>CREATE ACCOUNT</h1><p>Begin your hunter journey.</p><?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?><form method="post"><?=csrf_field()?><label for="username">USERNAME</label><input id="username" name="username" maxlength="30" required autocomplete="username" value="<?=e($_POST['username'] ?? '')?>"><label for="password">PASSWORD</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password"><label for="confirm_password">CONFIRM PASSWORD</label><input id="confirm_password" type="password" name="confirm_password" required minlength="8" autocomplete="new-password"><button type="submit">REGISTER AS HUNTER</button></form><div class="auth-links">Already registered? <a href="login.php">Log in</a></div></main></body></html>
