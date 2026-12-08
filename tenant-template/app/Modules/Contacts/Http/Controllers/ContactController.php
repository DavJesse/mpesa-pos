<?php

namespace App\Modules\Contacts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Contacts\Models\Contact;
use App\Modules\Mpesa\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactController extends Controller
{
    /**
     * List or search contacts (supports ?limit= for POS phone autocomplete).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Contact::latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $normalizedSearch = $this->normalizeSearchDigits($search);

            $query->where(function ($q) use ($search, $normalizedSearch) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");

                if ($normalizedSearch !== '' && $normalizedSearch !== $search) {
                    $q->orWhere('phone_number', 'like', "%{$normalizedSearch}%");
                }
            });
        }

        if ($request->filled('limit')) {
            $limit = min((int) $request->input('limit'), 50);
            return response()->json(['data' => $query->limit($limit)->get()]);
        }

        $query->withCount([
            'transactions as payments_count' => function ($q) {
                $q->where('status', 'success');
            },
        ])->withSum([
            'transactions as total_spent' => function ($q) {
                $q->where('status', 'success');
            },
        ], 'amount');

        $perPage = min((int) $request->input('per_page', 20), 100);

        return response()->json($query->paginate($perPage));
    }

    /**
     * Create a new contact with Kenyan phone normalization.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone_number' => ['required', 'string', 'max:20'],
        ]);

        $normalizedPhone = $this->normalizeOrFail($validated['phone_number']);
        if ($normalizedPhone instanceof JsonResponse) {
            return $normalizedPhone;
        }

        if (Contact::where('phone_number', $normalizedPhone)->exists()) {
            return response()->json([
                'message' => 'A contact with this phone number already exists.',
                'errors' => ['phone_number' => ['The phone number has already been taken.']],
            ], 422);
        }

        $contact = Contact::create([
            'name' => $validated['name'],
            'phone_number' => $normalizedPhone,
        ]);

        return response()->json([
            'message' => 'Contact created successfully.',
            'data' => $contact,
        ], 201);
    }

    /**
     * Update an existing contact.
     */
    public function update(Request $request, Contact $contact): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'phone_number' => ['sometimes', 'required', 'string', 'max:20'],
        ]);

        $updates = [];

        if (array_key_exists('name', $validated)) {
            $updates['name'] = $validated['name'];
        }

        if (array_key_exists('phone_number', $validated)) {
            $normalizedPhone = $this->normalizeOrFail($validated['phone_number']);
            if ($normalizedPhone instanceof JsonResponse) {
                return $normalizedPhone;
            }

            $duplicate = Contact::where('phone_number', $normalizedPhone)
                ->where('id', '!=', $contact->id)
                ->exists();

            if ($duplicate) {
                return response()->json([
                    'message' => 'A contact with this phone number already exists.',
                    'errors' => ['phone_number' => ['The phone number has already been taken.']],
                ], 422);
            }

            $updates['phone_number'] = $normalizedPhone;
        }

        $contact->update($updates);

        return response()->json([
            'message' => 'Contact updated successfully.',
            'data' => $contact->fresh(),
        ]);
    }

    /**
     * Soft-delete a contact.
     */
    public function destroy(Contact $contact): JsonResponse
    {
        $contact->delete();

        return response()->json([
            'message' => 'Contact deleted successfully.',
        ]);
    }

    /**
     * Normalize a Kenyan phone number or return a 422 JsonResponse on invalid format.
     *
     * @return string|JsonResponse
     */
    private function normalizeOrFail(string $phone)
    {
        try {
            return MpesaService::normalizePhoneNumber($phone);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['phone_number' => [$e->getMessage()]],
            ], 422);
        }
    }

    /**
     * Convert partial or local Kenyan phone queries (e.g. 0712 345, +254712) into 254... digits.
     */
    private function normalizeSearchDigits(string $search): string
    {
        $digits = preg_replace('/\D+/', '', $search);
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '07') || str_starts_with($digits, '01')) {
            return '254' . substr($digits, 1);
        }

        if ((str_starts_with($digits, '7') || str_starts_with($digits, '1')) && strlen($digits) <= 9) {
            return '254' . $digits;
        }

        return $digits;
    }
}
