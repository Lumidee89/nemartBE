<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Thrown when a domain rule blocks an action (e.g. publishing an unapproved
 * controlled product). Rendered as 422 for API and a flash error for web.
 */
class BusinessRuleException extends RuntimeException
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage(), 'code' => 'business_rule_violation'], 422);
        }

        return back()->with('error', $this->getMessage());
    }
}
