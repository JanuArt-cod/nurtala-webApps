<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserAdminController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(): Response
    {
        $users = User::query()
            ->with('roles:id,slug,name')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => (bool) $user->is_active,
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'roles' => $user->roles->map(fn (Role $r): array => [
                    'id' => $r->id,
                    'slug' => $r->slug,
                    'name' => $r->name,
                ])->values(),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'current_user_id' => auth()->id(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Users/Form', [
            'mode' => 'create',
            'user_record' => null,
            'roles' => Role::query()->orderBy('name')->get(['id', 'slug', 'name', 'description']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'is_active' => ['boolean'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $roleIds = array_values(array_map('intval', $validated['role_ids']));

        DB::transaction(function () use ($request, $validated, $roleIds): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $user->roles()->sync($roleIds);

            $this->auditLogger->record(
                $request->user(),
                'user.created',
                'user',
                $user->id,
                null,
                [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role_ids' => $roleIds,
                    'is_active' => (bool) $user->is_active,
                ],
                $request,
            );
        });

        return redirect()->route('admin.users.index')->with('success', 'Pengguna admin berhasil ditambahkan.');
    }

    public function edit(User $user): Response
    {
        $user->load('roles:id,slug,name');

        return Inertia::render('Admin/Users/Form', [
            'mode' => 'edit',
            'user_record' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => (bool) $user->is_active,
                'role_ids' => $user->roles->pluck('id')->values(),
            ],
            'roles' => Role::query()->orderBy('name')->get(['id', 'slug', 'name', 'description']),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'is_active' => ['boolean'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $roleIds = array_values(array_map('intval', $validated['role_ids']));
        $isSelf = (int) $request->user()->id === (int) $user->id;
        $newIsActive = (bool) ($validated['is_active'] ?? true);

        if ($isSelf && ! $newIsActive) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($isSelf) {
            $superAdminRoleId = Role::query()->where('slug', 'super_admin')->value('id');
            if ($superAdminRoleId && $user->roles()->where('roles.id', $superAdminRoleId)->exists()) {
                if (! in_array((int) $superAdminRoleId, $roleIds, true)) {
                    return back()->with('error', 'Anda tidak dapat mencabut peran Super Admin dari akun Anda sendiri.');
                }
            }
        }

        DB::transaction(function () use ($request, $user, $validated, $newIsActive, $roleIds): void {
            $before = [
                'name' => $user->name,
                'email' => $user->email,
                'role_ids' => $user->roles()->pluck('roles.id')->map(fn ($id): int => (int) $id)->values()->all(),
                'is_active' => (bool) $user->is_active,
            ];

            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'is_active' => $newIsActive,
            ];

            $passwordChanged = ! empty($validated['password']);
            if ($passwordChanged) {
                $payload['password'] = Hash::make($validated['password']);
            }

            $user->update($payload);
            $user->roles()->sync($roleIds);

            $this->auditLogger->record(
                $request->user(),
                'user.updated',
                'user',
                $user->id,
                $before,
                [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role_ids' => $roleIds,
                    'is_active' => (bool) $user->is_active,
                    'password_changed' => $passwordChanged,
                ],
                $request,
            );
        });

        return redirect()->route('admin.users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        DB::transaction(function () use ($request, $user): void {
            $before = ['is_active' => (bool) $user->is_active];
            $user->update(['is_active' => ! (bool) $user->is_active]);

            $this->auditLogger->record(
                $request->user(),
                'user.status_toggled',
                'user',
                $user->id,
                $before,
                ['is_active' => (bool) $user->is_active],
                $request,
            );
        });

        $label = $user->refresh()->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->name} berhasil {$label}.");
    }
}
