<?php

namespace App\Console\Commands;

use App\Services\RealPet\RealPetPushService;
use Illuminate\Console\Command;

/**
 * M6-P04 »Moj pravi ljubljenček«: the parents' push reminders for real pets (health reminder due
 * today, 08–20 family time; a gentle streak reminder, 19–21) — once per pet, kind and family day.
 * Every 15 minutes; nothing while push or the admin switch `real_pet` is off.
 */
class RealPetRemindersCommand extends Command
{
    protected $signature = 'real-pets:remind';

    protected $description = 'Push the parents the health reminders due today and the streak reminder of their real pets';

    public function handle(RealPetPushService $pushes): int
    {
        $result = $pushes->processDue();
        $this->info("Real pets: checked {$result['pets']}, health pushes {$result['health']}, streak pushes {$result['streak']}.");

        return self::SUCCESS;
    }
}
