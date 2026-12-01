<?php

namespace App\Modules\Branches\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Branches\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    /**
     * List branches with assigned user counts (Admin only).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Branch::withCount('users')->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('all')) {
            return response()->json(['data' => $query->get()]);
        }

        $perPage = min((int) $request->input('per_page', 20), 100);

        return response()->json($query->paginate($perPage));
    }

    /**
     * Create a new branch (Admin only).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:150'],
            'mpesa_shortcode_override_nullable' => ['nullable', 'string', 'max:20'],
        ]);

        $branch = Branch::create($validated);

        return response()->json([
            'message' => 'Branch created successfully.',
            'data' => $branch->loadCount('users'),
        ], 201);
    }

    /**
     * Update an existing branch (Admin only).
     */
    public function update(Request $request, Branch $branch): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:150'],
            'mpesa_shortcode_override_nullable' => ['nullable', 'string', 'max:20'],
        ]);

        $branch->update($validated);

        return response()->json([
            'message' => 'Branch updated successfully.',
            'data' => $branch->fresh()->loadCount('users'),
        ]);
    }

    /**
     * Soft-delete a branch if no active users are assigned (Admin only).
     */
    public function destroy(Branch $branch): JsonResponse
    {
        if ($branch->users()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a branch that still has assigned users. Reassign them first.',
            ], 422);
        }

        $branch->delete();

        return response()->json([
            'message' => 'Branch deleted successfully.',
        ]);
    }
}
