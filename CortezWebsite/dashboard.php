<?php
require __DIR__.'/config.php';
$user=current_user();
$userId=(int)$user['id'];

// Play the intro once after login/registration, not after every quest POST redirect.
$showIntro = empty($_SESSION['intro_seen']);
if ($showIntro) { $_SESSION['intro_seen'] = true; }

// Put your own image files in assets/images and update these filenames.
$siteImages = [
 'hero' => 'assets/images/solo-leveling-hero.jpg',
 'red_gate' => 'assets/images/red-gate.jpg',
 'blue_gate' => 'assets/images/blue-gate.jpg',
 'double_dungeon' => 'assets/images/double-dungeon.jpg',
];
$dailyQuests=[
 'pushups'=>['name'=>'PHYSICAL TRAINING','description'=>'Complete 20 push-ups.','reward'=>100],
 'squats'=>['name'=>'STRENGTH TRAINING','description'=>'Complete 20 squats.','reward'=>100],
 'running'=>['name'=>'ENDURANCE TRAINING','description'=>'Complete a 10-minute run.','reward'=>150],
];
$repeatableQuests=[
 'goblin_hunt'=>['name'=>'GOBLIN HUNT','description'=>'Defeat 5 goblins in your own gameplay or role-play challenge.','reward'=>100,'cooldown'=>60],
 'dungeon_explore'=>['name'=>'DUNGEON EXPLORATION','description'=>'Complete one dungeon challenge.','reward'=>250,'cooldown'=>60],
 'monster_slayer'=>['name'=>'MONSTER SLAYER','description'=>'Complete a challenge to defeat 10 monsters.','reward'=>200,'cooldown'=>60],
];
$message=''; $error=''; $id=(string)$userId;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $action=(string)($_POST['action']??'');
 try{
  if($action==='upgrade_stat'){
   $stat=(string)($_POST['stat']??''); $allowed=['strength','agility','vitality','intelligence']; $p=get_profile($userId);
   if(!in_array($stat,$allowed,true)||(int)$p['stat_points']<1) throw new RuntimeException('You do not have an available Stat Point.');
   $p[$stat]=(int)$p[$stat]+1; $p['stat_points']=(int)$p['stat_points']-1; update_profile($userId,$p); $message='ATTRIBUTE SUCCESSFULLY UPGRADED!';
  }elseif($action==='daily_quest'){
   $key=(string)($_POST['quest_key']??''); if(!isset($dailyQuests[$key])) throw new RuntimeException('Invalid daily quest.');
   $today=date('Y-m-d');
   if(isset($store['users'][$id]['daily_claims'][$today][$key])) throw new RuntimeException('You have already completed this daily quest today.');
   $store['users'][$id]['daily_claims'][$today][$key]=true; $reward=$dailyQuests[$key]['reward']; add_exp($userId,$reward);
   $p=get_profile($userId); $p['total_quests_completed']++; update_profile($userId,$p); $message="DAILY QUEST COMPLETED! +{$reward} EXP";
  }elseif($action==='repeatable_quest'){
   $key=(string)($_POST['quest_key']??''); if(!isset($repeatableQuests[$key])) throw new RuntimeException('Invalid repeatable quest.');
   $quest=$repeatableQuests[$key]; $last=(int)($store['users'][$id]['repeatable_quest_state'][$key]??0);
   if($last && (time()-$last)<$quest['cooldown']) throw new RuntimeException('Quest is on cooldown. Try again in '.($quest['cooldown']-(time()-$last)).' seconds.');
   $store['users'][$id]['repeatable_quest_state'][$key]=time(); add_exp($userId,$quest['reward']);
   $p=get_profile($userId); $p['total_quests_completed']++; update_profile($userId,$p); $message='REPEATABLE QUEST COMPLETED! +'.$quest['reward'].' EXP';
  }elseif($action==='claim_achievement'){
   $key=(string)($_POST['achievement_key']??''); sync_achievements($userId); $definitions=achievement_definitions();
   if(!isset($definitions[$key])) throw new RuntimeException('Invalid achievement.');
   $state=$store['users'][$id]['achievements'][$key]??null;
   if(!$state) throw new RuntimeException('Achievement has not been unlocked yet.');
   if($state['claimed_at']!==null) throw new RuntimeException('Achievement reward already claimed.');
   $store['users'][$id]['achievements'][$key]['claimed_at']=date('Y-m-d H:i:s');
   add_exp($userId,$definitions[$key]['exp']); $p=get_profile($userId); $p['selected_title']=$definitions[$key]['title']; update_profile($userId,$p);
   $message='ACHIEVEMENT REWARD CLAIMED! +'.$definitions[$key]['exp'].' EXP';
  }else throw new RuntimeException('Unknown action.');
  sync_achievements($userId); save_store();
 }catch(Throwable $ex){ $error=$ex->getMessage(); }
 $_SESSION['flash_message']=$message; $_SESSION['flash_error']=$error; header('Location: dashboard.php'); exit;
}
$message=(string)($_SESSION['flash_message']??''); $error=(string)($_SESSION['flash_error']??''); unset($_SESSION['flash_message'],$_SESSION['flash_error']);
sync_achievements($userId); save_store();
$p=get_profile($userId); $maxHP=max_hp($p); $maxMP=max_mp($p); $expPct=min(100,((int)$p['exp']/1000)*100); $rank=hunter_rank((int)$p['level']);
$today=date('Y-m-d'); $dailyDone=array_flip(array_keys($store['users'][$id]['daily_claims'][$today]??[]));
$repeatStates=$store['users'][$id]['repeatable_quest_state']??[]; $achievements=achievement_definitions();
$userAchievements=$store['users'][$id]['achievements']??[]; $unlockedCount=count($userAchievements);
$claimedCount=count(array_filter($userAchievements,fn($a)=>$a['claimed_at']!==null));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Solo Leveling | The System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php if ($showIntro): ?>
<div class="intro-screen" id="systemIntro"><div class="intro-content"><button type="button" class="intro-skip" onclick="document.getElementById('systemIntro').remove()">SKIP INTRO</button><p class="intro-label">[ SYSTEM INITIALIZATION ]</p><h1 class="intro-title">SYSTEM</h1><p class="intro-message">WELCOME, PLAYER.</p><div class="loading-container"><div class="loading-bar"></div></div><p class="intro-final">[ YOUR JOURNEY BEGINS NOW ]</p></div></div>
<?php endif; ?>
<header>
<nav class="navbar navbar-expand-lg"><div class="container-fluid">
<a class="navbar-brand logo" href="#home">THE SYSTEM</a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
<div class="collapse navbar-collapse justify-content-end" id="navbarNav">
<ul class="navbar-nav gap-lg-3">
<li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
<li class="nav-item"><a class="nav-link" href="#hunters">Hunters</a></li>
<li class="nav-item"><a class="nav-link" href="#gates">Gates</a></li>
<li class="nav-item"><a class="nav-link" href="#profile">Profile</a></li>
<li class="nav-item"><a class="nav-link" href="#player-status">Stats</a></li>
<li class="nav-item"><a class="nav-link" href="#daily-quests">Daily Quests</a></li>
<li class="nav-item"><a class="nav-link" href="#repeatable-quests">Repeatable Quests</a></li>
<li class="nav-item"><a class="nav-link" href="#achievements">Achievements</a></li>
</ul>
<span class="top-user ms-lg-3">HUNTER: <?=e($user['username'])?> <a href="logout.php">LOG OUT</a></span>
</div></div></nav></header>

