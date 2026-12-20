<?php

namespace App\Classes;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApiResponseClass
{
    /**
     * Roll back the active database transaction and throw a standardized JSON error response.
     */
    public static function rollback(Throwable $e, string $message = 'حدث خطأ أثناء تنفيذ العملية، يرجى المحاولة لاحقاً.'): never
    {
        DB::rollBack();
        self::throw($e, $message);
    }

    /**
     * Log the exception and throw an HTTP 500 standardized JSON error response.
     */
    public static function throw(Throwable $e, string $message = 'حدث خطأ غير متوقع، يرجى المحاولة لاحقاً.'): never
    {
        Log::error($e->getMessage(), [
            'exception' => $e::class,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        throw new HttpResponseException(
            self::sendError($message, [], 500)
        );
    }

    /**
     * Return a standardized JSON success response.
     *
     * @param  array<string, mixed>|null  $meta
     */
    public static function sendResponse(mixed $result, string $message = '', int $code = 200, ?array $meta = null): JsonResponse
    {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $result,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $code);
    }

    /**
     * Return a standardized JSON error response.
     */
    public static function sendError(string $message, mixed $error = [], int $code = 404): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if (! empty($error)) {
            $response['errors'] = $error;
        }

        return response()->json($response, $code);
    }

    /**
     * Return a standardized JSON validation error response (HTTP 422).
     */
    public static function sendValidationError(string $Message, mixed $errors = [], int $code = 422): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $Message,
            'errors' => $errors,
        ], $code);
    }
}
