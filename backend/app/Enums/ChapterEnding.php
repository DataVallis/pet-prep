<?php

namespace App\Enums;

/**
 * How chapter 3 »Starost« ends (CHAPTERS_SPEC §4.4, David 2026-12-05 O5) — the parent's choice.
 * Mirrored in the DB CHECK `pets_chapter_ending_check`.
 *
 *  - Calm (»Mirna starost«, default): the dog stays old and calm, the chapter ends with a
 *    certificate and the dog lives on. No death, ever.
 *  - Goodbye (»Slovo«): only when the parent picks it, never as a surprise, never as a result of
 *    the child's care — selectable only once the expert review (§7) turned on `chapter_3.goodbye`.
 */
enum ChapterEnding: string
{
    case Calm = 'calm';
    case Goodbye = 'goodbye';
}
