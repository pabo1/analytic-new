<?php

namespace App\Livewire\Account;

use App\Actions\Fortify\UpdateUserPassword;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Аккаунт — Автозаказ iiko'])]
class Index extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $saved = false;

    // Отдельное поле пароля для блока резервных кодов - это осознанно вторая
    // проверка пароля (коды дают вход в обход TOTP), не переиспользуем
    // current_password из формы смены пароля выше.
    public string $recovery_password = '';

    /** @var array<int, string> */
    public array $recoveryCodes = [];

    public bool $recoveryCodesVisible = false;

    /**
     * Через уже готовый Fortify-экшен (Features::updatePasswords() в
     * config/fortify.php), не заново - те же правила валидации пароля,
     * что и везде в приложении.
     */
    public function updatePassword(UpdateUserPassword $action): void
    {
        $this->saved = false;

        try {
            $action->update(Auth::user(), [
                'current_password' => $this->current_password,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
            ]);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->saved = true;
    }

    /**
     * Показывает ДЕЙСТВУЮЩИЕ резервные коды (не создаёт новые) - для случая
     * "запиши/сфотографируй ещё раз, потерял листок". Требует пароль:
     * коды хранятся зашифрованными в БД именно для того, чтобы их нельзя
     * было просто прочитать открыв страницу настроек.
     */
    public function revealRecoveryCodes(): void
    {
        if (! $this->authorizeWithPassword()) {
            return;
        }

        $this->recoveryCodes = Auth::user()->fresh()->recoveryCodes();
        $this->recoveryCodesVisible = true;
    }

    /**
     * Инвалидирует старые коды и выпускает новый набор - на случай "листок
     * с кодами кто-то мог увидеть/сфотографировать".
     */
    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $action): void
    {
        if (! $this->authorizeWithPassword()) {
            return;
        }

        $action(Auth::user());

        $this->recoveryCodes = Auth::user()->fresh()->recoveryCodes();
        $this->recoveryCodesVisible = true;
    }

    public function hideRecoveryCodes(): void
    {
        $this->reset(['recoveryCodes', 'recoveryCodesVisible', 'recovery_password']);
    }

    private function authorizeWithPassword(): bool
    {
        if (! Hash::check($this->recovery_password, Auth::user()->password)) {
            $this->addError('recovery_password', 'Неверный пароль.');
            $this->recovery_password = '';

            return false;
        }

        $this->recovery_password = '';

        return true;
    }

    public function render(): View
    {
        return view('livewire.account.index');
    }
}
