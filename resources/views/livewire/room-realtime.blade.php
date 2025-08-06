<div wire:poll.5s>
    <div class="row">
        <div class="col-12 mb-3">
            <div class="card-container">

                <div wire:click="$set('availability', 'available')" class="card small"
                    style="cursor:pointer; text-decoration:none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="left-content">
                            <h5 style="color:black;">Available</h5>
                            <p>{{ $availableRoomCount }} Rooms</p>
                        </div>
                        <div class="right-content-available">
                            <i class="fas fa-couch"></i>
                        </div>
                    </div>
                </div>

                <div wire:click="$set('availability', 'unavailable')" class="card small"
                    style="cursor:pointer; text-decoration:none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="left-content">
                            <h5 style="color:black;">Used</h5>
                            <p>{{ $unavailableRoomCount }} Rooms</p>
                        </div>
                        <div class="right-content-unavailable">
                            <i class="fas fa-couch"></i>
                        </div>
                    </div>
                </div>

                <a href="{{ route('admin.rooms.detail', ['date' => now()->format('Y-m-d'), 'typecheckin' => 'guest']) }}"
                    class="card small" style="text-decoration: none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="left-content">
                            <h5 style="color:black;">Room Today's</h5>
                            <p>{{ $roomToday }} Rooms</p>
                        </div>
                        <div class="right-content-guest">
                            <i class="fa-solid fa-building"></i>
                        </div>
                    </div>
                </a>

                <div wire:click="$set('availability', null)" class="card small all-rooms"
                    style="cursor:pointer; text-decoration:none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="left-content">
                            <h5 style="color:black;">All Rooms</h5>
                            <p>{{ $allRoomCount }}</p>
                        </div>
                        <div class="right-content-allroom">
                            <i class="fas fa-hotel"></i>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    @php
        $roomsWithUpcoming = [];
        foreach ($upcomingBookings as $roomId => $bookings) {
            $booking = $bookings->first();
            if (!$booking)
                continue;

            $timeIn = \Carbon\Carbon::parse($booking->TimeIn);
            $now = now();
            $expired = $booking->IsCheckedIn == 0 && $timeIn->copy()->addHours(3)->lt($now);
            $soon = $booking->IsCheckedIn == 0 && !$expired && $timeIn->diffInMinutes($now, false) >= -60;

            if ($soon) {
                $roomsWithUpcoming[] = $booking->RoomName ?? "Room {$roomId}";
            }
        }

        $groupedRooms = $rooms->groupBy(fn($r) => $r->category->name ?? 'Uncategorized')->sortKeys();
    @endphp

    @if(count($roomsWithUpcoming))
        <span class="mini-blink-alert mb-3"><i class="fa fa-bell"></i> Upcoming Booking!
            {{ implode(', ', $roomsWithUpcoming) }}</span>
    @endif

    <div class="card container-room mb-4">
        @foreach($groupedRooms as $category => $rooms)
            <h4 class="mb-4 mt-4">{{ $category }}</h4>
            <div>
                @foreach($rooms as $room)
                    @php
                        $nextBooking = $upcomingBookings[$room->roomId][0] ?? null;
                        $isBlinking = in_array($room->roomId, $blinkRoomIds);
                    @endphp

                    <div class="room-card edit-room
                                                @if(in_array($room->available, [1, 3, 5, 7])) available-room
                                                @elseif($room->available == 2) unavailable-room
                                                @elseif($room->available == 4) mntc-room
                                                @elseif($room->available == 6) oo-room
                                                @else unavailable-room @endif
                                                @if($isBlinking) blinking-room @endif" data-id="{{ $room->id }}">
                        <div style="display: flex; flex-direction: column; align-items: flex-start;">
                            <div><i class="fas fa-couch room-icon"></i> <span class="room-name">{{ $room->name }}</span></div>
                            @if($room->currentTrx && $room->currentTrx->GuestName)
                                <div style="font-size: 12px; font-weight: bold;"><i class="fa fa-user"></i>
                                    {{ $room->currentTrx->GuestName }}</div>
                            @else
                                <div style="font-size: 16px; font-weight: bold; color: #28a745;">Idle</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
        <div class="legend" style="margin-top: 10%;">
            <div class="legend-card available-legend">
                <i class="fas fa-couch legend-icon"></i>
                <span class="legend-name">Available</span>
            </div>
            <div class="legend-card unavailable-legend">
                <i class="fas fa-couch legend-icon"></i>
                <span class="legend-name">Used</span>
            </div>
            <div class="legend-card mntc-legend">
                <i class="fas fa-couch legend-icon"></i>
                <span class="legend-name">Maintenance</span>
            </div>
            <div class="legend-card oo-legend">
                <i class="fas fa-couch legend-icon"></i>
                <span class="legend-name">OO</span>
            </div>
        </div>
        
    </div>
</div>