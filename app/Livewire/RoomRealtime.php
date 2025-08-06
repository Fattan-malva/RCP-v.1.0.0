<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\TrxRoomDetail;
use App\Models\TrxRoomBooking;

class RoomRealtime extends Component
{
    public $availability = null; // 'available', 'unavailable', 'all', null

    protected $listeners = ['setAvailability'];

    public function setAvailability($availability)
    {
        $this->availability = $availability;
    }

    public function render()
    {
        $query = Room::query()->with(['category', 'currentTrx']);

        if ($this->availability === 'available') {
            $query->whereIn('available', [1, 3, 5, 7]);
        } elseif ($this->availability === 'unavailable') {
            $query->whereIn('available', [2, 4, 6]);
        }

        $rooms = $query->get();

        $availableRoomCount = Room::whereIn('available', [1, 3, 5, 7])->count();
        $unavailableRoomCount = Room::whereIn('available', [2, 4, 6])->count();
        $allRoomCount = Room::count();

        $roomToday = TrxRoomDetail::whereDate('TrxDate', now())
            ->whereIn('TypeCheckIn', [2, 3])
            ->count();

        $upcomingBookings = TrxRoomBooking::where('IsCheckedIn', 0)
            ->orderBy('TimeIn')
            ->get()
            ->groupBy('RoomId');

        // RoomId yang perlu blinking
        $blinkRoomIds = [];

        foreach ($upcomingBookings as $roomId => $bookings) {
            $booking = $bookings->first();
            if (!$booking) continue;

            $timeIn = \Carbon\Carbon::parse($booking->TimeIn);
            $now = now();

            $expired = $booking->IsCheckedIn == 0 && $timeIn->copy()->addHours(3)->lt($now);
            $soon = $booking->IsCheckedIn == 0 && !$expired && $timeIn->diffInMinutes($now, false) >= -60;

            if ($soon) {
                $blinkRoomIds[] = $roomId;
            }
        }

        return view('livewire.room-realtime', [
            'rooms' => $rooms,
            'availableRoomCount' => $availableRoomCount,
            'unavailableRoomCount' => $unavailableRoomCount,
            'allRoomCount' => $allRoomCount,
            'roomToday' => $roomToday,
            'upcomingBookings' => $upcomingBookings,
            'blinkRoomIds' => $blinkRoomIds,
        ]);
    }
}
