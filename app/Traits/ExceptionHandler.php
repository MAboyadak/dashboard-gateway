<?php

namespace App\Traits;

use App\Services\Graylog\Log;
use Exception;
use Illuminate\Validation\ValidationException;

trait ExceptionHandler
{
    public function handleGeneralException(Exception $exception, array $context = [])
    {
        $code = $exception->getCode() == 0 ? 500 : $exception->getCode();

        Log::error("General exception occured", array_merge([
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'code' => $code
        ], $context));

        return response()->json([
            'message' => $exception->getMessage()
        ], $code);
    }

    public function handleValidationException(ValidationException $exception)
    {
        return response()->json([
            'message' => $exception->getMessage(),
            'errors' => $exception->errors()
        ], 422);
    }
} 