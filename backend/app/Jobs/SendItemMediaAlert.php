<?php

namespace App\Jobs;

use App\Enums\AdminAlertKind;
use App\Enums\AiCallFailure;
use App\Filament\Resources\ItemMediaResource;
use App\Models\ItemMedia;
use App\Models\Pet;
use App\Services\Alerts\AdminAlert;
use App\Services\Alerts\DiscordWebhook;
use App\Services\Alerts\DiscordWebhookException;
use App\Services\Media\ItemMediaService;
use App\Services\Shop\ItemDesigns;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;

/**
 * M6-W03: ONE Discord post per `media:item-media` run whose self-healing gave up item content
 * (catalogue pictures, item images / clips). David 2026-12-25: the first MAX_ROWS rows are named —
 * item, breed + stage, internal look / pet number, the last reason and a link to exactly that row.
 * Never the pet's name (the family types it), a family or a child. Informative:
 * durable items are already shown without that content; /admin can Regenerate. `$locked` of them
 * are ACTION item rows (treats, David 2026-11-15): »Priboljšek« stays disabled for those pets
 * until the row is regenerated — the alert then asks for it.
 *
 * David 2026-11-19: `$count` null = the durable-item rows given up AT ONCE after their check tries
 * in the window that ends now (ItemMediaService::countGiveUp() — one post per 15-min window).
 */
class SendItemMediaAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    /** Rows named in one post; the rest is counted (Discord cuts a post at 4096 characters). */
    public const MAX_ROWS = 5;

    /** @param  list<int>  $rowIds */
    public function __construct(public readonly ?int $count = null, public readonly int $locked = 0, public readonly array $rowIds = [])
    {
        $this->onQueue((string) config('system_health.app_errors.alert_queue', 'alerts'));
    }

    public function handle(DiscordWebhook $discord, ItemMediaService $items): void
    {
        $count = $this->count ?? ItemMediaService::takeGiveUpCount();

        if ($count < 1 || ! $discord->configured()) {
            return;
        }

        // `??`: a job queued before this property existed has none.
        $ids = $this->count === null ? ItemMediaService::takeGiveUpRows($count) : ($this->rowIds ?? []);
        $rows = ItemMedia::query()->with(['look', 'pet'])->whereKey($ids)->whereNotNull('exhausted_at')->orderBy('id')->get();
        if ($ids !== [] && count($ids) === $count && $rows->isEmpty()) {
            return; // all of them were regenerated / approved before the window ended
        }
        $body = $this->locked > 0
            ? __('admin.item_media.discord.body_locked', ['locked' => $this->locked, 'others' => max(0, $count - $this->locked)])
            : __('admin.item_media.discord.body');
        $lines = $rows->take(self::MAX_ROWS)->map(fn (ItemMedia $row): string => $this->line($row, $items));
        if ($rows->count() > self::MAX_ROWS) {
            $lines->push(__('admin.item_media.discord.more', ['count' => $rows->count() - self::MAX_ROWS]));
        }

        try {
            $discord->send(new AdminAlert(
                AdminAlertKind::ItemMediaStuck,
                __('admin.item_media.discord.title', ['count' => $count]),
                $lines->push($body)->implode("\n\n"),
                [],
                $rows->count() === 1 ? ItemMediaResource::rowUrl((int) $rows->first()->id) : null,
            ));
        } catch (DiscordWebhookException $e) {
            report($e);
        }
    }

    /** One given-up row: what, for which animal, why, and the link to it. */
    private function line(ItemMedia $row, ItemMediaService $items): string
    {
        $what = ItemDesigns::find($row->design) !== null ? ItemDesigns::name($row->design, 'en') : Str::headline($row->design);
        $kind = ItemMediaResource::KIND_LABELS[$row->kind] ?? $row->kind;
        $breed = ($row->scope === ItemMedia::SCOPE_LOOK ? $row->look?->breed_type : $row->pet?->breed_type)?->value;
        $pets = $items->petsOf($row)->take(self::MAX_ROWS)->map(fn (Pet $pet): string => '#'.$pet->id)->implode(', ');

        $animal = implode(' · ', array_filter([
            $breed !== null ? (string) config("breed_appearance.{$breed}.display_name", Str::headline($breed)) : null,
            $row->life_stage,
            $row->pet_look_id !== null ? 'look #'.$row->pet_look_id : null,
            $pets !== '' ? 'pet '.$pets : null,
        ]));

        return "**{$what}** ({$kind})".($animal !== '' ? "\n{$animal}" : '')
            ."\n".__('admin.item_media.discord.why', ['reason' => $this->reason($row)])
            ."\n[".__('admin.item_media.discord.open', ['id' => $row->id]).']('.ItemMediaResource::rowUrl((int) $row->id).')';
    }

    /** The check's own words; for a provider failure only its code (its text can hold a signed URL). */
    private function reason(ItemMedia $row): string
    {
        if ($row->error_reason !== AiCallFailure::QualityFailed->value) {
            return (string) ($row->error_reason ?? 'unknown');
        }
        $reason = preg_replace('/^Quality check failed[^:]*: (AI check: )?/', '', (string) $row->error) ?? '';

        return Str::limit(trim((string) preg_replace('#https?://\S+#', '', $reason)), 250);
    }
}
