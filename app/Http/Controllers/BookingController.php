<?php

namespace App\Http\Controllers;

use App\Actions\CreateBooking;
use App\Actions\SubmitPaymentProof;
use App\Enums\PaymentType;
use App\Enums\VehicleStatus;
use App\Exceptions\ScheduleOverlapException;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Requests\UploadProofRequest;
use App\Models\Driver;
use App\Models\Rental;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function create(Request $request): View
    {
        $selectedVehicleId = $request->query('vehicle_id');
        $selectedVehicle = $selectedVehicleId ? Vehicle::with(['category', 'partner'])->find($selectedVehicleId) : null;

        $vehicles = Vehicle::with(['category', 'partner'])
            ->where('status', '!=', VehicleStatus::Maintenance)
            ->whereHas('partner', fn ($p) => $p->where('is_active', true))
            ->orderBy('brand')
            ->get();

        $drivers = Driver::where('is_active', true)->get();
        $categories = VehicleCategory::all();

        return view('booking.create', [
            'selectedVehicle' => $selectedVehicle,
            'vehicles' => $vehicles,
            'drivers' => $drivers,
            'categories' => $categories,
            'startDate' => $request->query('start_date'),
            'endDate' => $request->query('end_date'),
        ]);
    }

    public function store(StoreBookingRequest $request, CreateBooking $action): RedirectResponse
    {
        // Honeypot check
        if ($request->filled('website_url_hp')) {
            return back()->with('error', 'Terjadi kesalahan sistem. Silakan coba lagi.');
        }

        try {
            $data = [
                'vehicle_id' => (int) $request->validated('vehicle_id'),
                'driver_id' => $request->validated('driver_id') ? (int) $request->validated('driver_id') : null,
                'start_date' => $request->validated('start_date'),
                'end_date' => $request->validated('end_date'),
                'customer' => [
                    'name' => $request->validated('name'),
                    'phone' => $request->validated('phone'),
                    'email' => $request->validated('email'),
                    'nik' => $request->validated('nik'),
                    'driver_license_no' => $request->validated('driver_license_no'),
                    'address' => $request->validated('address'),
                ],
                'notes' => $request->validated('notes'),
            ];

            $rental = $action->execute($data);

            return redirect()
                ->route('booking.payment', $rental->booking_code)
                ->with('success', 'Pemesanan berhasil dibuat! Silakan selesaikan pembayaran dan unggah bukti transfer.');
        } catch (ScheduleOverlapException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal memproses pemesanan: '.$e->getMessage());
        }
    }

    public function payment(string $code): View
    {
        $rental = Rental::with(['customer', 'vehicle.partner', 'driver', 'payments' => fn ($q) => $q->latest()])
            ->where('booking_code', $code)
            ->firstOrFail();

        $partner = $rental->vehicle?->partner;
        $bank = [
            'name' => $partner?->bank_name ?? config('rendara.bank.name'),
            'account_number' => $partner?->bank_account_no ?? config('rendara.bank.account_number'),
            'account_holder' => $partner?->bank_account_holder ?? config('rendara.bank.account_holder'),
        ];
        $latestPayment = $rental->payments->first();

        return view('booking.payment', [
            'rental' => $rental,
            'partner' => $partner,
            'bank' => $bank,
            'latestPayment' => $latestPayment,
        ]);
    }

    public function uploadProof(UploadProofRequest $request, string $code, SubmitPaymentProof $action): RedirectResponse
    {
        $rental = Rental::where('booking_code', $code)->firstOrFail();

        try {
            $action->execute($rental, [
                'sender_name' => $request->validated('sender_name'),
                'amount' => $request->validated('amount'),
                'proof_file' => $request->file('proof_file'),
                'type' => PaymentType::Full,
            ]);

            return redirect()
                ->route('booking.payment', $code)
                ->with('success', 'Bukti transfer berhasil dikirim! Tim operasional kami akan segera memverifikasi pembayaran Anda.');
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal mengunggah bukti: '.$e->getMessage());
        }
    }
}
