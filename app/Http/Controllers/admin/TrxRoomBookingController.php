<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrxRoomBooking;
use App\Models\TrxRoomBookingLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class TrxRoomBookingController extends Controller
{
    public function index()
    {
        $now = now();

        $twoMonthsAgo = now()->subMonths(2);

        $bookinglist = \App\Models\TrxRoomBooking::where('TrxDate', '>=', $twoMonthsAgo)
            ->orderByRaw(
                "CASE WHEN TimeIn >= ? THEN 0 ELSE 1 END, TimeIn DESC",
                [$now]
            )->get();

        $rooms = \App\Models\Room::all();
        return view('admin.rooms.booking', compact('bookinglist', 'rooms'));
    }

    public function store(Request $request)
    {
        // Generate TrxId otomatis
        $trxId = 'TRX-' . str_replace(['-', ' ', ':', '.'], '', now()->format('Y-m-d H:i:s.u'));

        // Gabungkan TrxId ke request
        $request->merge(['TrxId' => $trxId]);

        $validated = $request->validate([
            'TrxId' => 'required',
            'RoomId' => 'required',
            'GuestId' => 'nullable',
            'GuestName' => 'required',
            'ReservationWith' => 'required',
            'TimeIn' => 'required',
            'Notes' => 'nullable',
            'BookPack' => 'nullable',
            'IsCheckedIn' => 'nullable',
        ]);

        TrxRoomBooking::create($validated);
        $this->broadcastBlinkingRooms();
        return redirect()->route('admin.rooms.booking')->with('success', 'Booking List added!');
    }

    public function edit($TrxId)
    {
        $booking = TrxRoomBooking::where('TrxId', $TrxId)->firstOrFail();
        return response()->json($booking);
    }

    public function update(Request $request, $TrxId)
    {
        $validated = $request->validate([
            'RoomId' => 'required',
            'GuestName' => 'required',
            'ReservationWith' => 'required',
            'TimeIn' => 'required',
            'Notes' => 'nullable',
            'BookPack' => 'nullable',
            'IsCheckedIn' => 'nullable',
        ]);
        TrxRoomBooking::where('TrxId', $TrxId)->update($validated);
        $this->broadcastBlinkingRooms();
        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, $TrxId)
    {
        $reason = $request->input('Reason');
        if (!$reason) {
            return response()->json(['success' => false, 'message' => 'Reason is required'], 422);
        }

        $booking = TrxRoomBooking::where('TrxId', $TrxId)->first();
        if ($booking) {
            // Simpan ke log
            TrxRoomBookingLog::create([
                'TrxId' => $booking->TrxId,
                'TrxDate' => $booking->TrxDate,
                'TrxTime' => $booking->TrxTime,
                'RoomId' => $booking->RoomId,
                'GuestId' => $booking->GuestId,
                'GuestName' => $booking->GuestName,
                'ReservationWith' => $booking->ReservationWith,
                'TimeIn' => $booking->TimeIn,
                'Reason' => $reason,
            ]);
            $booking->delete();
            $this->broadcastBlinkingRooms();
            return response()->json(['success' => true]);
        }
        return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
    }

    public function print(Request $request)
    {
        $mode = $request->mode;
        $query = \App\Models\TrxRoomBooking::query();
        $info = '';

        if ($mode === 'range') {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
            ]);

            // Tambahkan waktu awal dan akhir hari
            $start = \Carbon\Carbon::parse($request->start_date)->startOfDay(); // 00:00:00
            $end = \Carbon\Carbon::parse($request->end_date)->endOfDay();       // 23:59:59

            $query->whereBetween('TimeIn', [$start, $end]);

            $info = "Report data from <strong>{$start->format('d M Y')}</strong> to <strong>{$end->format('d M Y')}</strong>";
        } elseif ($mode === 'monthly') {
            $request->validate([
                'month' => 'required|numeric|min:1|max:12',
                'year' => 'required|numeric',
            ]);
            $query->whereYear('TimeIn', $request->year)
                ->whereMonth('TimeIn', $request->month);

            $monthName = \Carbon\Carbon::create()->month($request->month)->format('F');
            $info = "Report data for the month of <strong>{$monthName}</strong>, <strong>{$request->year}</strong>";
        }

        $bookinglist = $query->orderBy('TrxDate')->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.rooms.print-booking', [
            'bookinglist' => $bookinglist,
            'info' => $info,
        ])->setPaper('A4', 'portrait'); // <-- gunakan portrait di sini

        return $pdf->stream('booking-report.pdf');
    }
    protected function broadcastBlinkingRooms()
    {
        $rooms = \App\Models\Room::all();
        // Ambil hanya booking yang belum check-in
        $upcomingBookings = \App\Models\TrxRoomBooking::where('IsCheckedIn', 0)
            ->orderBy('TimeIn')
            ->get()
            ->groupBy('RoomId');

        $blinkingRoomIds = [];
        foreach ($rooms as $room) {
            $nextBooking = $upcomingBookings[$room->roomId][0] ?? null;
            $isBlinking = false;
            if ($nextBooking) {
                $timeIn = $nextBooking->TimeIn ? \Carbon\Carbon::parse($nextBooking->TimeIn) : null;
                $now = now();
                $isExpiredUncheckin = ($nextBooking->IsCheckedIn == 0) &&
                    $timeIn &&
                    $timeIn->copy()->addHours(3)->lt($now);

                if (
                    ($nextBooking->IsCheckedIn == 0) &&
                    !$isExpiredUncheckin &&
                    $timeIn &&
                    $timeIn->diffInMinutes($now, false) >= -60
                ) {
                    $isBlinking = true;
                }
            }
            if ($isBlinking) {
                // Gunakan roomId agar konsisten
                $blinkingRoomIds[] = $room->roomId;
            }
        }
        $anyBlinking = count($blinkingRoomIds) > 0;
        event(new \App\Events\RoomBlinkingUpdated($blinkingRoomIds, $anyBlinking));
    }
}