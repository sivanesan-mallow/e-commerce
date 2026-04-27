<?php

use App\Http\Responses\APIResponse;

if (!function_exists('api_success')) {
    function api_success(
        mixed $data = null,
        string $message = 'Success',
        int $status = 200
    ): APIResponse {
        return APIResponse::success($data, $message, $status);
    }
}

if (!function_exists('api_error')) {
    function api_error(
        string $message,
        int $status = 400,
        mixed $errors = null,
        ?string $errorCode = null
    ): APIResponse {
        return APIResponse::error($message, $status, $errors, $errorCode);
    }
}