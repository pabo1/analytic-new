<?php

namespace App\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Обязательная (не опциональная) настройка TOTP сразу после первого входа по
 * паролю - EnsureTwoFactorIsEnabled не пускает дальше, пока не подтверждено.
 */
#[Layout('layouts.guest', ['title' => 'Настройка двухфакторной аутентификации'])]
class TwoFactorSetup extends Component
{
    public string $code = '';

    public bool $confirmed = false;

    /** @var array<int, string> */
    public array $recoveryCodes = [];

    public function mount(EnableTwoFactorAuthentication $enable): void
    {
        $user = Auth::user();

        if ($user->two_factor_confirmed_at) {
            $this->redirect(route('dashboard'), navigate: true);

            return;
        }

        // Идемпотентно: если секрет уже сгенерирован (например, обновили
        // страницу до подтверждения), новый не создаётся - action сам это учитывает.
        $enable($user);
        $user->refresh();
    }

    public function confirm(ConfirmTwoFactorAuthentication $confirmAction): void
    {
        $this->validate(['code' => ['required', 'string']]);

        try {
            $confirmAction(Auth::user(), $this->code);
        } catch (ValidationException) {
            $this->addError('code', 'Неверный код. Проверьте время на телефоне и попробуйте снова.');

            return;
        }

        $this->confirmed = true;
        $this->recoveryCodes = Auth::user()->fresh()->recoveryCodes();
    }

    public function finish(): void
    {
        $this->redirect(route('dashboard'), navigate: true);
    }
}
