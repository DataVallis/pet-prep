<?php

namespace App\Console\Commands;

use App\Services\RealPet\Assistant\AssistantService;
use Illuminate\Console\Command;

class PruneRealPetAssistantCommand extends Command
{
    protected $signature = 'real-pets:prune-assistant';

    protected $description = 'Delete AI assistant messages past the retention and fail answers that never arrived (M6-A01)';

    public function handle(AssistantService $assistant): int
    {
        $assistant->failStale();
        $this->info('Deleted assistant messages: '.$assistant->prune());

        return self::SUCCESS;
    }
}
