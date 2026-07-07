<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Raised by the service layer when a business rule is violated
 * (illegal order transition, out-of-stock checkout, bidding on a closed
 * request, etc.). Rendered by the framework as a 422 JSON envelope that
 * matches docs/API_CONTRACT.md ({ "message": ..., "errors": {...} }).
 */
class DomainException extends RuntimeException
{
    /**
     * Field-scoped validation-style errors, mirroring Laravel's
     * ValidationException shape so mobile/web clients can treat both alike.
     *
     * @var array<string, array<int, string>>
     */
    protected array $errors = [];

    /**
     * @param  array<string, array<int, string>|string>  $errors
     */
    public function __construct(string $message = '', array $errors = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);

        foreach ($errors as $field => $messages) {
            $this->errors[$field] = is_array($messages) ? array_values($messages) : [$messages];
        }
    }

    /**
     * Convenience factory for a single-message domain error.
     */
    public static function make(string $message, array $errors = []): self
    {
        return new self($message, $errors);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Let Laravel render this exception directly as the API error envelope.
     */
    public function render(Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        return response()->json([
            'message' => $this->getMessage(),
            'errors' => $this->errors,
        ], 422);
    }
}
