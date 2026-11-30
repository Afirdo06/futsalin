<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Court;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request)
    {
        $request->validate(['status' => ['nullable', Rule::enum(BookingStatus::class)]]);
        $user = $request->user();

        $query = Booking::with(['court', 'user'])->orderByDesc('starts_at');
        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return BookingResource::collection($query->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'starts_at' => ['required', 'date_format:Y-m-d H:i'],
            'hours' => ['required', 'integer', 'min:'.BookingService::MIN_HOURS, 'max:'.BookingService::MAX_HOURS],
        ]);

        $booking = $this->bookings->create(
            $request->user(),
            Court::findOrFail($data['court_id']),
            Carbon::createFromFormat('Y-m-d H:i', $data['starts_at']),
            $data['hours'],
        );

        return (new BookingResource($booking->load('court', 'user')))->response()->setStatusCode(201);
    }

    public function show(Request $request, Booking $booking): BookingResource
    {
        return new BookingResource($this->owned($request, $booking)->load('court', 'user'));
    }

    public function pay(Request $request, Booking $booking): BookingResource
    {
        $booking = $this->bookings->pay($this->owned($request, $booking));

        return new BookingResource($booking->load('court', 'user'));
    }

    public function cancel(Request $request, Booking $booking): BookingResource
    {
        $booking = $this->bookings->cancel($this->owned($request, $booking), $request->user());

        return new BookingResource($booking->load('court', 'user'));
    }

    /** Booking milik orang lain berpura-pura tidak ada (404), bukan 403, agar ID tidak bisa ditebak. */
    private function owned(Request $request, Booking $booking): Booking
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $booking->user_id === $user->id, 404);

        return $booking;
    }
}
