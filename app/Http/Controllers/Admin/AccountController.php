<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * "Minha conta": cada usuário troca a própria senha.
 */
class AccountController extends Controller
{
    public function edit(): View
    {
        return view('admin.account.edit');
    }

    public function update(UpdatePasswordRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $user->update(['password' => $request->validated('password')]);
        $request->session()->regenerate();

        // Os outros aparelhos saem (auth.session). Neste, quem marcou "manter conectado" continua conectado.
        if ($request->hasCookie(Auth::guard('web')->getRecallerName())) {
            Auth::guard('web')->login($user, remember: true);
        }

        $audit->record(AuditEvent::PasswordChanged, $request->user());

        return redirect()->route('admin.account.edit')->with('status', 'Senha alterada.');
    }
}
