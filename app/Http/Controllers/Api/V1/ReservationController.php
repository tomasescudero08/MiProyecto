<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreReservationRequest;
use App\Mail\ReservationConfirmationMail;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Support\Facades\Mail;

class ReservationController extends Controller
{
    public function store(StoreReservationRequest $request)
    {
        $data = $request->validated();

        $room = Room::findOrFail($data['room_id']);

        $nights = (new \DateTime($data['check_in']))->diff(new \DateTime($data['check_out']))->days;
        $nights = $nights > 0 ? $nights : 1;

        $pricePerNight = $room->price_per_night ?? $room->price ?? 0;

        $reservation = Reservation::create($data + [
            'total_price' => $nights * $pricePerNight,
            'status' => 'pending',
        ]);

        try {
            Mail::to($reservation->customer_email)
                ->send(new ReservationConfirmationMail($reservation));
        } catch (\Exception $e) {
            report($e);
        }

        return response()->json(['data' => $reservation->load('room')], 201);
    }
}