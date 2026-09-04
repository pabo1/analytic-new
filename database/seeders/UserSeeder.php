<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Единственный admin-аккаунт (без публичной регистрации, см. config/fortify.php).
 * Пароль генерируется и печатается только при первом запуске - если
 * пользователь уже есть, ничего не делает и не печатает (безопасно
 * перезапускать вместе с остальными сидерами).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $email = 'danil.khan@redbutton.uz';

        if (User::where('email', $email)->exists()) {
            $this->command?->warn("Пользователь {$email} уже существует, пропускаю.");

            return;
        }

        $password = Str::password(20);

        User::create([
            'name' => 'Danil Khan',
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $this->command?->warn('=================================================================');
        $this->command?->warn("  Логин:  {$email}");
        $this->command?->warn("  Пароль: {$password}");
        $this->command?->warn('  Сохраните пароль сейчас - второй раз он нигде не показывается.');
        $this->command?->warn('  TOTP настроите сами при первом входе (обязательный шаг).');
        $this->command?->warn('=================================================================');
    }
}
