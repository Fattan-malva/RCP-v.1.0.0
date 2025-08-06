<?php


namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomCategory;
use Illuminate\Http\Request;
use App\Models\TrxRoomDetail;
use Illuminate\Support\Facades\Log;
class RoomController extends Controller
{
    public function index(Request $request)
    {
        $query = Room::query();

        if ($request->has('category') && $request->category != '') {
            $query->where('room_category_id', $request->category);
        }

        if ($request->has('availability') && $request->availability != '') {
            if ($request->availability == 'available') {
                $query->whereIn('available', [1, 3, 5, 7]);
            } elseif ($request->availability == 'unavailable') {
                $query->whereIn('available', [2, 4, 6]);
            }
        }

        if ($request->has('capacity') && $request->capacity != '') {
            $query->where('capacity', $request->capacity);
        }

        $rooms = $query->with(['category', 'currentTrx'])->get();
        $categories = RoomCategory::all();

        $availableRoomCount = Room::whereIn('available', [1, 3, 5, 7])->count();
        $unavailableRoomCount = Room::whereIn('available', [2, 4, 6])->count();
        $allRoomCount = Room::count();
        $roomToday = TrxRoomDetail::where('TrxDate', now()->format('Y-m-d'))
            ->where('TypeCheckIn', [2, 3])
            ->count();


        $upcomingBookings = \App\Models\TrxRoomBooking::where('IsCheckedIn', 0)
            ->orderBy('TimeIn')
            ->get()
            ->groupBy('RoomId');

        return view('admin.rooms.index', compact(
            'rooms',
            'categories',
            'availableRoomCount',
            'unavailableRoomCount',
            'allRoomCount',
            'roomToday',
            'upcomingBookings'
        ));
    }




    public function create()
    {
        $categories = RoomCategory::all();
        return view('admin.rooms.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'roomId' => 'required|string|unique:RcpMstRoom,roomId',
            'name' => 'required|unique:RcpMstRoom',
            'room_category_id' => 'required|exists:RcpMstRoomCategories,id',
            'capacity' => 'required|integer|min:1',
            'available' => '1',
        ]);

        Room::create($request->all());
        // Check if the "Create & Another" button was pressed
        if ($request->has('create_another')) {
            return redirect()->route('admin.rooms')->with('success', 'Room added successfully!')->with('create_another', true);
        }
        return redirect()->route('admin.rooms')->with('success', 'Room created successfully.');
    }
    public function edit($id)
    {
        $room = Room::findOrFail($id);
        $categories = RoomCategory::all();

        $trx = \App\Models\TrxRoomDetail::where('RoomId', $room->roomId)
            ->whereNull('CheckOutTime')
            ->orderByDesc('TrxDate')
            ->first();

        // Hanya ambil booking yang TimeIn >= sekarang
        $bookings = \App\Models\TrxRoomBooking::where('RoomId', $room->roomId)
            ->where(function ($q) {
                $now = now();
                $q->whereNull('IsCheckedIn')
                    ->orWhere(function ($sub) use ($now) {
                        $sub->where('IsCheckedIn', 0)
                            ->whereRaw('DATEADD(hour, 3, TimeIn) > ?', [$now]);
                    });
            })
            ->orderBy('TimeIn', 'asc')
            ->get(['TrxId', 'GuestName', 'TimeIn', 'Notes', 'ReservationWith', 'BookPack']);

        return response()->json([
            'room' => $room,
            'categories' => $categories,
            'trx' => $trx,
            'bookings' => $bookings,
        ]);
    }

    public function update(Request $request, $id)
    {
        // Log::info('Update Room request received.', ['request' => $request->all()]);

        // Validasi...
        $request->validate([
            'name' => 'required|string|max:255|unique:RcpMstRoom,name,' . $id,
            'room_category_id' => 'required|exists:RcpMstRoomCategories,id',
            'capacity' => 'required|integer|min:1',
            'available' => 'required|integer',
            'tablet_number' => 'nullable|string|max:255',
            'guest_name' => 'required|string|max:255',
            'notes' => 'nullable|string|max:255',
        ]);

        $room = Room::findOrFail($id);
        $room->update($request->all());

        // Log::info('Room updated successfully.', ['room' => $room]);

        $roomId = $room->roomId;
        $status = (int) $request->available;

        // Check-in logic...
        if (in_array($status, [2, 4, 6])) {
            $trx = \App\Models\TrxRoomDetail::where('RoomId', $roomId)
                ->whereNull('CheckOutTime')
                ->first();
            if (!$trx) {
                $trxId = 'TRX-' . str_replace(['-', ' ', ':', '.'], '', now()->format('Y-m-d H:i:s.u'));
                \App\Models\TrxRoomDetail::create([
                    'TrxId' => $trxId,
                    'TrxDate' => now()->format('Y-m-d'),
                    'CheckInTime' => now(),
                    'TypeCheckIn' => $status,
                    'RoomId' => $roomId,
                    'GuestName' => $request->guest_name,
                    'ReservationWith' => $request->reservation_with,
                    'TaxPackage' => $request->tax_package,
                    'Notes' => $request->notes,
                ]);
                // Log::info('TrxRoomDetail created.', ['TrxId' => $trxId]);
            }
            if ($request->has('selectedTrxId')) {
                $trxId = $request->input('selectedTrxId');
                if ($trxId) {
                    \App\Models\TrxRoomBooking::where('TrxId', $trxId)->update(['IsCheckedIn' => 1]);
                    // Log::info('TrxRoomBooking updated for check-in.', ['TrxId' => $trxId]);
                }
            }
        }

        // Check-out logic...
        if (in_array($status, [3, 5, 7])) {
            \DB::table('RcpTrxRoomDetail')
                ->where('RoomId', $roomId)
                ->whereNull('CheckOutTime')
                ->update([
                    'CheckOutTime' => now(),
                    'GuestName' => $request->guest_name,
                    'Notes' => $request->notes,
                ]);
            // Log::info('TrxRoomDetail checked out.', ['RoomId' => $roomId]);
        }
        event(new \App\Events\RoomStatusUpdated($room));
        // Log::info('RoomStatusUpdated event dispatched.', ['room' => $room]);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Room updated successfully.']);
        }

        return redirect()->back()->with('success', 'Room updated successfully.');
    }




    public function destroy(Room $room)
    {
        $room->delete();
        return redirect()->route('admin.rooms.index')->with('success', 'Room deleted successfully.');
    }
}
