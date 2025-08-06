<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrxRoomBookingLog;
use Illuminate\Http\Request;

class TrxRoomBookingLogController extends Controller
{
    public function allLogs()
    {
        $twoMonthsAgo = now()->subMonths(2);

        $logs = \App\Models\TrxRoomBookingLog::where('TrxDate', '>=', $twoMonthsAgo)->get();
        return response()->json($logs);
    }
    public function print(Request $request)
    {
        $mode = $request->mode_cb;
        $query = \App\Models\TrxRoomBookingLog::query();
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

            // Ubah filter berdasarkan kolom TimeIn
            $query->whereYear('TimeIn', $request->year)
                ->whereMonth('TimeIn', $request->month);

            $monthName = \Carbon\Carbon::create()->month($request->month)->format('F');
            $info = "Report data for the month of <strong>{$monthName}</strong>, <strong>{$request->year}</strong>";
        }

        $bookingCancellist = $query->orderBy('TimeIn')->get(); // urut berdasarkan TimeIn

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.rooms.print-booking-cancel', [
            'bookingCancellist' => $bookingCancellist,
            'info' => $info,
        ])->setPaper('A4', 'portrait');

        return $pdf->stream('bookingCancel-report.pdf');
    }

}