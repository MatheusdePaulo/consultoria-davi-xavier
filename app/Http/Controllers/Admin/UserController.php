<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Enums\UserRole;
use App\Domain\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => User::query()->orderByDesc('is_active')->orderBy('name')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', ['user' => new User, 'roles' => UserRole::cases()]);
    }

    public function store(StoreUserRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'role', 'password']));

        $audit->record(AuditEvent::UserCreated, $user, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
        ]);

        return redirect()->route('admin.users.index')->with('status', "Usuário {$user->name} criado.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', ['user' => $user, 'roles' => UserRole::cases()]);
    }

    public function update(UpdateUserRequest $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $data = $request->safe()->only(['name', 'email', 'role', 'is_active']);

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $user->update($data);

        if ($user->wasChanged()) {
            $properties = $audit->changesOf($user);

            if ($user->wasChanged('password')) {
                $properties['password_reset'] = true;
            }

            $audit->record(AuditEvent::UserUpdated, $user, $properties);
        }

        return redirect()->route('admin.users.index')->with('status', "Usuário {$user->name} atualizado.");
    }
}
