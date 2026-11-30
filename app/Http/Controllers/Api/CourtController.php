<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class CourtController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request)
    {
        $query = Court::orderBy('name');
        // Pelanggan hanya melihat lapangan aktif; admin melihat semuanya.
        if (! $request->user()?->isAdmin()) {
            $query->where('is_active', true);
        }

        return CourtResource::collection($query->get());
    }

    public function show(Court $court): CourtResource
    {
        return new CourtResource($court);
    }

    public function availability(Request $request, Court $court): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();

        return response()->json([
            'court_id' => $court->id,
            'date' => $data['date'],
            'slots' => $this->bookings->availability($court, $date),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $court = Court::create($this->validated($request));

        return (new CourtResource($court))->response()->setStatusCode(201);
    }

    public function update(Request $request, Court $court): CourtResource
    {
        $court->update($this->validated($request, partial: true));

        return new CourtResource($court->fresh());
    }

    public function destroy(Court $court): Response|JsonResponse
    {
        // Lapangan yang punya riwayat booking tidak dihapus agar laporan tetap utuh; nonaktifkan saja.
        if ($court->bookings()->exists()) {
            return response()->json(['message' => 'Lapangan sudah punya riwayat booking. Nonaktifkan dengan is_active=false.'], 409);
        }
        $court->delete();

        return response()->noContent();
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_per_hour' => [$required, 'integer', 'min:1000', 'max:10000000'],
            'open_hour' => ['sometimes', 'integer', 'between:0,23'],
            'close_hour' => ['sometimes', 'integer', 'between:1,24', 'gt:open_hour'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
