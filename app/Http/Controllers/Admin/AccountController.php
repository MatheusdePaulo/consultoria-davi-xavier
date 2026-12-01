<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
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
        $request->user()->update(['password' => $request->validated('password')]);
        $request->session()->regenerate();

        $audit->record(AuditEvent::PasswordChanged, $request->user());

        return redirect()->route('admin.account.edit')->with('status', 'Senha alterada.');
    }
}
