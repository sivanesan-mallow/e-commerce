<?php
namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

class APIResponse extends JsonResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Success',
        int $status = 200
    ): static {
        return new static([
            'status'  => 'success',
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    public static function error(
        string $message,
        int $status = 400,
        mixed $errors = null,
        ?string $errorCode = null
    ): static {
        return new static(array_filter([
            'status'     => 'error',
            'message'    => $message,
            'error_code' => $errorCode,
            'errors'     => $errors,
        ]), $status);
    }
}