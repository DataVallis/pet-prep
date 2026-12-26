<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * M6-C05: the vet check-up of a chapter (CHAPTERS_SPEC §3.4). Written only by VetCheckupService.
 *
 * @property int $id
 * @property int $pet_id
 * @property int $chapter
 * @property int $visit 1-based (chapter 3: three visits, M6-C07b)
 * @property int|null $child_user_id
 * @property list<string> $packed
 * @property array<string, string> $answers
 * @property int $points
 * @property int $stars
 * @property Carbon $completed_at
 */
class PetVetCheckup extends Model
{
    /** @var list<string> */
    protected $fillable = ['pet_id', 'chapter', 'visit', 'child_user_id', 'packed', 'answers', 'points', 'stars', 'completed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'chapter' => 'integer',
            'visit' => 'integer',
            'packed' => 'array',
            'answers' => 'array',
            'points' => 'integer',
            'stars' => 'integer',
            'completed_at' => 'datetime',
        ];
    }
}
