<?php

namespace App\Console\Commands;

use App\AdminRole;
use App\Support\AdminInvitations;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class InviteAdminOwner extends Command
{
    protected $signature = 'grei:invite-owner {email : Email address for the first GREI owner}';

    protected $description = 'Send the first owner an expiring invitation without creating a default password';

    public function handle(AdminInvitations $invitations): int
    {
        try {
            $invitations->issue($this->argument('email'), AdminRole::Owner);
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->first());

            return self::FAILURE;
        }
        $this->info('Owner invitation sent. The recipient must accept it and enrol in two-factor authentication.');

        return self::SUCCESS;
    }
}
