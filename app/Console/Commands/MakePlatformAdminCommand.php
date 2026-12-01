<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakePlatformAdminCommand extends Command
{
    protected $signature = 'platform:make-admin {email : Email of the user} {--revoke : Remove platform admin access}';

    protected $description = 'Grant or revoke platform administrator access for a user';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('User dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $granted = ! $this->option('revoke');

        $user->forceFill(['is_platform_admin' => $granted])->save();

        $this->info($granted
            ? "Akses platform admin diberikan ke {$user->email}."
            : "Akses platform admin dicabut dari {$user->email}.");

        return self::SUCCESS;
    }
}
