<?php

namespace App\Livewire\Account;

use App\Actions\Fortify\UpdateUserPassword;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Аккаунт — Автозаказ iiko'])]
class Index extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $saved = false;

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

    public function render(): View
    {
        return view('livewire.account.index');
    }
}
