<?php


namespace App\Traits;

trait ApiResponses
{

    protected function ok($message, $data = [])
    {
        return response()->json(
            $this->success($message, $data, 200)
        );
    }

    protected function success($message, $data = [], $statusCode = 200)
    {
        return response()->json([
            'data' => $data,
            'message' => $message,
            'status' => $statusCode,
        ], $statusCode);
    }
    protected function error($message, $statusCode)
    {
        return response()->json([
            'message' => $message,
            'status' => $statusCode,
        ], $statusCode);
    }

    public static function tooManyAttempts($retryAfter = 60)
    {
        return response()->json([
            'success' => false,
            'message' => 'You have made too many login attempts. Please wait before trying again.',
            'retry_after' => $retryAfter,
        ], 429);
    }
}
