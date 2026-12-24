<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\KlaviyoProfile;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Security review 2026-12-19 (open since the QA round of 2026-12-06): a new password set
     * here signs the account out everywhere — every app / website token is deleted and the
     * remember token cleared — exactly like the forgotten-password flow (PasswordResetService).
     * Otherwise a stolen phone or token keeps working after the admin reset the password.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $newPassword = filled($data['password'] ?? null);

        return DB::transaction(function () use ($record, $data, $newPassword): Model {
            $record = parent::handleRecordUpdate($record, $data);
            if ($newPassword && $record instanceof User) {
                $record->forceFill(['remember_token' => null])->save();
                $revoked = $record->tokens()->delete();
                Log::info('Admin set a new password: account signed out everywhere', ['user_id' => $record->id, 'tokens_revoked' => $revoked]);
            }

            return $record;
        });
    }

    /**
     * No plain user delete (M2-08) — it would bypass AccountDeletionService
     * (cascades through deprecated mirrors, orphaned media files). A family is
     * deleted as a whole with "Delete family" (superadmin; families with a
     * superadmin member can't be deleted here).
     */
    protected function getHeaderActions(): array
    {
        return [
            // M6-S19: a parent objected to their data in Klaviyo (privacy policy, point 6).
            Actions\Action::make('stopKlaviyo')
                ->label(__('admin.klaviyo_stop.label'))
                ->icon('heroicon-o-no-symbol')
                ->color('gray')
                ->visible(fn (User $record): bool => (bool) auth()->user()?->is_superadmin && $record->isParent() && filled($record->email)
                    && $record->klaviyo_opted_out_at === null)
                ->requiresConfirmation()
                ->modalDescription(__('admin.klaviyo_stop.description'))
                ->action(function (User $record): void {
                    KlaviyoProfile::exclude($record->email);
                    $record->refresh();
                }),
            Actions\Action::make('deleteFamily')
                ->label('Delete family')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->visible(fn (User $record): bool => UserResource::deletableFamilyOf($record) !== null)
                ->requiresConfirmation()
                ->modalHeading('Delete the whole family?')
                ->modalDescription(fn (User $record): string => UserResource::deleteFamilyDescription($record))
                ->modalSubmitActionLabel('Delete family permanently')
                ->action(function (User $record): void {
                    UserResource::runDeleteFamily($record);
                    $this->redirect(UserResource::getUrl('index'));
                }),
        ];
    }
}
