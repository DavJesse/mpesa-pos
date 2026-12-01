<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Models\Role;
use App\Modules\Auth\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * List all staff/teller accounts (Admin only).
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['role', 'branch'])->latest();

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        if ($request->filled('role')) {
            $roleName = $request->input('role');
            $query->whereHas('role', function ($q) use ($roleName) {
                $q->where('name', $roleName);
            });
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $perPage = min((int) $request->input('per_page', 20), 100);

        return response()->json($query->paginate($perPage));
    }

    /**
     * Create a new user/teller account (Admin only).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['admin', 'manager', 'teller'])],
            'branch_id' => ['nullable', 'uuid', 'exists:branches,id'],
            'pos_pin' => ['nullable', 'digits_between:4,6'],
        ]);

        $role = Role::firstOrCreate(
            ['name' => $validated['role']],
            ['level' => $this->defaultRoleLevel($validated['role'])]
        );

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id' => $role->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'pos_pin' => !empty($validated['pos_pin']) ? Hash::make((string) $validated['pos_pin']) : null,
        ]);

        return response()->json([
            'message' => 'User created successfully.',
            'data' => $user->load(['role', 'branch']),
        ], 201);
    }

    /**
     * Update an existing user/teller account (Admin only).
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['sometimes', 'required', Rule::in(['admin', 'manager', 'teller'])],
            'branch_id' => ['nullable', 'uuid', 'exists:branches,id'],
            'pos_pin' => ['nullable', 'digits_between:4,6'],
        ]);

        $updates = [];

        if (array_key_exists('name', $validated)) {
            $updates['name'] = $validated['name'];
        }
        if (array_key_exists('email', $validated)) {
            $updates['email'] = $validated['email'];
        }
        if (array_key_exists('branch_id', $validated)) {
            $updates['branch_id'] = $validated['branch_id'];
        }
        if (!empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }
        if (array_key_exists('pos_pin', $validated)) {
            $updates['pos_pin'] = !empty($validated['pos_pin'])
                ? Hash::make((string) $validated['pos_pin'])
                : null;
        }
        if (!empty($validated['role'])) {
            $role = Role::firstOrCreate(
                ['name' => $validated['role']],
                ['level' => $this->defaultRoleLevel($validated['role'])]
            );
            $updates['role_id'] = $role->id;
        }

        $user->update($updates);

        return response()->json([
            'message' => 'User updated successfully.',
            'data' => $user->fresh(['role', 'branch']),
        ]);
    }

    /**
     * Delete a user account (Admin only). Blocks self-deletion.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ((string) $request->user()->id === (string) $user->id) {
            return response()->json([
                'message' => 'You cannot delete your own account.',
            ], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully.',
        ]);
    }

    private function defaultRoleLevel(string $roleName): int
    {
        return match ($roleName) {
            'admin' => 100,
            'manager' => 50,
            default => 10,
        };
    }
}
