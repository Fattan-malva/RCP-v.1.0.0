<?php
namespace App\Events;

use App\Models\Room;
use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class RoomStatusUpdated implements ShouldBroadcastNow
{
    use InteractsWithSockets, SerializesModels;

    public $room;

    public function __construct(Room $room)
    {
        $room->load('currentTrx');
        $this->room = $room->toArray();
    }



    public function broadcastOn()
    {
        return new Channel('rooms');
    }

    public function broadcastWith()
    {
        // \Log::info('RoomStatusUpdated triggered EVENTTTTT', ['room' => $this->room]);
        return [
            'room' => $this->room,
        ];
    }

    public function broadcastAs()
    {
        return 'RoomStatusUpdated';
    }
}
