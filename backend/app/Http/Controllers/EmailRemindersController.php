<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Auth\AuthEmailComposer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The opt-out page of the parents' service e-mails (M6-S20). Reached only through the signed link in
 * the e-mail; shows nothing about the account and answers the same when the account is gone.
 */
class EmailRemindersController extends Controller
{
    public function show(int $user, string $lang): Response
    {
        $parent = User::find($user);

        return $this->page($lang, $parent !== null && $parent->lifecycle_emails_off_at !== null);
    }

    public function update(Request $request, int $user, string $lang): Response
    {
        $on = $request->input('reminders') === 'on';
        $parent = User::find($user);
        if ($parent !== null && $parent->isParent() && ($parent->lifecycle_emails_off_at === null) !== $on) {
            $parent->forceFill(['lifecycle_emails_off_at' => $on ? null : now()])->save();
        }

        return $this->page($lang, ! $on);
    }

    private function page(string $lang, bool $off): Response
    {
        $locale = in_array($lang, AuthEmailComposer::LOCALES, true) ? $lang : 'en';

        return response()->view('emails.lifecycle.reminders', ['locale' => $locale, 'off' => $off])
            ->withHeaders(['X-Robots-Tag' => 'noindex', 'Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }
}
