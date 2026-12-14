<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DeveloperAuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class RevokeDeveloperRole extends Command
{
    protected $signature = 'dev:revoke {identifier : Email or username of the user}';

    protected $description = 'Revoke the Developer (sudo) role from a user by email or username';

    public function handle(DeveloperAuditService $audit): int
    {
        $identifier = trim((string) $this->argument('identifier'));
        $lower = Str::lower(ltrim($identifier, '@'));

        $user = User::whereRaw('LOWER(email) = ? OR LOWER(username) = ?', [$lower, $lower])->first();

        if ($user === null) {
            $this->error("User not found for '{$identifier}'.");

            return self::FAILURE;
        }

        if (! $user->isDeveloper()) {
            $this->info("{$user->name} (@{$user->username}) does not have the Developer role.");

            return self::SUCCESS;
        }

        $user->forceFill(['is_developer' => false])->save();

        $audit->log(
            null,
            'dev.revoke',
            'user',
            $user->id,
            "{$user->name} (@{$user->username})",
            null,
            ['via' => 'cli', 'email' => $user->email]
        );

        $this->info("Revoked Developer role from {$user->name} (@{$user->username}).");

        return self::SUCCESS;
    }
}
