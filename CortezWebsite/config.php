<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Asia/Manila');

// PHP-file storage: no MySQL, SQL, PDO, JSON, or phpMyAdmin required.
$dataDir = __DIR__ . '/data';
$dataFile = $dataDir . '/users.php';
$lockFile = $dataDir . '/users.lock';
$emptyStore = ['next_id' => 1, 'users' => []];

if (!is_dir($dataDir) && !mkdir($dataDir, 0755, true) && !is_dir($dataDir)) {
    http_response_code(500);
    exit('Could not create the data folder. Check folder permissions.');
}

if (!file_exists($dataFile)) {
    $guard = 'if (isset($_SERVER[\'SCRIPT_FILENAME\']) && realpath($_SERVER[\'SCRIPT_FILENAME\']) === __FILE__) { http_response_code(404); exit; }';
    $initial = "<?php\n" . $guard . "\nreturn " . var_export($emptyStore, true) . ";\n";
    if (file_put_contents($dataFile, $initial, LOCK_EX) === false) {
        http_response_code(500);
        exit('Could not initialize player storage. Check folder permissions.');
    }
}

// Invalidate PHP's opcode cache so newly saved player progress is read on the next request.
if (function_exists('opcache_invalidate')) { @opcache_invalidate($dataFile, true); }
$store = require $dataFile;
if (!is_array($store) || !isset($store['users']) || !is_array($store['users'])) {
    $store = $emptyStore;
}

function save_store(): void {
    global $dataFile, $lockFile, $store;
    $lock = fopen($lockFile, 'c');
    if (!$lock) throw new RuntimeException('Could not access the player data lock file.');
    try {
        if (!flock($lock, LOCK_EX)) throw new RuntimeException('Could not lock player data file.');
        $guard = 'if (isset($_SERVER[\'SCRIPT_FILENAME\']) && realpath($_SERVER[\'SCRIPT_FILENAME\']) === __FILE__) { http_response_code(404); exit; }';
        $contents = "<?php\n" . $guard . "\nreturn " . var_export($store, true) . ";\n";
        $tempFile = tempnam(dirname($dataFile), 'users_');
        if ($tempFile === false) throw new RuntimeException('Could not create a temporary player data file.');
        try {
            if (file_put_contents($tempFile, $contents, LOCK_EX) === false) {
                throw new RuntimeException('Could not write player data. Check folder permissions.');
            }
            @chmod($tempFile, 0640);
            // Prefer atomic replacement. On Windows/XAMPP rename() may fail
            // when the destination already exists, so write through an opened
            // destination handle as a fallback while holding the data lock.
            if (!@rename($tempFile, $dataFile)) {
                $target = @fopen($dataFile, 'c+b');
                if (!$target) {
                    throw new RuntimeException('Could not save player data. Make sure the data folder and users.php are writable.');
                }
                try {
                    if (!flock($target, LOCK_EX)) {
                        throw new RuntimeException('Could not lock users.php for saving.');
                    }
                    if (!ftruncate($target, 0) || !rewind($target)) {
                        throw new RuntimeException('Could not prepare users.php for saving.');
                    }
                    $length = strlen($contents);
                    $written = 0;
                    while ($written < $length) {
                        $count = fwrite($target, substr($contents, $written));
                        if ($count === false || $count === 0) {
                            throw new RuntimeException('Could not finish writing player progress. Check folder permissions.');
                        }
                        $written += $count;
                    }
                    if (!fflush($target)) {
                        throw new RuntimeException('Could not flush saved player progress to disk.');
                    }
                    flock($target, LOCK_UN);
                } finally {
                    fclose($target);
                }
                @unlink($tempFile);
            }
            if (function_exists('opcache_invalidate')) { @opcache_invalidate($dataFile, true); }
        } finally {
            if (isset($tempFile) && is_file($tempFile)) @unlink($tempFile);
        }
        flock($lock, LOCK_UN);
    } finally {
        fclose($lock);
    }
}
function e(string|int|float|null $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
function verify_csrf(): void {
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) { http_response_code(403); exit('Invalid request token. Please go back and try again.'); }
}
function require_login(): void { if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; } }
function current_user(): array {
    global $store;
    require_login();
    $id = (string)$_SESSION['user_id'];
    if (!isset($store['users'][$id])) { session_destroy(); header('Location: login.php'); exit; }
    return ['id'=>(int)$id, 'username'=>$store['users'][$id]['username'], 'created_at'=>$store['users'][$id]['created_at']];
}
function get_profile(int $userId): array {
    global $store;
    $id = (string)$userId;
    if (!isset($store['users'][$id]['profile'])) throw new RuntimeException('Player profile not found.');
    return $store['users'][$id]['profile'];
}
function update_profile(int $userId, array $profile): void {
    global $store;
    $store['users'][(string)$userId]['profile'] = $profile;
}
function max_hp(array $p): int { return 100 + ((int)$p['vitality'] - 10) * 10; }
function max_mp(array $p): int { return 100 + ((int)$p['intelligence'] - 10) * 10; }
function hunter_rank(int $level): string {
    if ($level >= 50) return 'S-RANK'; if ($level >= 35) return 'A-RANK'; if ($level >= 25) return 'B-RANK';
    if ($level >= 15) return 'C-RANK'; if ($level >= 8) return 'D-RANK'; return 'E-RANK';
}
function add_exp(int $userId, int $amount): void {
    $p = get_profile($userId); $exp = (int)$p['exp'] + $amount; $level = (int)$p['level']; $points = (int)$p['stat_points'];
    while ($exp >= 1000) { $exp -= 1000; $level++; $points += 5; }
    $p['exp']=$exp; $p['level']=$level; $p['stat_points']=$points; $p['total_exp_earned']=(int)$p['total_exp_earned']+$amount;
    update_profile($userId, $p);
}
function achievement_definitions(): array {
    return [
        'first_quest'=>['name'=>'FIRST STEPS','description'=>'Complete your first quest.','requirement'=>'1 quest completed','exp'=>50,'title'=>'Rookie Hunter','test'=>fn($p)=>(int)$p['total_quests_completed']>=1],
        'quest_10'=>['name'=>'DEDICATED HUNTER','description'=>'Complete 10 quests in total.','requirement'=>'10 quests completed','exp'=>150,'title'=>'Quest Seeker','test'=>fn($p)=>(int)$p['total_quests_completed']>=10],
        'level_5'=>['name'=>'AWAKENING','description'=>'Reach player Level 5.','requirement'=>'Reach Level 5','exp'=>200,'title'=>'Awakened','test'=>fn($p)=>(int)$p['level']>=5],
        'level_10'=>['name'=>'RISING POWER','description'=>'Reach player Level 10.','requirement'=>'Reach Level 10','exp'=>400,'title'=>'Rising Hunter','test'=>fn($p)=>(int)$p['level']>=10],
        'stat_50'=>['name'=>'BODY REINFORCEMENT','description'=>'Raise your combined attributes to 50.','requirement'=>'Total attributes: 50','exp'=>200,'title'=>'Enhanced','test'=>fn($p)=>((int)$p['strength']+(int)$p['agility']+(int)$p['vitality']+(int)$p['intelligence'])>=50],
    ];
}
function sync_achievements(int $userId): void {
    global $store;
    $id=(string)$userId; $p=get_profile($userId);
    foreach (achievement_definitions() as $key=>$a) {
        if ($a['test']($p) && !isset($store['users'][$id]['achievements'][$key])) {
            $store['users'][$id]['achievements'][$key]=['unlocked_at'=>date('Y-m-d H:i:s'),'claimed_at'=>null];
        }
    }
}
