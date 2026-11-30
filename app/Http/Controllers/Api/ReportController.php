<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /** Pendapatan dari booking berstatus paid pada rentang tanggal main (from dan to inklusif). */
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = Carbon::createFromFormat('Y-m-d', $data['from'])->startOfDay();
        $to = Carbon::createFromFormat('Y-m-d', $data['to'])->addDay()->startOfDay();

        $rows = Booking::query()
            ->join('courts', 'courts.id', '=', 'bookings.court_id')
            ->where('bookings.status', BookingStatus::Paid->value)
            ->where('bookings.starts_at', '>=', $from)
            ->where('bookings.starts_at', '<', $to)
            ->groupBy('courts.id', 'courts.name')
            ->orderByDesc(DB::raw('SUM(bookings.total_price)'))
            ->get([
                'courts.id as court_id',
                'courts.name as court',
                DB::raw('COUNT(*) as bookings'),
                DB::raw('SUM(bookings.total_price) as revenue'),
            ]);

        return response()->json([
            'from' => $data['from'],
            'to' => $data['to'],
            'total_bookings' => (int) $rows->sum('bookings'),
            'total_revenue' => (int) $rows->sum('revenue'),
            'per_court' => $rows->map(fn ($r) => [
                'court_id' => (int) $r->court_id,
                'court' => $r->court,
                'bookings' => (int) $r->bookings,
                'revenue' => (int) $r->revenue,
            ])->values(),
        ]);
    }
}
