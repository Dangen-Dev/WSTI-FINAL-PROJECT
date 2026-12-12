<?php
require __DIR__.'/config.php';
header('Location: '.(!empty($_SESSION['user_id']) ? 'dashboard.php' : 'login.php'));
exit;
