<?php

namespace App\Enums;

/**
 * What the parent chose on the closing screen »Vajina zgodba« (M6-C08, CHAPTERS_SPEC §4a.3).
 * Mirrored by the DB check `pets_story_path_check`.
 */
enum StoryPath: string
{
    /** 1. »Dobili smo pravega ljubljenčka«: the pet stays to visit, no reminders. */
    case RealPet = 'real_pet';

    /** 2. »Še vadimo«: everything stays as it is. */
    case KeepPractising = 'keep_practising';

    /** 3. »Zaenkrat je dovolj«: the pet stays, no reminders. */
    case Enough = 'enough';

    /** 4. »Zaključimo zgodbo«: final — the pet moves to the memories, there is no way back. */
    case Finished = 'finished';

    /** Paths 1 and 3 stop the reminders (path 4 too, but there the pet is not active any more). */
    public function stopsReminders(): bool
    {
        return $this !== self::KeepPractising;
    }
}
