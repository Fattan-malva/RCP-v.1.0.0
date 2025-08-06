<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrxRoomBookingLog extends Model
{
    use HasFactory;

    protected $table = 'RcpTrxRoomBooking_Log'; // Specify the table name
    public $timestamps = false;
    protected $fillable = ['TrxId', 'TrxDate', 'TrxTime', 'RoomId', 'GuestId', 'GuestName','ReservationWith', 'TimeIn', 'Reason'];

}
