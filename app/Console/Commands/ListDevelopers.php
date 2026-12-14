<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ListDevelopers extends Command
{
    protected $signature = 'dev:list';

    protected $description = 'List all users with the Developer (sudo) role';

    public function handle(): int
    {
        $developers = User::where('is_developer', true)
            ->orderBy('id')
            ->get(['id', 'name', 'username', 'email']);

        if ($developers->isEmpty()) {
            $this->info('No developers assigned.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Username', 'Email'],
            $developers->map(fn (User $user) => [
                $user->id,
                $user->name,
                '@'.$user->username,
                $user->email,
            ])->all()
        );

        return self::SUCCESS;
    }
}
