<?php
require __DIR__.'/config.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $found = null;
    foreach ($store['users'] as $id=>$account) {
        if (strcasecmp($account['username'], $username) === 0) { $found=['id'=>(int)$id] + $account; break; }
    }
    if ($found && password_verify($password, $found['password_hash'])) {
        session_regenerate_id(true); $_SESSION['user_id']=$found['id']; $_SESSION['intro_seen']=false; header('Location: dashboard.php'); exit;
    }
    $error = 'Incorrect username or password.';
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | The System</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="style.css"></head><body class="auth-page"><main class="auth-card"><p class="subtitle">[ SYSTEM ACCESS ]</p><h1>WELCOME BACK</h1><p>Identify yourself, hunter.</p><?php if($error): ?><div class="notice error"><?=e($error)?></div><?php endif; ?><form method="post"><?=csrf_field()?><label for="username">USERNAME</label><input id="username" name="username" required autocomplete="username" value="<?=e($_POST['username'] ?? '')?>"><label for="password">PASSWORD</label><input id="password" type="password" name="password" required autocomplete="current-password"><button type="submit">LOGIN</button></form><div class="auth-links">New player? <a href="register.php">Create an account</a></div></main></body></html>
