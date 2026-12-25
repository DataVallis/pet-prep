<?php

namespace App\Jobs;

use App\Models\RealPetAssistantMessage;
use App\Services\RealPet\Assistant\AssistantService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * The AI answer to a parent's question about the real pet (M6-A01). One try: a call costs money,
 * so the parent asks again (an unpaid failure gives the question back).
 */
class AnswerRealPetQuestion implements ShouldQueue
{
    use Queueable;

    public const CALL_TIMEOUT = 45;

    public int $tries = 1;

    public int $timeout = 60;

    /** @param int $answerId only the id: never the question's text in the queue */
    public function __construct(public readonly int $answerId) {}

    public function handle(AssistantService $assistant): void
    {
        $assistant->answer($this->answerId);
    }

    public function failed(?Throwable $e): void
    {
        $answer = RealPetAssistantMessage::with('realPet')->find($this->answerId);
        if ($answer !== null) {
            app(AssistantService::class)->fail($answer, 'error', giveBack: $answer->status === 'pending');
        }
    }
}
