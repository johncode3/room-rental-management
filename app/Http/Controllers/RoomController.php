<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', 'all');
        $status = in_array($status, ['all', 'available', 'occupied', 'maintenance'], true) ? $status : 'all';
        $sort = $request->query('sort', 'room_number_asc');
        $sort = in_array($sort, ['room_number_asc', 'room_number_desc', 'base_price_asc', 'base_price_desc'], true)
            ? $sort
            : 'room_number_asc';

        $roomsQuery = Room::query()
            ->with('roomType')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('room_number', 'like', '%'.$search.'%')
                        ->orWhereHas('roomType', fn (Builder $roomTypeQuery) => $roomTypeQuery
                            ->where('type_name', 'like', '%'.$search.'%'));
                });
            })
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status));

        if (str_starts_with($sort, 'base_price_')) {
            $roomsQuery->orderBy(
                RoomType::query()
                    ->select('base_price')
                    ->whereColumn('room_types.id', 'rooms.room_type_id'),
                str_ends_with($sort, '_desc') ? 'desc' : 'asc',
            )->orderBy('rooms.room_number');
        } else {
            $roomsQuery->orderBy('room_number', str_ends_with($sort, '_desc') ? 'desc' : 'asc');
        }

        $rooms = $roomsQuery
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('rooms._table', compact('rooms'));
        }

        return view('rooms.index', compact('rooms', 'search', 'status', 'sort'));
    }

    public function trash(): View
    {
        $rooms = Room::onlyTrashed()
            ->with('roomType')
            ->latest('deleted_at')
            ->get();

        return view('rooms.trash', compact('rooms'));
    }

    public function restore(int $id): RedirectResponse
    {
        $room = Room::onlyTrashed()->findOrFail($id);
        $room->restore();

        return redirect()
            ->route('rooms.trash')
            ->with('success', 'Room restored successfully.');
    }

    public function create(): View
    {
        $roomTypes = RoomType::orderBy('type_name')->get();

        return view('rooms.create', compact('roomTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:255', 'unique:rooms,room_number'],
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'status' => ['required', 'in:available,occupied,maintenance'],
        ]);

        Room::create($validated);

        return redirect()
            ->route('rooms.index')
            ->with('success', 'Room added successfully.');
    }

    public function show(Room $room): View
    {
        $room->load([
            'roomType',
            'contracts' => fn ($query) => $query
                ->where('status', 'active')
                ->latest('start_date')
                ->with('tenant'),
        ]);

        return view('rooms.show', compact('room'));
    }

    public function edit(Room $room): View
    {
        $roomTypes = RoomType::orderBy('type_name')->get();

        return view('rooms.edit', compact('room', 'roomTypes'));
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:255', 'unique:rooms,room_number,'.$room->id],
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'status' => ['required', 'in:available,occupied,maintenance'],
        ]);

        $room->update($validated);

        return redirect()
            ->route('rooms.index')
            ->with('success', 'Room updated successfully.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->status === 'occupied') {
            return redirect()
                ->back()
                ->with('error', 'មិនអាចលុបបន្ទប់ដែលកំពុងមានអ្នកជួលស្នាក់នៅបានទេ (Cannot delete an occupied room).');
        }

        $room->delete();

        return redirect()
            ->route('rooms.index')
            ->with('success', 'Room deleted successfully.');
    }
}
