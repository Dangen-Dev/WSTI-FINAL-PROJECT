<?php
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) { http_response_code(404); exit; }
return array (
  'next_id' => 3,
  'users' => 
  array (
    1 => 
    array (
      'username' => 'TheAuraFarmer',
      'password_hash' => '$2y$12$z/RJUxXNCH29W.f8JZLXQO8lptkRoCq443KWseRlkdlbDvWwcybI.',
      'created_at' => '2026-12-05 17:14:03',
      'profile' => 
      array (
        'level' => 3,
        'exp' => 950,
        'stat_points' => 0,
        'strength' => 19,
        'agility' => 11,
        'vitality' => 10,
        'intelligence' => 10,
        'total_exp_earned' => 2950,
        'total_quests_completed' => 15,
        'monsters_defeated' => 0,
        'dungeons_cleared' => 0,
        'selected_title' => 'Rookie Hunter',
      ),
      'daily_claims' => 
      array (
        '2026-12-05' => 
        array (
          'running' => true,
          'squats' => true,
          'pushups' => true,
        ),
      ),
      'repeatable_quest_state' => 
      array (
        'dungeon_explore' => 1796465534,
        'goblin_hunt' => 1796465536,
        'monster_slayer' => 1796465538,
      ),
      'achievements' => 
      array (
        'first_quest' => 
        array (
          'unlocked_at' => '2026-12-05 17:37:15',
          'claimed_at' => '2026-12-05 17:47:16',
        ),
        'quest_10' => 
        array (
          'unlocked_at' => '2026-12-05 17:39:26',
          'claimed_at' => '2026-12-05 17:47:14',
        ),
        'stat_50' => 
        array (
          'unlocked_at' => '2026-12-05 17:39:52',
          'claimed_at' => '2026-12-05 17:47:11',
        ),
      ),
    ),
    2 => 
    array (
      'username' => 'JohnSoloLevelling',
      'password_hash' => '$2y$12$o2i7WS81jwNs/8WGkkmuAuCVE6WS8Dpm7krLab8C/g4rDAdSDJGBG',
      'created_at' => '2026-12-05 17:42:39',
      'profile' => 
      array (
        'level' => 2,
        'exp' => 100,
        'stat_points' => 4,
        'strength' => 10,
        'agility' => 10,
        'vitality' => 10,
        'intelligence' => 11,
        'total_exp_earned' => 1100,
        'total_quests_completed' => 7,
        'monsters_defeated' => 0,
        'dungeons_cleared' => 0,
        'selected_title' => 'New Hunter',
      ),
      'daily_claims' => 
      array (
        '2026-12-05' => 
        array (
          'pushups' => true,
          'squats' => true,
          'running' => true,
        ),
      ),
      'repeatable_quest_state' => 
      array (
        'goblin_hunt' => 1796463800,
        'dungeon_explore' => 1796463803,
        'monster_slayer' => 1796463869,
      ),
      'achievements' => 
      array (
        'first_quest' => 
        array (
          'unlocked_at' => '2026-12-05 17:43:09',
          'claimed_at' => NULL,
        ),
      ),
    ),
  ),
);
