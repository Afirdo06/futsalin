<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Pelanggaran aturan booking (jadwal bentrok, di luar jam buka, dan sebagainya).
 * Dirender langsung menjadi respons JSON dengan status yang sesuai.
 */
class BookingException extends Exception
{
    public function __construct(string $message, private readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
