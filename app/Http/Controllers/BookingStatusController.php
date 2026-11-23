<?php

namespace App\Http\Controllers;

use App\Models\Rental;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BookingStatusController extends Controller
{
    public function index(): View
    {
        return view('booking.status', [
            'rental' => null,
            'searched' => false,
        ]);
    }

    public function check(Request $request): View
    {
        $request->validate([
            'booking_code' => ['required', 'string'],
            'phone' => ['required', 'string'],
        ], [
            'booking_code.required' => 'Kode booking wajib dimasukkan.',
            'phone.required' => 'Nomor WhatsApp / HP wajib dimasukkan.',
        ]);

        $bookingCode = trim(strtoupper($request->input('booking_code')));
        $cleanPhone = preg_replace('/[^\d]/', '', $request->input('phone'));

        $rental = Rental::with(['customer', 'vehicle.category', 'vehicle.partner', 'driver', 'payments', 'penalties'])
            ->where('booking_code', $bookingCode)
            ->whereHas('customer', function ($query) use ($cleanPhone) {
                // Match phone number either exact or by last 9 digits
                $lastDigits = substr($cleanPhone, -9);
                $query->where('phone', 'like', "%{$lastDigits}%");
            })
            ->first();

        return view('booking.status', [
            'rental' => $rental,
            'searched' => true,
            'searchBookingCode' => $bookingCode,
            'searchPhone' => $request->input('phone'),
        ]);
    }
}