<section class="hero" id="home"><div class="container-fluid"><div class="row align-items-center"><div class="col-lg-7 hero-content">
<p class="subtitle">[ WELCOME BACK, <?=e(strtoupper($user['username']))?> ]</p><h1>ARISE.</h1><h2>The World of Solo Leveling</h2>
<p class="description">Your journey continues. Complete quests, gain experience, strengthen your attributes, and rise through the hunter ranks.</p>
<a href="#player-status" class="btn-system">OPEN PLAYER STATUS</a>
</div><div class="col-lg-5"><div class="hero-decoration">
<?php if (is_file(__DIR__ . '/' . $siteImages['hero'])): ?><img class="hero-image" src="<?=e($siteImages['hero'])?>" alt="Solo Leveling hero artwork"><?php else: ?><div class="glow-circle"></div><div class="hero-text">PLAYER</div><?php endif; ?>
</div></div></div></div></section>

<?php if($message): ?><div class="container"><div class="notice"><?=e($message)?></div></div><?php endif; ?>
<?php if($error): ?><div class="container"><div class="notice error"><?=e($error)?></div></div><?php endif; ?>

<section class="section" id="hunters"><p class="subtitle">[ HUNTER DATABASE ]</p><h2 class="section-title">HUNTER RANKS</h2><div class="container-fluid"><div class="row g-4">
<div class="col-md-6 col-lg-4"><div class="card"><h3>E-RANK</h3><p>The lowest hunter classification.</p></div></div>
<div class="col-md-6 col-lg-4"><div class="card"><h3>D-RANK</h3><p>Hunters with basic combat abilities.</p></div></div>
<div class="col-md-6 col-lg-4"><div class="card"><h3>C-RANK</h3><p>Hunters with moderate strength.</p></div></div>
<div class="col-md-6 col-lg-4"><div class="card"><h3>B-RANK</h3><p>Experienced and powerful hunters.</p></div></div>
<div class="col-md-6 col-lg-4"><div class="card"><h3>A-RANK</h3><p>Elite hunters with extraordinary abilities.</p></div></div>
<div class="col-md-6 col-lg-4"><div class="card special"><h3>S-RANK</h3><p>The strongest hunters in the world.</p></div></div>
</div></div></section>
<section class="section gates" id="gates"><p class="subtitle">[ DUNGEON INFORMATION ]</p><h2 class="section-title">GATES & DUNGEONS</h2>
<div class="gate-box"><?php if (is_file(__DIR__ . '/' . $siteImages['red_gate'])): ?><img class="gate-image" src="<?=e($siteImages['red_gate'])?>" alt="Red Gate dungeon artwork"><?php endif; ?><div><h3>RED GATE</h3><p>A dangerous gate that traps those who enter.</p></div></div>
<div class="gate-box"><?php if (is_file(__DIR__ . '/' . $siteImages['blue_gate'])): ?><img class="gate-image" src="<?=e($siteImages['blue_gate'])?>" alt="Blue Gate dungeon artwork"><?php endif; ?><div><h3>BLUE GATE</h3><p>A mysterious portal leading to a dungeon.</p></div></div>
<div class="gate-box"><?php if (is_file(__DIR__ . '/' . $siteImages['double_dungeon'])): ?><img class="gate-image" src="<?=e($siteImages['double_dungeon'])?>" alt="Double Dungeon artwork"><?php endif; ?><div><h3>DOUBLE DUNGEON</h3><p>A hidden dungeon containing an unknown trial.</p></div></div>
</section>

