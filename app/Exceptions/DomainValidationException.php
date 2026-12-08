<?php

namespace App\Exceptions;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DomainValidationException extends ValidationException
{
    public string $domainMessage;

    /**
     * Create a 422 domain validation exception that safely rolls back DB transactions
     * and renders its exact Arabic message through ApiResponseClass.
     *
     * @param  array<string, list<string>>|null  $errors
     */
    public static function withMessage(string $field, string $message, ?array $errors = null): self
    {
        $resolvedErrors = $errors ?? [$field => [$message]];

        $validator = Validator::make([], []);
        foreach ($resolvedErrors as $key => $messages) {
            foreach ($messages as $msg) {
                $validator->errors()->add($key, $msg);
            }
        }

        $instance = new self($validator);
        $instance->domainMessage = $message;

        return $instance;
    }
}
