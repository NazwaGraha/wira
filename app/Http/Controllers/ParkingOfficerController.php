<?php

namespace App\Http\Controllers;

use App\Models\CompetitionRegistration;
use App\Models\ParkingFareSetting;
use App\Models\ParkingLocation;
use App\Models\ParkingOfficer;
use App\Models\ParkingTicket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ParkingOfficerController extends Controller
{
    /**
     * Halaman Login Khusus Petugas Parkir Lapangan (/parkir/login)
     */
    public function showLogin(): Response|RedirectResponse
    {
        if (Auth::guard('parking_officer')->check() || Auth::guard('web')->check()) {
            return redirect()->route('parking.index');
        }

        return response()
            ->view('parking.login')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Proses Autentikasi Petugas Parkir Lapangan
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');
        $cleanUsername = strtolower(trim((string) $credentials['username']));
        $rawPassword = (string) $credentials['password'];
        $trimmedPassword = trim($rawPassword);

        $officer = ParkingOfficer::whereRaw('LOWER(TRIM(username)) = ?', [$cleanUsername])->first();

        $passwordMatched = $officer && (
            Hash::check($rawPassword, $officer->password)
            || ($trimmedPassword !== $rawPassword && Hash::check($trimmedPassword, $officer->password))
        );

        if (! $passwordMatched) {
            return back()->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Username atau password petugas tidak sesuai.']);
        }

        if (! $officer->is_active) {
            return back()->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Akun petugas parkir ini sedang dinonaktifkan oleh panitia.']);
        }

        Auth::guard('parking_officer')->login($officer, $remember);
        $officer->update(['last_login_at' => now()]);

        return redirect()->intended(route('parking.index'))
            ->with('success', 'Selamat bertugas, '.$officer->name.'!');
    }

    /**
     * Logout Petugas Parkir (atau sesi Admin saat berada di portal /parkir)
     */
    public function logout(Request $request): RedirectResponse
    {
        if (Auth::guard('parking_officer')->check()) {
            Auth::guard('parking_officer')->logout();
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('parking.login')
            ->with('info', 'Anda telah berhasil keluar dari sistem petugas parkir.');
    }

    /**
     * Portal Scanner & POS Lapangan (/parkir)
     */
    public function scanner(Request $request): View|RedirectResponse
    {
        $officer = Auth::guard('parking_officer')->user();
        $adminUser = Auth::guard('web')->user();

        if (! $officer && ! $adminUser) {
            return redirect()->route('parking.login')->with('warning', 'Silakan login terlebih dahulu untuk mengakses scanner parkir.');
        }

        if ($officer) {
            // Jika petugas memiliki kantong parkir spesifik yang ditugaskan
            $assignedLocations = $officer->locations()->where('status', '!=', 'closed')->orderBy('name')->get();
            $locations = $assignedLocations->isNotEmpty()
                ? $assignedLocations
                : ParkingLocation::where('status', '!=', 'closed')->orderBy('name')->get();
        } else {
            // Admin atau Panitia memiliki akses ke seluruh kantong parkir aktif
            $locations = ParkingLocation::where('status', '!=', 'closed')->orderBy('name')->get();
        }

        $selectedLocationId = $request->query('location_id', $locations->first()?->id);
        $activeLocation = $locations->firstWhere('id', $selectedLocationId) ?: $locations->first();

        $fareSetting = ParkingFareSetting::current();

        // Recent check-ins for this location (Activity Log Tab)
        $recentTickets = collect([]);
        $todayCashTotal = 0;
        $todayTicketsCount = 0;

        if ($activeLocation) {
            $recentTickets = ParkingTicket::where('parking_location_id', $activeLocation->id)
                ->whereNotNull('check_in_at')
                ->latest('check_in_at')
                ->limit(15)
                ->get();

            $todayCashTotal = (int) ParkingTicket::where('parking_location_id', $activeLocation->id)
                ->where('is_public', true)
                ->where('payment_method', 'cash')
                ->where('payment_status', 'paid')
                ->whereDate('check_in_at', today())
                ->sum('fee_amount');

            $todayTicketsCount = ParkingTicket::where('parking_location_id', $activeLocation->id)
                ->where('is_public', true)
                ->whereDate('check_in_at', today())
                ->count();
        }

        return view('parking.scanner', compact('locations', 'activeLocation', 'recentTickets', 'fareSetting', 'todayCashTotal', 'todayTicketsCount', 'officer', 'adminUser'));
    }

    public function verifyTicket(Request $request): JsonResponse
    {
        $officer = Auth::guard('parking_officer')->user();
        if (! $officer && ! Auth::guard('web')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login telah berakhir. Silakan login kembali.',
            ], 401);
        }

        $rawCode = trim($request->input('code', ''));
        $currentLocationId = $request->input('location_id');

        if (empty($rawCode)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode tiket atau QR code tidak boleh kosong.',
            ], 422);
        }

        // Kumpulkan kandidat identitas tiket (dukung input kode langsung maupun URL lengkap hasil scan QR)
        $candidates = [$rawCode];

        // Jika input berupa URL (misal scan QR code berisi https://domain/parkir/tiket/{token})
        if (filter_var($rawCode, FILTER_VALIDATE_URL) || str_starts_with($rawCode, 'http://') || str_starts_with($rawCode, 'https://')) {
            $path = parse_url($rawCode, PHP_URL_PATH);
            if ($path) {
                $segments = array_values(array_filter(explode('/', $path)));
                if (! empty($segments)) {
                    $candidates[] = trim(end($segments));
                }
            }
        } elseif (str_contains($rawCode, '/')) {
            $segments = array_values(array_filter(explode('/', $rawCode)));
            if (! empty($segments)) {
                $candidates[] = trim(end($segments));
            }
        }

        $candidates = array_unique(array_filter($candidates));

        // Normalisasi plat nomor untuk toleransi spasi (misal: "F 1234 FAB" vs "F1234FAB")
        $cleanPlate = preg_replace('/[^A-Za-z0-9]/', '', $rawCode);

        $ticket = ParkingTicket::with(['location', 'registration'])
            ->where(function ($q) use ($candidates, $cleanPlate) {
                $q->whereIn('qr_code_token', $candidates)
                    ->orWhereIn('ticket_code', $candidates);

                foreach ($candidates as $cand) {
                    $q->orWhere('license_plate', strtoupper($cand));
                }

                if (! empty($cleanPlate)) {
                    $q->orWhereRaw("REPLACE(license_plate, ' ', '') = ?", [strtoupper($cleanPlate)]);
                }
            })
            ->first();

        if (! $ticket) {
            return response()->json([
                'success' => false,
                'found' => false,
                'message' => 'Tiket tidak ditemukan dalam sistem. Pastikan QR code atau kode tiket valid.',
            ], 404);
        }

        // Tiket yang belum di-plot ke kantong parkir spesifik (parking_location_id = null) bersifat bebas dan valid di kantong mana saja.
        $isMatchingLocation = empty($currentLocationId)
            || empty($ticket->parking_location_id)
            || ((int) $ticket->parking_location_id === (int) $currentLocationId);
        $assignedLocationName = $ticket->location?->name ?? 'Belum Di-plot (Bebas)';

        return response()->json([
            'success' => true,
            'found' => true,
            'is_matching_location' => $isMatchingLocation,
            'ticket' => [
                'id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'license_plate' => $ticket->license_plate,
                'vehicle_type' => $ticket->vehicle_type,
                'vehicle_type_label' => $ticket->vehicle_type_label,
                'vehicle_brand' => $ticket->vehicle_brand ?? '-',
                'vehicle_color' => $ticket->vehicle_color ?? '-',
                'school_name' => $ticket->school_name,
                'is_public' => (bool) $ticket->is_public,
                'fee_amount' => (int) $ticket->fee_amount,
                'formatted_fee' => $ticket->formatted_fee,
                'payment_method' => $ticket->payment_method,
                'payment_method_label' => $ticket->payment_method_label,
                'payment_status' => $ticket->payment_status,
                'payment_status_label' => $ticket->payment_status_label,
                'driver_name' => $ticket->driver_name ?? '-',
                'driver_phone' => $ticket->driver_phone ?? '-',
                'status' => $ticket->status,
                'status_label' => $ticket->status_label,
                'status_badge_class' => $ticket->status_badge_class,
                'parking_location_id' => $ticket->parking_location_id,
                'assigned_location_name' => $assignedLocationName,
                'check_in_at' => $ticket->check_in_at ? $ticket->check_in_at->format('H:i') : null,
            ],
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $officer = Auth::guard('parking_officer')->user();
        if (! $officer && ! Auth::guard('web')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login telah berakhir. Silakan login kembali.',
            ], 401);
        }

        $request->validate([
            'ticket_id' => 'required|exists:parking_tickets,id',
            'location_id' => 'required|exists:parking_locations,id',
        ]);

        $ticket = ParkingTicket::findOrFail($request->ticket_id);
        $location = ParkingLocation::findOrFail($request->location_id);

        if ($officer && $officer->locations()->exists() && ! $officer->hasAssignedLocation($location->id)) {
            return response()->json([
                'success' => false,
                'message' => "Anda tidak memiliki wewenang bertugas di {$location->name}. Anda ditugaskan di: {$officer->assigned_location_names}.",
            ], 403);
        }

        $webUser = Auth::guard('web')->user();
        $checkedByUserId = ($webUser instanceof User && User::whereKey($webUser->getKey())->exists())
            ? $webUser->getKey()
            : null;

        $updateData = [
            'status' => 'parked',
            'parking_location_id' => $location->id,
            'check_in_at' => now(),
            'checked_by_user_id' => $checkedByUserId,
            'checked_by_officer_id' => $officer?->id,
        ];

        // Jika tiket umum dan belum bayar (bayar tunai di pintu), tandai lunas
        if ($ticket->is_public && $ticket->payment_status === 'unpaid') {
            $updateData['payment_status'] = 'paid';
        }

        $ticket->update($updateData);

        return response()->json([
            'success' => true,
            'message' => "Kendaraan {$ticket->license_plate} ({$ticket->school_name}) berhasil Check-In di {$location->name}.",
            'ticket' => [
                'id' => $ticket->id,
                'license_plate' => $ticket->license_plate,
                'check_in_at' => $ticket->check_in_at->format('H:i:s'),
                'status' => $ticket->status,
                'status_label' => $ticket->status_label,
            ],
            'location' => [
                'id' => $location->id,
                'parked_r4' => $location->fresh()->parked_r4_count,
                'capacity_r4' => $location->capacity_r4,
                'parked_r2' => $location->fresh()->parked_r2_count,
                'capacity_r2' => $location->capacity_r2,
            ],
        ]);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $officer = Auth::guard('parking_officer')->user();
        if (! $officer && ! Auth::guard('web')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login telah berakhir. Silakan login kembali.',
            ], 401);
        }

        $request->validate([
            'ticket_id' => 'required|exists:parking_tickets,id',
        ]);

        $ticket = ParkingTicket::findOrFail($request->ticket_id);

        $ticket->update([
            'status' => 'checked_out',
            'check_out_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Kendaraan {$ticket->license_plate} berhasil Check-Out (keluar).",
        ]);
    }

    /**
     * Penerbitan Karcis Dadakan (On-The-Spot POS) oleh Petugas Gerbang Lapangan
     */
    public function issueOnTheSpotTicket(Request $request): JsonResponse
    {
        $officer = Auth::guard('parking_officer')->user();
        if (! $officer && ! Auth::guard('web')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login telah berakhir. Silakan login kembali.',
            ], 401);
        }

        // Jika parking_location_id belum terpilih di UI, coba gunakan kantong parkir aktif pertama sebagai fallback
        if (! $request->filled('parking_location_id')) {
            $fallbackLocationId = $officer
                ? ($officer->locations()->where('status', '!=', 'closed')->orderBy('name')->value('parking_locations.id')
                    ?? ParkingLocation::where('status', '!=', 'closed')->orderBy('name')->value('id'))
                : ParkingLocation::where('status', '!=', 'closed')->orderBy('name')->value('id');

            if ($fallbackLocationId) {
                $request->merge(['parking_location_id' => $fallbackLocationId]);
            }
        }

        $validated = $request->validate([
            'parking_location_id' => 'required|exists:parking_locations,id',
            'vehicle_type' => 'required|in:r2_motor,r4_car,r4_elf,r4_bus',
            'license_plate' => 'required|string|max:30',
            'vehicle_brand' => 'nullable|string|max:100',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => 'nullable|string|max:30',
            'payment_method' => 'required|in:cash,qris',
        ], [
            'parking_location_id.required' => 'Belum ada Kantong Parkir aktif yang tersedia. Silakan tambahkan atau aktifkan Kantong Parkir terlebih dahulu di menu Admin → Pengelolaan Parkir.',
            'parking_location_id.exists' => 'Kantong Parkir yang dipilih tidak ditemukan.',
            'vehicle_type.required' => 'Kategori kendaraan wajib dipilih.',
            'license_plate.required' => 'Nomor polisi (plat nomor) wajib diisi.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
        ]);

        $location = ParkingLocation::findOrFail($validated['parking_location_id']);

        if ($officer && $officer->locations()->exists() && ! $officer->hasAssignedLocation($location->id)) {
            return response()->json([
                'success' => false,
                'message' => "Anda tidak memiliki wewenang menerbitkan tiket di {$location->name}.",
            ], 403);
        }

        $fareSetting = ParkingFareSetting::current();

        $webUser = Auth::guard('web')->user();
        $checkedByUserId = ($webUser instanceof User && User::whereKey($webUser->getKey())->exists())
            ? $webUser->getKey()
            : null;

        $validated['license_plate'] = strtoupper(trim($validated['license_plate']));
        $validated['is_public'] = true;
        $validated['fee_amount'] = $fareSetting->getFareForVehicleType($validated['vehicle_type']);
        $validated['payment_status'] = 'paid';
        $validated['status'] = 'parked'; // Langsung terparkir / check-in saat terbit di pintu
        $validated['check_in_at'] = now();
        $validated['driver_name'] = trim((string) ($validated['driver_name'] ?? '')) ?: 'Pengemudi Umum';
        $validated['checked_by_user_id'] = $checkedByUserId;
        $validated['checked_by_officer_id'] = $officer?->id;

        $ticket = ParkingTicket::create($validated);

        return response()->json([
            'success' => true,
            'message' => "Karcis {$ticket->license_plate} berhasil diterbitkan & langsung Check-In!",
            'ticket' => [
                'id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'license_plate' => $ticket->license_plate,
                'vehicle_type_label' => $ticket->vehicle_type_label,
                'fee_amount' => $ticket->fee_amount,
                'formatted_fee' => $ticket->formatted_fee,
                'payment_method_label' => $ticket->payment_method_label,
                'status' => $ticket->status,
                'check_in_at' => $ticket->check_in_at->format('H:i'),
                'public_ticket_url' => route('parking.public-ticket', $ticket->qr_code_token),
                'print_url' => route('parking.ticket-print', $ticket->id),
            ],
            'location' => [
                'id' => $location->id,
                'parked_r4' => $location->fresh()->parked_r4_count,
                'capacity_r4' => $location->capacity_r4,
                'remaining_r4' => $location->fresh()->remaining_r4,
                'parked_r2' => $location->fresh()->parked_r2_count,
                'capacity_r2' => $location->capacity_r2,
                'remaining_r2' => $location->fresh()->remaining_r2,
            ],
        ]);
    }

    public function printTicket(ParkingTicket $ticket): View|RedirectResponse
    {
        $officer = Auth::guard('parking_officer')->user();
        $adminUser = Auth::guard('web')->user();

        if (! $officer && ! $adminUser) {
            return redirect()->route('parking.login')
                ->with('warning', 'Silakan login terlebih dahulu untuk mencetak karcis parkir.');
        }

        $ticket->load(['location', 'registration', 'checker']);

        return view('admin.parking.ticket-print', compact('ticket'));
    }

    public function publicTicketPrint(string $token): View
    {
        $ticket = ParkingTicket::with(['location', 'registration', 'checker'])
            ->where('qr_code_token', $token)
            ->orWhere('ticket_code', $token)
            ->firstOrFail();

        return view('admin.parking.ticket-print', compact('ticket'));
    }

    public function publicTicket(string $token): View
    {
        $ticket = ParkingTicket::with(['location', 'registration'])
            ->where('qr_code_token', $token)
            ->orWhere('ticket_code', $token)
            ->firstOrFail();

        return view('parking.public-ticket', compact('ticket'));
    }

    public function schoolTicketsPrint(string $code): View
    {
        $registration = CompetitionRegistration::with(['parkingTickets.location', 'event'])
            ->where('registration_code', $code)
            ->orWhere('id', $code)
            ->firstOrFail();

        $tickets = $registration->parkingTickets;

        return view('parking.school-tickets-print', compact('registration', 'tickets'));
    }
}
