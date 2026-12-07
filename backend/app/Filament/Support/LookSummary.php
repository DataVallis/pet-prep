<?php

namespace App\Filament\Support;

use App\Enums\LifeStage;
use App\Models\PetLook;
use App\Models\PetMedia;
use App\Services\Media\BreedColourCatalogue;
use App\Services\Media\MediaEntitlementService;
use App\Services\Media\PetMediaService;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Human summary of one shared look for /admin → Skupni videzi (David
 * 2026-12-07: »admin je ful nepregleden«): name, which life stages have the
 * basic or the full set, files still on their way or failed, AI spend.
 *
 * Basic set = reference image + the `basic` videos (idle, sleeping). Full set
 * = anything beyond that (more state videos, key images, transitions, poses,
 * school / game clips) — what a purchase adds to the look (FREE_PET_UPGRADE_SPEC §5.8).
 * Works on the look's `media` relation; the list page eager loads it.
 */
final class LookSummary
{
    public const SET_FULL = 'full';

    public const SET_BASIC = 'basic';

    public const SET_NONE = 'none';

    /** Pet-free trait keys shown for a pool look (what the look looks like). */
    private const TRAIT_KEYS = ['coat_color', 'coat_pattern', 'coat_length', 'markings', 'ear_carriage', 'build'];

    private const BADGE = 'display:inline-flex;align-items:center;gap:.25rem;margin:.125rem .25rem .125rem 0;padding:.125rem .5rem;'
        .'border-radius:9999px;font-size:.8125rem;line-height:1.25rem;white-space:nowrap;';

    private const TONES = [
        self::SET_FULL => 'background:rgba(16,185,129,.15);color:rgb(52,211,153);',
        self::SET_BASIC => 'background:rgba(59,130,246,.15);color:rgb(96,165,250);',
        'warn' => 'background:rgba(234,179,8,.15);color:rgb(234,179,8);',
        'danger' => 'background:rgba(239,68,68,.15);color:rgb(248,113,113);',
        'muted' => 'background:rgba(148,163,184,.15);color:rgb(148,163,184);',
    ];

    /** @return list<string> state values of the basic set (always with idle) */
    public static function basicStates(): array
    {
        return array_map(fn ($s): string => $s->value, MediaEntitlementService::statesOfTier(MediaEntitlementService::TIER_BASIC));
    }

    /** True when a stored file belongs to the full set only. */
    public static function isFullOnly(PetMedia $m): bool
    {
        if ($m->kind === PetMedia::KIND_IMAGE) {
            return false;
        }

        return $m->kind !== PetMedia::KIND_VIDEO || ! in_array((string) $m->state, self::basicStates(), true);
    }

    /** »Mešanček · videz št. 14« / »Stafordširski bulterier · Modro-bel«. */
    public static function title(PetLook $look): string
    {
        $breed = self::breedName($look);

        if ($look->colour_key === null) {
            return $breed.' · '.__('admin.looks.look_no', ['n' => $look->pool_index]);
        }

        return $breed.' · '.self::colourName($look);
    }

    public static function breedName(PetLook $look): string
    {
        $key = 'breeds.'.$look->breed_type->value;
        $name = __($key);

        return $name !== $key ? (string) $name : Str::headline($look->breed_type->value);
    }

    public static function colourName(PetLook $look): string
    {
        $colour = app(BreedColourCatalogue::class)->find($look->breed_type, $look->colour_key);
        if ($colour !== null) {
            return app()->getLocale() === 'sl' ? $colour['sl'] : $colour['en'];
        }

        return BreedColourCatalogue::isDerivedKey($look->colour_key)
            ? (string) ($look->traits()['coat_color'] ?? $look->colour_key)
            : Str::headline((string) $look->colour_key);
    }

    /** What a pool look looks like (its DNA traits); for a breed + colour look: its kind. */
    public static function description(PetLook $look): string
    {
        if ($look->colour_key !== null) {
            return __('admin.looks.kind_shared');
        }

        $traits = $look->traits();
        $parts = [];
        foreach (self::TRAIT_KEYS as $key) {
            $value = $traits[$key] ?? null;
            if (is_string($value) && $value !== '' && ! in_array($value, ['solid', 'no special markings'], true)) {
                $parts[] = $key === 'ear_carriage' ? $value.' ears' : $value;
            }
        }

        return $parts !== [] ? implode(' · ', $parts) : __('admin.looks.kind_pool');
    }

    /**
     * Per life stage (in game order) that has any file: the set and counts.
     *
     * @return array<string, array{label: string, set: string, ready: int, pending: int, failed: int, image: PetMedia|null}>
     */
    public static function stages(PetLook $look): array
    {
        /** @var Collection<int, PetMedia> $media */
        $media = $look->media;
        $species = $look->breed_type->species();
        $out = [];

        foreach (LifeStage::ordered() as $stage) {
            $rows = $media->where('life_stage', $stage->value);
            if ($rows->isEmpty()) {
                continue;
            }

            $ready = $rows->where('status', PetMedia::STATUS_READY);
            $image = $ready->first(fn (PetMedia $m): bool => $m->kind === PetMedia::KIND_IMAGE);
            $set = match (true) {
                $ready->contains(fn (PetMedia $m): bool => self::isFullOnly($m)) => self::SET_FULL,
                $image !== null => self::SET_BASIC,
                default => self::SET_NONE,
            };

            $out[$stage->value] = [
                'label' => $stage->label($species),
                'set' => $set,
                'ready' => $ready->count(),
                'pending' => $rows->whereIn('status', [PetMedia::STATUS_PENDING, PetMedia::STATUS_RUNNING])->count(),
                'failed' => $rows->where('status', PetMedia::STATUS_FAILED)->count(),
                'image' => $image,
            ];
        }

        return $out;
    }

