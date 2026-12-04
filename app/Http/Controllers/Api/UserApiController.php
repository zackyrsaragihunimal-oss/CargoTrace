<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('viewAny', User::class), 403, __('maritime.common.forbidden'));

        $query = User::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->input('role'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = min(50, max(1, $request->integer('per_page', 15)));

        return response()->json($query->latest()->paginate($perPage)->withQueryString());
    }

    public function store(Request $request, AuditLogService $auditLogService): JsonResponse
    {
        abort_unless($request->user()->can('create', User::class), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['required', Rule::in(['admin', 'operator', 'customer'])],
            'preferred_language' => ['sometimes', Rule::in(['id', 'en'])],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = new User([
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'preferred_language' => $validated['preferred_language'] ?? 'id',
            'password' => Hash::make($validated['password']),
        ]);

        $user->forceFill([
            'role' => $validated['role'],
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ])->save();

        $auditLogService->record($request, 'USER_CREATED', 'User', $user->id, null, [
            'email' => $user->email,
            'role' => $user->role,
        ]);

        return response()->json(['message' => __('maritime.users.created'), 'data' => $user], 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        abort_unless($request->user()->can('view', $user), 403, __('maritime.common.forbidden'));

        return response()->json(['data' => $user]);
    }

    public function update(Request $request, User $user, AuditLogService $auditLogService): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $user), 403, __('maritime.common.forbidden'));

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:25'],
            'role' => ['sometimes', Rule::in(['admin', 'operator', 'customer'])],
            'preferred_language' => ['sometimes', Rule::in(['id', 'en'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $nextRole = $validated['role'] ?? $user->role;
        $nextActive = array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : (bool) $user->is_active;

        if ((int) $actor->id === (int) $user->id && (! $nextActive || $nextRole !== 'admin')) {
            return response()->json(['message' => __('maritime.users.cannot_self_deactivate')], 422);
        }

        if ($user->role === 'admin' && $user->is_active && ($nextRole !== 'admin' || ! $nextActive)) {
            $otherAdmins = User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $user->id)->count();
            if ($otherAdmins === 0) {
                return response()->json(['message' => __('maritime.users.cannot_modify_last_admin')], 422);
            }
        }

        $old = ['role' => $user->role, 'is_active' => (bool) $user->is_active];
        $user->fill(collect($validated)->only(['name', 'email', 'phone', 'preferred_language'])->all());
        $user->forceFill(['role' => $nextRole, 'is_active' => $nextActive])->save();

        if (! $nextActive) {
            $user->tokens()->delete();
        }

        $auditLogService->record($request, 'USER_UPDATED', 'User', $user->id, $old, ['role' => $user->role, 'is_active' => (bool) $user->is_active]);

        return response()->json(['message' => __('maritime.users.updated'), 'data' => $user]);
    }

    public function destroy(Request $request, User $user, AuditLogService $auditLogService): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('delete', $user), 403, __('maritime.common.forbidden'));

        if ($user->role === 'admin' && $user->is_active) {
            $otherAdmins = User::where('role', 'admin')->where('is_active', true)->where('id', '!=', $user->id)->count();
            if ($otherAdmins === 0) {
                return response()->json(['message' => __('maritime.users.cannot_modify_last_admin')], 422);
            }
        }

        if ($user->shipments()->exists() || $user->operatorShipments()->exists() || $user->trackingEvents()->exists()) {
            return response()->json(['message' => __('maritime.users.cannot_delete_with_relations')], 422);
        }

        $id = $user->id;
        $email = $user->email;
        $user->tokens()->delete();
        $user->delete();

        $auditLogService->record($request, 'USER_DELETED', 'User', $id, ['email' => $email], null);

        return response()->json(['message' => __('maritime.users.deleted')]);
    }
}
