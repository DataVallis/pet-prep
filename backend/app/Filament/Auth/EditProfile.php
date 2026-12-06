<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Pages\Auth\EditProfile as BaseEditProfile;
use Illuminate\Validation\Rules\Password;

/**
 * The superadmin's own profile page (/admin/profile, security fix 2026-12-05).
 *
 * Security review 2026-12-06: Filament's page changes the e-mail or the password
 * without the current password, so a hijacked admin session (that already passed
 * 2FA) could take the account over for good. Here a new password or e-mail needs
 * the current password, and a new password needs 12+ characters (as in
 * UserResource). Lives outside app/Filament/Pages so page discovery skips it.
 */
class EditProfile extends BaseEditProfile
{
    /**
     * @return array<int | string, string | Form>
     */
    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getNameFormComponent(),
                        $this->getEmailFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                        $this->getCurrentPasswordFormComponent(),
                    ])
                    ->operation('edit')
                    ->model($this->getUser())
                    ->statePath('data')
                    ->inlineLabel(! static::isSimple()),
            ),
        ];
    }

    protected function getPasswordFormComponent(): Component
    {
        /** @var TextInput $field */
        $field = parent::getPasswordFormComponent();

        return $field->rule(Password::min(12));
    }

    protected function getCurrentPasswordFormComponent(): Component
    {
        return TextInput::make('currentPassword')
            ->label('Current password')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->helperText('Needed to change the e-mail or the password.')
            ->required(fn (Get $get): bool => $this->changesCredentials($get))
            ->rule('current_password:web')
            ->dehydrated(false);
    }

    public function save(): void
    {
        parent::save();

        $this->data['currentPassword'] = null;
    }

    private function changesCredentials(Get $get): bool
    {
        $user = $this->getUser();
        $current = $user instanceof User ? User::normalizeEmail((string) $user->email) : '';

        return filled($get('password')) || User::normalizeEmail((string) $get('email')) !== $current;
    }
}
