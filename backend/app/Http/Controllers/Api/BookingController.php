<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingUpdate;
use App\Support\BookingSlots;
use App\Support\Mailer;
use App\Support\Notify;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    private const TAKEN = 'That time has just been taken. Please choose another.';

    public function slots(): JsonResponse
    {
        $days = [];
        foreach (BookingSlots::open() as $date => $times) {
            $days[] = ['date' => $date, 'times' => $times];
        }

        return response()->json(['timezone' => config('booking.timezone'), 'days' => $days])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'topic' => ['required', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'string', 'max:200'],
        ]);

        // Honeypot: only bots fill this in.
        if (! blank($data['website'] ?? null)) {
            return response()->json(['received' => true], 201);
        }

        if (! in_array($data['time'], BookingSlots::open()[$data['date']] ?? [], true)) {
            throw ValidationException::withMessages(['time' => self::TAKEN]);
        }

        try {
            $booking = Booking::create([
                ...collect($data)->only('name', 'email', 'phone', 'topic', 'message')->all(),
                'starts_at' => $data['date'].' '.$data['time'],
                'slot_key' => $data['date'].' '.$data['time'],
                'ip' => $request->ip(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['time' => self::TAKEN]);
        }

        $readers = User::where('status', 'active')
            ->whereHas('roles.permissions', fn ($q) => $q->where('permission', 'messages.view'))->get();
        Notify::send($readers, "New consultation booking from {$booking->name}.", '/admin/bookings');

        if (Mailer::configured()) {
            Mailer::attempt(fn () => Notification::route('mail', $booking->email)->notify(new BookingUpdate($booking)));
        }

        return response()->json(['received' => true], 201);
    }
}
