<?php

namespace App\Services\AdminMcp\Tools;

use App\Models\User;
use App\Services\AdminMcp\ToolFailure;

/** One user by id or a parent's e-mail. */
class FindUserTool extends BaseTool
{
    public function name(): string
    {
        return 'find_user';
    }

    public function title(): string
    {
        return 'Find user';
    }

    public function description(): string
    {
        return 'One user by id or by a parent\'s e-mail: role, created, last app use, family id; for a parent also e-mail verification, linked sign-in providers and time zone. Names and e-mails are never returned (open admin_url for contact details); a child\'s e-mail cannot be looked up.';
    }

    public function inputSchema(): array
    {
        return self::schema([
            'id' => ['type' => 'integer', 'description' => 'User id'],
            'email' => ['type' => 'string', 'description' => 'A parent\'s e-mail (exact)'],
        ]);
    }

    public function rules(): array
    {
        return [
            'id' => ['required_without:email', 'integer', 'min:1'],
            'email' => ['required_without:id', 'string', 'max:254'],
        ];
    }

    public function handle(array $args): array
    {
        $user = isset($args['id'])
            ? User::query()->find((int) $args['id'])
            : User::findByEmail((string) $args['email']);

        if ($user === null || (isset($args['email']) && ! isset($args['id']) && $user->isChild())) {
            throw new ToolFailure('No such user.');
        }

        $membership = $user->familyMembership()->first();

        return UserFacts::of($user) + [
            'family_id' => $membership?->getAttribute('family_id'),
            'family_role' => Facts::value($membership?->getAttribute('role')),
        ];
    }
}
