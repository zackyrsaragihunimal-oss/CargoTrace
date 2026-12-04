<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public const ROLES = ['admin', 'operator', 'customer'];

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('viewAny', User::class), 403, __('maritime.common.forbidden'));

        $query = User::query()
            ->withCount(['shipments', 'operatorShipments']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $sort = in_array($request->input('sort'), ['name', 'email', 'role', 'created_at'], true)
            ? $request->input('sort')
            : 'created_at';
        $direction = $request->input('dir') === 'asc' ? 'asc' : 'desc';

        return view('maritime.users.index', [
            'users' => $query->orderBy($sort, $direction)->paginate(15)->withQueryString(),
            'roles' => self::ROLES,
            'filters' => $request->only(['search', 'role', 'status', 'sort', 'dir']),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('create', User::class), 403, __('maritime.common.forbidden'));

        return view('maritime.users.create', [
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $request, AuditLogService $auditLogService): RedirectResponse
    {
        abort_unless($request->user()->can('create', User::class), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(self::ROLES)],
            'preferred_language' => ['required', Rule::in(['id', 'en'])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = new User([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'preferred_language' => $validated['preferred_language'],
            'password' => Hash::make($validated['password']),
        ]);

        $user->forceFill([
            'role' => $validated['role'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ])->save();

        $auditLogService->record($request, 'USER_CREATED', 'User', $user->id, null, [
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
        ]);

        return redirect()->route('admin.users.index')->with('success', __('maritime.users.created'));
    }

    public function edit(Request $request, User $user): View
    {
        abort_unless($request->user()->can('update', $user), 403, __('maritime.common.forbidden'));

        return view('maritime.users.edit', [
            'targetUser' => $user,
            'roles' => self::ROLES,
        ]);
    }

    public function update(Request $request, User $user, AuditLogService $auditLogService): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $user), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(self::ROLES)],
            'preferred_language' => ['required', Rule::in(['id', 'en'])],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $desiredActive = $request->has('is_active') ? $request->boolean('is_active') : (bool) $user->is_active;

        if ((int) $actor->id === (int) $user->id && (! $desiredActive || $validated['role'] !== 'admin')) {
            return back()->withErrors(['user' => __('maritime.users.cannot_self_deactivate')]);
        }

        if ($this->wouldEliminateLastActiveAdmin($user, $validated['role'], $desiredActive)) {
            return back()->withErrors(['user' => __('maritime.users.cannot_modify_last_admin')]);
        }

        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => (bool) $user->is_active,
        ];

        $user->fill([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'preferred_language' => $validated['preferred_language'],
        ]);

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            $user->tokens()->delete();
        }

        $user->forceFill([
            'role' => $validated['role'],
            'is_active' => $desiredActive,
        ])->save();

        $auditLogService->record($request, 'USER_UPDATED', 'User', $user->id, $old, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => (bool) $user->is_active,
        ]);

        return redirect()->route('admin.users.index')->with('success', __('maritime.users.updated'));
    }

    public function toggleActive(Request $request, User $user, AuditLogService $auditLogService): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $user), 403, __('maritime.common.forbidden'));

        if ((int) $actor->id === (int) $user->id) {
            return back()->withErrors(['user' => __('maritime.users.cannot_self_deactivate')]);
        }

        $newState = ! (bool) $user->is_active;

        if ($this->wouldEliminateLastActiveAdmin($user, $user->role, $newState)) {
            return back()->withErrors(['user' => __('maritime.users.cannot_modify_last_admin')]);
        }

        $oldState = (bool) $user->is_active;
        $user->forceFill(['is_active' => $newState])->save();

        if (! $newState) {
            $user->tokens()->delete();
        }

        $auditLogService->record($request, 'USER_STATUS_TOGGLED', 'User', $user->id, ['is_active' => $oldState], ['is_active' => $newState]);

        return redirect()->route('admin.users.index')->with('success', __('maritime.users.status_updated'));
    }

    public function destroy(Request $request, User $user, AuditLogService $auditLogService): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('delete', $user), 403, __('maritime.common.forbidden'));

        if ((int) $actor->id === (int) $user->id) {
            return back()->withErrors(['user' => __('maritime.users.cannot_self_deactivate')]);
        }

        if ($this->wouldEliminateLastActiveAdmin($user, $user->role, false)) {
            return back()->withErrors(['user' => __('maritime.users.cannot_modify_last_admin')]);
        }

        if ($user->shipments()->exists() || $user->operatorShipments()->exists() || $user->trackingEvents()->exists()) {
            return back()->withErrors(['user' => __('maritime.users.cannot_delete_with_relations')]);
        }

        $id = $user->id;
        $email = $user->email;
        $user->tokens()->delete();
        $user->delete();

        $auditLogService->record($request, 'USER_DELETED', 'User', $id, ['email' => $email], null);

        return redirect()->route('admin.users.index')->with('success', __('maritime.users.deleted'));
    }

    private function wouldEliminateLastActiveAdmin(User $target, string $nextRole, bool $nextActive): bool
    {
        if ($target->role !== 'admin' || ! $target->is_active) {
            return false;
        }

        if ($nextRole === 'admin' && $nextActive) {
            return false;
        }

        return User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $target->id)
            ->count() === 0;
    }
}
