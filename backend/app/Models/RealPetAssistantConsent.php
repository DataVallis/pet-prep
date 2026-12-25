<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A parent's consent to send the pet's data and questions to the AI provider (M6-A01).
 *
 * @property int $id
 * @property int $user_id
 * @property string $version
 * @property Carbon $accepted_at
 * @property Carbon|null $revoked_at
 */
class RealPetAssistantConsent extends Model
{
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['user_id', 'version', 'accepted_at', 'revoked_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['accepted_at' => 'datetime', 'revoked_at' => 'datetime'];
    }
}
