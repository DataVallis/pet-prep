<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * M6-C02 (CHAPTERS_SPEC §3.2, O5 — David 2026-12-05): the chapter-2 teen commands »k nogi« (heel),
 * »pusti« (leave), »počakaj« (wait) — training CHECKs and their school phase clips in pet_media.
 * Additive: no row changes; nothing is generated here (clips are made for a pet when its
 * chapter 2 starts). down() deletes only rows of the new commands.
 */
return new class extends Migration
{
    private const COMMANDS_OLD = "'sit', 'come', 'place', 'potty'";

    private const COMMANDS_NEW = "'sit', 'come', 'place', 'potty', 'heel', 'leave', 'wait'";

    private const STATES = "'idle', 'sleeping', 'low_energy', 'hungry', 'sick', 'playing', 'accident', 'chewing', 'scratching'";

    private const KEYFRAME_STATES = "'sleeping', 'low_energy', 'hungry', 'sick', 'playing', 'accident', 'chewing', 'scratching'";

    private const TRANSITIONS = "'idle_to_sleeping', 'sleeping_to_idle'";

    private const POSES = "'sit', 'come', 'place', 'door', 'empty', 'crouch', 'catch'";

    private const PHASES = "'school_sit_attention', 'school_sit_performing', 'school_sit_success', "
        ."'school_come_attention', 'school_come_performing', 'school_come_success', "
        ."'school_place_attention', 'school_place_performing', 'school_place_success', "
        ."'school_potty_attention', 'school_potty_performing', 'school_potty_success', "
        ."'ball_waiting', 'ball_running', 'ball_fetching', 'wand_stalking', 'wand_pouncing', 'wand_catching'";

    private const TEEN_PHASES = "'school_heel_attention', 'school_heel_performing', 'school_heel_success', "
        ."'school_leave_attention', 'school_leave_performing', 'school_leave_success', "
        ."'school_wait_attention', 'school_wait_performing', 'school_wait_success'";

    public function up(): void
    {
        DB::statement("SET LOCAL lock_timeout = '5s'");
        $this->commands(self::COMMANDS_NEW);
        DB::statement('ALTER TABLE pet_media DROP CONSTRAINT IF EXISTS pet_media_state_check');
        DB::statement('ALTER TABLE pet_media ADD CONSTRAINT pet_media_state_check CHECK ('.self::stateCheck(self::PHASES.', '.self::TEEN_PHASES).')');
    }

    public function down(): void
    {
        DB::statement("SET LOCAL lock_timeout = '5s'");
        $teen = ['heel', 'leave', 'wait'];
        DB::table('pet_training_sessions')->whereIn('command', $teen)->delete();
        DB::table('pet_training_skills')->whereIn('command', $teen)->delete();
        $phases = array_map(fn (string $s) => trim($s, " '"), explode(',', self::TEEN_PHASES));
        DB::table('pet_media')->where('kind', 'phase')->whereIn('state', $phases)->whereNotNull('look_media_id')->update(['look_media_id' => null]);
        DB::table('pet_media')->where('kind', 'phase')->whereIn('state', $phases)->delete();
        $this->commands(self::COMMANDS_OLD);
        DB::statement('ALTER TABLE pet_media DROP CONSTRAINT IF EXISTS pet_media_state_check');
        DB::statement('ALTER TABLE pet_media ADD CONSTRAINT pet_media_state_check CHECK ('.self::stateCheck(self::PHASES).')');
    }

    private function commands(string $list): void
    {
        foreach (['pet_training_skills', 'pet_training_sessions'] as $table) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$table}_command_check");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_command_check CHECK (command IN ({$list}))");
        }
    }

    private static function stateCheck(string $phases): string
    {
        return "(kind = 'image' AND state IS NULL)"
            ." OR (kind = 'video' AND state IN (".self::STATES.'))'
            ." OR (kind = 'keyframe' AND state IN (".self::KEYFRAME_STATES.'))'
            ." OR (kind = 'transition' AND state IN (".self::TRANSITIONS.'))'
            ." OR (kind = 'pose' AND state IN (".self::POSES."))  OR (kind = 'phase' AND state IN (".$phases.'))';
    }
};
