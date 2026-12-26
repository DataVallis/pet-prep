<?php

namespace App\Filament\Support;

use App\Enums\Species;
use App\Enums\UserRole;
use App\Filament\Resources\FamilyResource;
use App\Filament\Resources\PetResource;
use App\Filament\Resources\UserResource;
use App\Models\Family;
use App\Models\Pet;
use App\Models\User;
use App\Support\FamilyLocation;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Clickable chips between families, people and pets in /admin (David
 * 2026-12-07: »kir pet ma kirega userja … link da kr odpre«). Every text is
 * escaped; only our own admin URLs are emitted.
 */
final class AdminLinks
{
    private const CHIP = 'display:inline-flex;align-items:center;gap:.25rem;margin:.125rem .25rem .125rem 0;padding:.125rem .5rem;'
        .'border-radius:9999px;font-size:.8125rem;line-height:1.25rem;white-space:nowrap;text-decoration:none;';

    private const TONES = [
        'parent' => 'background:rgba(59,130,246,.15);color:rgb(96,165,250);',
        'child' => 'background:rgba(234,179,8,.15);color:rgb(234,179,8);',
        'pet' => 'background:rgba(16,185,129,.15);color:rgb(52,211,153);',
        'pet_off' => 'background:rgba(148,163,184,.15);color:rgb(148,163,184);',
        'family' => 'background:rgba(168,85,247,.15);color:rgb(192,132,252);',
    ];

    public static function chip(string $text, ?string $url, string $tone, ?string $title = null): string
    {
        $style = self::CHIP.(self::TONES[$tone] ?? self::TONES['family']);
        $attrs = 'style="'.$style.'"'.($title !== null ? ' title="'.e($title).'"' : '');

        return $url !== null
            ? '<a href="'.e($url).'" '.$attrs.'>'.e($text).'</a>'
            : '<span '.$attrs.'>'.e($text).'</span>';
    }

    public static function user(User $user): string
    {
        $isChild = $user->role === UserRole::Child;
        $icon = $isChild ? '🧒' : ($user->is_superadmin ? '🛡️' : '👤');

        return self::chip(
            $icon.' '.($user->name ?: '#'.$user->id),
            UserResource::getUrl('edit', ['record' => $user]),
            $isChild ? 'child' : 'parent',
            $user->email ?? ($isChild ? __('admin.families.child_profile') : null),
        );
    }

    public static function petLabel(Pet $pet): string
    {
        $icon = $pet->species === Species::Cat ? '🐱' : '🐶';
        $breed = $pet->breed_type !== null ? Str::headline($pet->breed_type->value) : null;
        $name = $pet->name ?: '#'.$pet->id;

        return $icon.' '.$name.($breed !== null ? ' · '.$breed : '');
    }

    public static function pet(Pet $pet): string
    {
        $state = match (true) {
            (bool) $pet->is_game_over => ' ✝',
            $pet->isInMemories() => ' ('.__('admin.families.in_memories').')',
            ! $pet->is_active => ' ('.__('admin.families.inactive').')',
            default => '',
        };

        return self::chip(
            self::petLabel($pet).$state,
            PetResource::getUrl('edit', ['record' => $pet]),
            $pet->is_active && ! $pet->is_game_over ? 'pet' : 'pet_off',
        );
    }

    public static function family(Family $family): string
    {
        $code = FamilyLocation::countryCode($family->timezone);
        $flag = FamilyLocation::flag($code);

        return self::chip(
            trim('🏠 #'.$family->id.' '.$flag),
            FamilyResource::getUrl('view', ['record' => $family]),
            'family',
            FamilyLocation::label($family->timezone),
        );
    }

    /**
     * @param  iterable<User|Pet|Family>  $models
     */
    public static function chips(iterable $models): HtmlString
    {
        $html = '';
        foreach ($models as $model) {
            $html .= match (true) {
                $model instanceof User => self::user($model),
                $model instanceof Pet => self::pet($model),
                $model instanceof Family => self::family($model),
            };
        }

        return new HtmlString($html !== ''
            ? '<div style="display:flex;flex-wrap:wrap;justify-content:flex-start;text-align:left;white-space:normal;width:100%;min-width:12rem;max-width:24rem">'.$html.'</div>'
            : '<span style="opacity:.5">—</span>');
    }
}
