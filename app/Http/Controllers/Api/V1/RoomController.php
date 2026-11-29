<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRoomRequest;
use App\Http\Requests\Api\V1\UpdateRoomRequest;
use App\Http\Resources\Api\V1\RoomResource;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RoomController extends Controller
{
    public function index(Request $request)
{
    $request->validate([
        'category_id' => ['sometimes', 'integer'],
        'buscar' => ['sometimes', 'string', 'max:100'],
        'precio_min' => ['sometimes', 'numeric', 'min:0'],
        'precio_max' => ['sometimes', 'numeric', 'min:0'],
        'capacidad' => ['sometimes', 'integer', 'min:1'],
        'activa' => ['sometimes', 'in:true,false,1,0'],
        'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
    ]);

    $rooms = Room::with('category')
        ->when($request->category_id, fn ($q, $v) => $q->where('category_id', $v))
        ->when($request->buscar, fn ($q, $v) => $q->where(function ($w) use ($v) {
            $w->where('title', 'like', "%{$v}%")
              ->orWhere('short_description', 'like', "%{$v}%");
        }))
        ->when($request->filled('precio_min'), fn ($q) => $q->where('price_per_night', '>=', $request->precio_min))
        ->when($request->filled('precio_max'), fn ($q) => $q->where('price_per_night', '<=', $request->precio_max))
        ->when($request->filled('capacidad'), fn ($q) => $q->where('capacity', '>=', $request->capacidad))
        ->when($request->has('activa'), fn ($q) => $q->where('is_active', $request->boolean('activa')))
        ->latest()
        ->paginate($request->integer('per_page', 15))
        ->withQueryString();

    return RoomResource::collection($rooms);
}

    public function store(StoreRoomRequest $request)
    {
        Gate::authorize('create', Room::class);
        $room = Room::create($request->validated());

        return (new RoomResource($room->load('category')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Room $room)
    {
        return new RoomResource($room->load('category'));
    }

    public function update(UpdateRoomRequest $request, Room $room)
    {
        Gate::authorize('update', $room);

        $room->update($request->validated());

        return new RoomResource($room->load('category'));
    }

    public function destroy(Room $room)
    {
        Gate::authorize('delete', $room);
        // Las reservas se borran en cascada con su habitación,
        // así que se bloquea el borrado si la habitación tiene reservas.
        if (Reservation::where('room_id', $room->id)->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una habitación que tiene reservas asociadas.',
            ], 409);
        }

        $room->delete();

        return response()->noContent();
    }
}