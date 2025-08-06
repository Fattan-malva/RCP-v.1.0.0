<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class RoomBlinkingUpdated implements ShouldBroadcastNow
{
    use InteractsWithSockets, SerializesModels;

    public $blinkingRoomIds;
    public $anyBlinking;

    public function __construct(array $blinkingRoomIds, bool $anyBlinking)
    {
        $this->blinkingRoomIds = $blinkingRoomIds;
        $this->anyBlinking = $anyBlinking;
    }

    public function broadcastOn()
    {
        return new Channel('rooms');
    }

    public function broadcastWith()
    {
        return [
            'blinkingRoomIds' => $this->blinkingRoomIds,
            'anyBlinking' => $this->anyBlinking,
        ];
    }

    public function broadcastAs()
    {
        return 'RoomBlinkingUpdated';
    }
}