<section class="section" id="profile"><p class="subtitle">[ HUNTER DATABASE ]</p><h2 class="section-title">PLAYER PROFILE</h2>
<div class="profile-grid">
<div class="profile-card"><span class="small-label">PLAYER</span><h3><?=e(strtoupper($user['username']))?></h3><p>Selected Title: <?=e($p['selected_title'])?></p><p>Hunter Rank: <strong><?=e($rank)?></strong></p><p>Member since: <?=e(date('M d, Y', strtotime((string)$user['created_at'] ?? 'now')))?></p></div>
<div class="profile-card"><span class="small-label">PROGRESSION</span><h3>LEVEL <?=e($p['level'])?></h3><p>Total EXP earned: <?=number_format((int)$p['total_exp_earned'])?></p><p>Quests completed: <?=number_format((int)$p['total_quests_completed'])?></p><p>Stat Points available: <?=e($p['stat_points'])?></p></div>
<div class="profile-card"><span class="small-label">ACHIEVEMENT RECORD</span><h3><?=e($unlockedCount)?> / <?=count($achievements)?> UNLOCKED</h3><p>Rewards claimed: <?=e($claimedCount)?></p><p>Monsters defeated: <?=e($p['monsters_defeated'])?></p><p>Dungeons cleared: <?=e($p['dungeons_cleared'])?></p></div>
</div></section>

<section class="system-section" id="system"><div class="system-window"><p class="subtitle">[ SYSTEM NOTIFICATION ]</p><h2>WELCOME, PLAYER.</h2><p>Your current hunter classification is <?=e($rank)?>.</p><div class="row stats"><div class="col-4"><span>LEVEL</span><h3><?=e(str_pad((string)$p['level'],2,'0',STR_PAD_LEFT))?></h3></div><div class="col-4"><span>CLASS</span><h3>HUNTER</h3></div><div class="col-4"><span>RANK</span><h3><?=e($rank)?></h3></div></div><p class="warning">[ YOUR NEXT LEVEL REQUIRES <?=number_format(1000-(int)$p['exp'])?> EXP ]</p></div></section>

<section class="system-section" id="player-status"><div class="system-window player-window"><p class="subtitle">[ PLAYER INFORMATION ]</p><h2>PLAYER STATUS</h2><h3 class="player-name">PLAYER: <?=e(strtoupper($user['username']))?></h3>
<div class="level-display"><h1><?=e(str_pad((string)$p['level'],2,'0',STR_PAD_LEFT))?></h1><p>PLAYER LEVEL · <?=e($rank)?></p></div>
<div class="progress-info"><span>EXPERIENCE</span><span><?=e($p['exp'])?> / 1000 EXP</span></div><div class="status-bar"><div class="exp-fill" style="width:<?=e($expPct)?>%"></div></div>
<div class="player-resources"><div><span>HP</span><h3><?=number_format($maxHP)?> / <?=number_format($maxHP)?></h3><div class="status-bar"><div class="hp-fill" style="width:100%"></div></div></div><div><span>MP</span><h3><?=number_format($maxMP)?> / <?=number_format($maxMP)?></h3><div class="status-bar"><div class="mp-fill" style="width:100%"></div></div></div></div>
<h3 class="attribute-title">PLAYER ATTRIBUTES</h3><div class="attribute-list">
<?php foreach(['strength'=>'STRENGTH','agility'=>'AGILITY','vitality'=>'VITALITY','intelligence'=>'INTELLIGENCE'] as $key=>$label): ?>
<div class="attribute"><span><?=e($label)?></span><strong><?=e($p[$key])?></strong><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="upgrade_stat"><input type="hidden" name="stat" value="<?=e($key)?>"><button type="submit" aria-label="Upgrade <?=e($label)?>" <?=((int)$p['stat_points']<1?'disabled':'')?>>+</button></form></div>
<?php endforeach; ?></div><p class="stat-points">AVAILABLE STAT POINTS: <strong><?=e($p['stat_points'])?></strong></p><p class="warning">[ EACH LEVEL-UP GRANTS 5 STAT POINTS ]</p></div></section>

