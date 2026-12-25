<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line of the AI assistant chat about a real pet (M6-A01, PHASE2_SPEC §7). A question is
 * `parent` / `sent`; its answer is `assistant`: pending → running → answered | failed.
 * Written only by RealPet\Assistant\AssistantService.
 *
 * @property int $id
 * @property int $real_pet_id
 * @property int $user_id
 * @property int|null $reply_to_id
 * @property string $role parent|assistant
 * @property string $status sent|pending|running|answered|failed
 * @property string|null $text encrypted
 * @property string|null $urgency now|today|soon|watch|info
 * @property string|null $source rule|ai
 * @property string $locale
 * @property string|null $failure
 * @property string|null $usage_month
 * @property bool $not_emergency
 * @property Carbon|null $created_at
 * @property RealPet $realPet
 * @property RealPetAssistantMessage|null $question
 */
class RealPetAssistantMessage extends Model
{
    /** @var list<string> */
    protected $fillable = ['real_pet_id', 'user_id', 'reply_to_id', 'role', 'status', 'text', 'urgency', 'source', 'locale', 'failure', 'usage_month', 'not_emergency'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['text' => 'encrypted', 'not_emergency' => 'boolean'];
    }

    public function realPet(): BelongsTo
    {
        return $this->belongsTo(RealPet::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }
}
