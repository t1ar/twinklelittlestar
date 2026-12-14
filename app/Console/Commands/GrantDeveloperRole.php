<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DeveloperAuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GrantDeveloperRole extends Command
{
    protected $signature = 'dev:grant {identifier : Email or username of the user}';

    protected $description = 'Grant the Developer (sudo) role to a user by email or username';

    public function handle(DeveloperAuditService $audit): int
    {
        $identifier = trim((string) $this->argument('identifier'));
        $lower = Str::lower(ltrim($identifier, '@'));

        $user = User::whereRaw('LOWER(email) = ? OR LOWER(username) = ?', [$lower, $lower])->first();

        if ($user === null) {
            $this->error("User not found for '{$identifier}'.");

            return self::FAILURE;
        }

        if ($user->isSiteBanned()) {
            $this->error("Cannot grant Developer role to site-banned user '{$user->username}'. Unban them first.");

            return self::FAILURE;
        }

        if ($user->isDeveloper()) {
            $this->info("{$user->name} (@{$user->username}) already has the Developer role.");

            return self::SUCCESS;
        }

        $user->forceFill(['is_developer' => true])->save();

        $audit->log(
            null,
            'dev.grant',
            'user',
            $user->id,
            "{$user->name} (@{$user->username})",
            null,
            ['via' => 'cli', 'email' => $user->email]
        );

        $this->info("Granted Developer role to {$user->name} (@{$user->username}).");

        return self::SUCCESS;
    }
}
