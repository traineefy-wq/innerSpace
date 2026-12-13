<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Domain error rendered as { "error": message, "code": CODE } with the given HTTP status. */
class AppException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly string $errorCode = 'APP_ERROR',
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['error' => $this->getMessage(), 'code' => $this->errorCode], $this->status);
    }

    public function report(): bool
    {
        return false; // expected, user-facing errors
    }
}
