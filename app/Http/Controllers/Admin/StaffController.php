<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Staff accounts and role assignment (users.manage). */
class StaffController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $this->authorize('users.manage');

        return Inertia::render('admin/staff', [
            'staff' => User::query()->where('is_staff', true)->with('roles:id,name,label')->orderBy('name')->get()
                ->map(fn (User $u) => [
                    ...$u->only(['id', 'name', 'email', 'phone', 'is_active']),
                    'roles' => $u->roles->pluck('name'),
                    'last_login' => $u->last_login_at?->diffForHumans(),
                ]),
            'roles' => Role::query()->with('permissions:id,name')->orderBy('label')->get()
                ->map(fn (Role $r) => ['value' => $r->name, 'label' => $r->label, 'description' => $r->description, 'permissions' => $r->permissions->pluck('name')]),
            'me' => request()->user()->id,
        ]);
    }

    /** Creates the account and emails a password-setup link (no shared passwords). */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('users.manage');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'lowercase', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['exists:roles,name'],
        ]);

        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => Str::password(32)]);
        $user->forceFill(['is_staff' => true, 'is_active' => true, 'email_verified_at' => now()])->save();
        $this->syncRoles($user, $data['roles']);
        Password::sendResetLink(['email' => $user->email]);

        $this->audit->log('staff.created', $user, new: ['email' => $user->email, 'roles' => $data['roles']]);

        return back()->with('success', "Staff account created. A password-setup link was emailed to {$user->email}.");
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $this->authorize('users.manage');
        abort_unless($staff->is_staff, 404);

        $data = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['exists:roles,name'],
            'is_active' => ['boolean'],
        ]);

        // Prevent locking everyone out: you can't remove your own super-admin role or deactivate yourself.
        if ($staff->id === $request->user()->id && (! ($data['is_active'] ?? true) || ($staff->hasRole('super_admin') && ! in_array('super_admin', $data['roles'], true)))) {
            return back()->with('error', 'You cannot deactivate yourself or remove your own Super Administrator role.');
        }

        $before = ['roles' => $staff->roles->pluck('name')->all(), 'is_active' => $staff->is_active];
        $this->syncRoles($staff, $data['roles']);
        if (array_key_exists('is_active', $data)) {
            $staff->forceFill(['is_active' => $data['is_active']])->save();
            if (! $data['is_active']) {
                $staff->tokens()->delete();
            }
        }

        $this->audit->log('staff.updated', $staff, $before, ['roles' => $data['roles'], 'is_active' => $staff->is_active]);

        return back()->with('success', 'Staff access updated.');
    }

    private function syncRoles(User $user, array $roleNames): void
    {
        $ids = Role::query()->whereIn('name', $roleNames)->pluck('id');
        $user->roles()->syncWithPivotValues($ids, ['assigned_at' => now()]);
        $user->flushPermissionCache();
    }
}
