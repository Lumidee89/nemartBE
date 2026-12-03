<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\Accounts\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function update(Request $request): UserResource
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'email' => ['sometimes', 'required', 'email', 'lowercase', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return new UserResource($user);
    }

    /** Permanently deletes the signed-in customer's account (Google Play requirement). */
    public function destroy(Request $request, AccountDeletionService $deletion): JsonResponse
    {
        $request->validate(['password' => ['required', 'current_password:sanctum']]);

        $deletion->delete($request->user()); // BusinessRuleException → 422 with a message

        return response()->json(['message' => 'Your account has been deleted.']);
    }
}