    /** The newest stage's stored picture (list thumbnail). */
    public static function thumbnailUrl(PetLook $look): ?string
    {
        $image = null;
        foreach (self::stages($look) as $stage) {
            $image = $stage['image'] ?? $image;
        }

        return $image !== null && $image->isServable() ? app(PetMediaService::class)->signedUrl($image) : null;
    }

    /** Badges »Mladiček: poln nabor (74)« … for the list. */
    public static function stagesHtml(PetLook $look): HtmlString
    {
        $html = '';
        foreach (self::stages($look) as $stage) {
            $tone = $stage['set'] === self::SET_NONE ? 'muted' : $stage['set'];
            $html .= self::badge($stage['label'].': '.__('admin.looks.set_'.$stage['set']).' ('.$stage['ready'].')', $tone);
        }

        return new HtmlString($html !== '' ? '<div style="display:flex;flex-wrap:wrap">'.$html.'</div>' : self::badge(__('admin.looks.nothing_yet'), 'muted'));
    }

    /** »2 v pripravi«, »1 ni uspelo« — or null when nothing is open. */
    public static function problemsHtml(PetLook $look): ?HtmlString
    {
        $pending = 0;
        $failed = 0;
        foreach (self::stages($look) as $stage) {
            $pending += $stage['pending'];
            $failed += $stage['failed'];
        }

        $html = ($pending > 0 ? self::badge(__('admin.looks.pending_count', ['count' => $pending]), 'warn') : '')
            .($failed > 0 ? self::badge(__('admin.looks.failed_count', ['count' => $failed]), 'danger') : '');

        return $html !== '' ? new HtmlString('<div style="display:flex;flex-wrap:wrap">'.$html.'</div>') : null;
    }

    /** Per stage: picture, set badge and every file of that stage (view page). */
    public static function stagesDetailHtml(PetLook $look): HtmlString
    {
        $service = app(PetMediaService::class);
        $html = '';

        foreach (self::stages($look) as $value => $stage) {
            $rows = $look->media->where('life_stage', $value)->sortBy(fn (PetMedia $m): string => self::kindOrder($m->kind).'-'.$m->state);
            $tone = $stage['set'] === self::SET_NONE ? 'muted' : $stage['set'];
            $img = $stage['image'] !== null && $stage['image']->isServable()
                ? '<a href="'.e($service->signedUrl($stage['image'])).'" target="_blank" rel="noopener"><img src="'.e($service->signedUrl($stage['image'])).'" alt="" loading="lazy" style="width:160px;height:160px;object-fit:cover;border-radius:.75rem"></a>'
                : '<div style="width:160px;height:160px;border-radius:.75rem;background:rgba(148,163,184,.15)"></div>';

            $files = '';
            foreach ($rows as $m) {
                $label = self::fileLabel($m);
                $files .= match (true) {
                    $m->status === PetMedia::STATUS_READY && $m->isServable() => '<a href="'.e($service->signedUrl($m)).'" target="_blank" rel="noopener" style="'.self::BADGE.self::TONES[$tone].'text-decoration:none">'.e($label).'</a>',
                    $m->status === PetMedia::STATUS_FAILED => self::badge($label.' — '.__('admin.looks.file_failed').($m->error_reason ? ' ('.$m->error_reason.')' : ''), 'danger'),
                    $m->status === PetMedia::STATUS_READY => self::badge($label, 'muted'),
                    default => self::badge($label.' — '.__('admin.looks.file_pending'), 'warn'),
                };
            }

            $html .= '<div style="display:flex;gap:1rem;align-items:flex-start;padding:.75rem 0;border-top:1px solid rgba(148,163,184,.2)">'
                .$img
                .'<div style="flex:1;min-width:0"><div style="font-weight:600;margin-bottom:.25rem">'.e($stage['label']).' '
                .self::badge(__('admin.looks.set_'.$stage['set']).' · '.__('admin.looks.files_count', ['count' => $stage['ready']]), $tone).'</div>'
                .'<div style="display:flex;flex-wrap:wrap">'.$files.'</div></div></div>';
        }

        return new HtmlString($html !== '' ? $html : e(__('admin.looks.nothing_yet')));
    }

    /** »Slika«, »Video · sleeping«, »Ključna slika · hungry« … */
    public static function fileLabel(PetMedia $m): string
    {
        $kind = __('admin.looks.file_kind_'.$m->kind);

        return $m->kind === PetMedia::KIND_IMAGE || $m->state === null ? $kind : $kind.' · '.$m->state;
    }

    private static function kindOrder(string $kind): int
    {
        $i = array_search($kind, [PetMedia::KIND_IMAGE, PetMedia::KIND_VIDEO, PetMedia::KIND_KEYFRAME, PetMedia::KIND_TRANSITION, PetMedia::KIND_POSE, PetMedia::KIND_PHASE], true);

        return $i === false ? 9 : $i;
    }

    public static function badge(string $text, string $tone): string
    {
        return '<span style="'.self::BADGE.(self::TONES[$tone] ?? self::TONES['muted']).'">'.e($text).'</span>';
    }
}
