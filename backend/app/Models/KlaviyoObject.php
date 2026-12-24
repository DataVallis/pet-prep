<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Klaviyo id of a list or segment the sync made or adopted by name (M6-S19, KlaviyoCatalog).
 *
 * @property int $id
 * @property string $kind list | segment
 * @property string $key our key (KlaviyoCatalog)
 * @property string $klaviyo_id
 */
class KlaviyoObject extends Model
{
    /** @var array<string, mixed> */
    protected $guarded = [];
}
