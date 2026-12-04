<?php

namespace App\Console\Commands;

use App\Modules\Identity\Actions\CreateInternalUserAction;
use App\Modules\Identity\Domain\Enums\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

final class CreateInternalUserCommand extends Command
{
    protected $signature = 'identity:create-internal-user
        {--name= : Nama lengkap akun internal}
        {--email= : Alamat email akun internal}
        {--role=admin : Peran internal (owner atau admin)}
        {--password= : Kata sandi akun internal}
        {--reason=CLI provisioning : Alasan pembuatan akun untuk audit log}';

    protected $description = 'Membuat akun internal (owner atau admin) oleh pihak berwenang beserta audit log';

    public function handle(CreateInternalUserAction $action): int
    {
        $nameOpt = $this->option('name');
        $emailOpt = $this->option('email');
        $roleOpt = $this->option('role');
        $passwordOpt = $this->option('password');
        $reasonOpt = $this->option('reason');

        $name = is_string($nameOpt) && trim($nameOpt) !== ''
            ? $nameOpt
            : (string) $this->ask('Nama lengkap');

        $email = is_string($emailOpt) && trim($emailOpt) !== ''
            ? $emailOpt
            : (string) $this->ask('Alamat email');

        $roleInput = is_string($roleOpt) && trim($roleOpt) !== ''
            ? strtolower(trim($roleOpt))
            : 'admin';

        $password = is_string($passwordOpt) && $passwordOpt !== ''
            ? $passwordOpt
            : (string) $this->secret('Kata sandi');

        $reason = is_string($reasonOpt) && trim($reasonOpt) !== ''
            ? trim($reasonOpt)
            : 'CLI provisioning';

        $passwordRule = app()->environment('local', 'testing')
            ? Password::default()
            : Password::min(12)->mixedCase()->letters()->numbers()->symbols();

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'role' => $roleInput,
                'password' => $password,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'role' => ['required', 'in:owner,admin'],
                'password' => ['required', 'string', 'min:8', Password::default(), $passwordRule],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = UserRole::from($roleInput);

        try {
            $user = $action->execute(
                name: $name,
                email: $email,
                password: $password,
                role: $role,
                actorId: null,
                actorRole: 'cli',
                reason: $reason,
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Akun internal [{$user->role->value}] berhasil dibuat untuk {$user->email} (ID: {$user->id}).");

        return self::SUCCESS;
    }
}