<section class="section daily-quests" id="daily-quests"><p class="subtitle">[ SYSTEM MISSION ]</p><h2 class="section-title">DAILY QUESTS</h2><p class="quest-description">These training missions can be claimed once per day. Complete the activity before claiming its reward.</p><div class="quest-container"><div class="quest-header"><h3>DAILY TRAINING</h3><span><?=count($dailyDone)?> / <?=count($dailyQuests)?> COMPLETED TODAY</span></div>
<?php foreach($dailyQuests as $key=>$q): $done=isset($dailyDone[$key]); ?><div class="quest-item"><div><h4><?=e($q['name'])?></h4><p><?=e($q['description'])?></p><span>REWARD: <?=e($q['reward'])?> EXP</span></div><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="daily_quest"><input type="hidden" name="quest_key" value="<?=e($key)?>"><button class="quest-btn" type="submit" <?=$done?'disabled':''?>><?=$done?'COMPLETED':'CLAIM REWARD'?></button></form></div><?php endforeach; ?>
<p class="quest-notification">[ DAILY QUESTS RESET AT MIDNIGHT · PHILIPPINE TIME ]</p></div></section>

<section class="section daily-quests" id="repeatable-quests"><p class="subtitle">[ REPEATABLE MISSIONS ]</p><h2 class="section-title">REPEATABLE QUESTS</h2><p class="quest-description">Complete a challenge, then claim its EXP reward. Each quest has a short cooldown before it can be claimed again.</p><div class="quest-container"><div class="quest-grid">
<?php foreach($repeatableQuests as $key=>$q): $last=$repeatStates[$key]??null; $remaining=$last?max(0,$q['cooldown']-(time()-(int)$last)):0; ?><div class="repeat-quest-card"><h3><?=e($q['name'])?></h3><p><?=e($q['description'])?></p><p class="small-label">REWARD: <?=e($q['reward'])?> EXP</p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="repeatable_quest"><input type="hidden" name="quest_key" value="<?=e($key)?>"><button class="quest-btn" type="submit" <?=$remaining>0?'disabled':''?>><?=$remaining>0?'WAIT '.$remaining.' SEC':'COMPLETE & CLAIM'?></button></form></div><?php endforeach; ?>
</div><p class="quest-notification">[ REPEATABLE QUEST REWARDS ARE RECORDED TO YOUR ACCOUNT ]</p></div></section>

<section class="section" id="achievements"><p class="subtitle">[ HUNTER RECORD ]</p><h2 class="section-title">ACHIEVEMENTS</h2><p class="quest-description text-center">Unlock milestones as you progress. Claim each reward once to receive EXP and its title.</p><div class="achievement-grid">
<?php foreach($achievements as $key=>$a): $state=$userAchievements[$key]??null; $isUnlocked=(bool)$state; $isClaimed=$state && $state['claimed_at']!==null; ?><div class="achievement-card <?=$isUnlocked?'unlocked':''?> <?=$isClaimed?'claimed':''?>"><span class="small-label"><?=$isClaimed?'REWARD CLAIMED':($isUnlocked?'UNLOCKED':'LOCKED')?></span><h3><?=e($a['name'])?></h3><p><?=e($a['description'])?></p><p>Requirement: <?=e($a['requirement'])?></p><p class="small-label">REWARD: <?=e($a['exp'])?> EXP + <?=e($a['title'])?> TITLE</p><?php if($isUnlocked && !$isClaimed): ?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="claim_achievement"><input type="hidden" name="achievement_key" value="<?=e($key)?>"><button class="quest-btn" type="submit">CLAIM REWARD</button></form><?php endif; ?></div><?php endforeach; ?>
</div></section>

<footer><p>SOLO LEVELING FAN-MADE WEBSITE</p><p>Created by a fellow hunter.</p><p><a class="system-link" href="logout.php">LOG OUT</a></p></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body></html>
