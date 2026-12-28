<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Route;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Services\RouteMapService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CounterTicketController extends Controller
{
    /**
     * Màn hình bán vé tại quầy:
     * - Chọn chuyến xe hoặc lọc chuyến xe theo ngày/tuyến
     * - Hiển thị sơ đồ ghế ngồi trực quan (phân biệt ghế trống và ghế đã đặt/khóa)
     * - Nhập thông tin hành khách (họ tên, sđt) và chọn phương thức thanh toán
     */
    public function index(Request $request)
    {
        Trip::syncLifecycleStatuses();

        $selectedTripId = $request->input('trip_id');
        $date = $request->input('date', date('Y-m-d'));
        $routeId = $request->input('route_id');
        $origin = $request->input('origin');
        $destination = $request->input('destination');

        // Danh sách chuyến xe khả dụng (chưa xuất bến và chưa hủy) - dùng withCount để giảm tải bộ nhớ
        $tripsQuery = Trip::with(['route', 'vehicle'])
            ->withCount([
                'tripSeats',
                'tripSeats as available_seats_count' => fn ($q) => $q->where('status', 'available'),
            ])
            ->where('status', 'open')
            ->where('departure_time', '>', Carbon::now())
            ->orderBy('departure_time', 'asc');

        if ($date) {
            $tripsQuery->whereDate('departure_time', $date);
        }

        if ($routeId) {
            $tripsQuery->where('route_id', $routeId);
        }

        if ($origin) {
            $tripsQuery->whereHas('route', fn ($q) => $q->where('origin', 'like', "%{$origin}%"));
        }

        if ($destination) {
            $tripsQuery->whereHas('route', fn ($q) => $q->where('destination', 'like', "%{$destination}%"));
        }

        $trips = $tripsQuery->get();

        // Chuyến xe được chọn để hiển thị sơ đồ ghế (chỉ nạp danh sách ghế cho chuyến đang chọn và còn mở bán)
        $selectedTrip = null;
        $targetTripId = $selectedTripId ?: ($trips->first()?->id);
        if ($targetTripId) {
            $selectedTrip = Trip::with(['route', 'vehicle', 'tripSeats' => function ($q) {
                $q->orderBy('floor')->orderBy('seat_code');
            }])
                ->where('status', 'open')
                ->where('departure_time', '>', Carbon::now())
                ->find($targetTripId) ?? ($trips->first() ? Trip::with(['route', 'vehicle', 'tripSeats' => function ($q) {
                    $q->orderBy('floor')->orderBy('seat_code');
                }])->find($trips->first()->id) : null);
        }

        $routes = Route::where('status', 1)->orderBy('origin')->get();
        $origins = $routes->pluck('origin')->unique()->sort()->values();
        $destinations = $routes->pluck('destination')->unique()->sort()->values();

        $selectedTripMap = $selectedTrip && $selectedTrip->route
            ? app(RouteMapService::class)->buildTripPayload($selectedTrip)
            : null;

        return response()
            ->view('admin.counter.index', compact(
                'trips',
                'selectedTrip',
                'selectedTripMap',
                'routes',
                'origins',
                'destinations',
                'date',
                'routeId',
                'origin',
                'destination'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Xử lý xác nhận bán vé tại quầy:
     * Luồng sự kiện chính:
     * 2. Chọn ghế trống, số lượng ghế, nhập họ tên, SĐT hành khách
     * 3. Chọn hình thức thanh toán (tiền mặt / chuyển khoản quầy)
     * 4. Kiểm tra lại tình trạng ghế trong DB bằng lockForUpdate để đảm bảo không bị đặt trùng
     * 5. Lưu thông tin Booking, Tickets (gắn mã nhân viên user_id), cập nhật ghế thành 'booked'
     * 6. Thông báo thành công
     *
     * Luồng ngoại lệ:
     * 2a: Bỏ trống thông tin hành khách hoặc chưa chọn ghế -> Báo lỗi yêu cầu nhập đầy đủ
     * 4a: Vị trí ghế vừa được khách khác đặt trực tuyến cùng lúc -> Báo lỗi và yêu cầu chọn ghế khác
     */
    public function store(Request $request)
    {
        // 2a. Kiểm tra bỏ trống thông tin hành khách hoặc chưa chọn ghế
        $request->validate([
            'trip_id' => 'required|exists:trips,id',
            'passenger_name' => 'required|string|max:100',
            'passenger_phone' => ['required', 'regex:/^0\d{9}$/'],
            'seats' => 'required|array|min:1',
            'seats.*' => 'required|string',
            'payment_method_type' => 'required|in:cash,transfer',
        ], [
            'trip_id.required' => 'Vui lòng chọn chuyến xe trước khi bán vé.',
            'passenger_name.required' => 'Vui lòng nhập họ và tên hành khách mua vé.',
            'passenger_phone.required' => 'Vui lòng nhập số điện thoại hành khách.',
            'passenger_phone.regex' => 'Số điện thoại chưa đúng.',
            'seats.required' => 'Vui lòng chọn ít nhất 1 vị trí ghế trống trên sơ đồ.',
            'seats.min' => 'Vui lòng chọn ít nhất 1 vị trí ghế trống trên sơ đồ.',
            'payment_method_type.required' => 'Vui lòng chọn hình thức thanh toán tại quầy.',
        ]);

        $tripId = $request->input('trip_id');
        $selectedSeatCodes = $request->input('seats');
        $passengerName = trim($request->input('passenger_name'));
        $passengerPhone = trim($request->input('passenger_phone'));
        $paymentMethodType = $request->input('payment_method_type'); // cash hoặc transfer

        try {
            $booking = DB::transaction(function () use ($tripId, $selectedSeatCodes, $passengerName, $passengerPhone, $paymentMethodType) {
                $trip = Trip::with(['route', 'vehicle'])->findOrFail($tripId);

                // Kiểm tra xem chuyến xe đã khởi hành hoặc đóng chưa
                if ($trip->status !== 'open' || Carbon::parse($trip->departure_time)->lte(Carbon::now())) {
                    throw new \Exception('Chuyến xe này đã xuất bến hoặc đã đóng, không thể bán thêm vé.');
                }

                // 4. Kiểm tra tình trạng ghế trong CSDL có lockForUpdate tránh Race Condition
                $seatsInDb = TripSeat::where('trip_id', $tripId)
                    ->whereIn('seat_code', $selectedSeatCodes)
                    ->lockForUpdate()
                    ->get();

                if ($seatsInDb->count() !== count($selectedSeatCodes)) {
                    throw new \Exception('Một số ghế được chọn không tồn tại trên chuyến xe này.');
                }

                // 4a. Luồng sự kiện ngoại lệ 4a: Vị trí ghế vừa được đặt trực tuyến hoặc bởi nhân viên khác
                $conflictedSeats = [];
                foreach ($seatsInDb as $seat) {
                    if ($seat->status !== 'available') {
                        $conflictedSeats[] = $seat->seat_code;
                    }
                }

                if (!empty($conflictedSeats)) {
                    $seatList = implode(', ', $conflictedSeats);
                    throw new \Exception("Vị trí ghế [{$seatList}] vừa được khách hàng hoặc quầy khác đặt. Vui lòng chọn vị trí ghế trống khác.");
                }

                $seatCount = count($selectedSeatCodes);
                $totalAmount = $trip->ticket_price * $seatCount;

                // Sinh mã đơn đặt vé duy nhất
                do {
                    $bookingCode = 'HB-CT-' . strtoupper(bin2hex(random_bytes(3)));
                } while (Booking::where('booking_code', $bookingCode)->exists());

                // 5. Lưu đơn đặt vé (bookings) gắn với user_id của nhân viên đang đăng nhập
                $staffUser = Auth::user();
                $booking = Booking::create([
                    'booking_code' => $bookingCode,
                    'user_id' => $staffUser?->id, // Gắn với mã nhân viên thực hiện
                    'trip_id' => $trip->id,
                    'passenger_name' => $passengerName,
                    'passenger_phone' => $passengerPhone,
                    'total_amount' => $totalAmount,
                    'payment_method' => $paymentMethodType, // cash hoặc transfer
                    'payment_status' => 'paid', // Bán tại quầy xác nhận thanh toán trực tiếp
                    'booked_by' => 'staff',
                    'expired_at' => null,
                ]);

                // 5. Cập nhật trạng thái ghế thành 'booked' và tạo chi tiết vé (tickets)
                $createdTicketCodes = [];
                foreach ($seatsInDb as $seat) {
                    $seat->update([
                        'status' => 'booked',
                        'locked_until' => null,
                    ]);

                    do {
                        $ticketCode = 'TK-CT' . rand(1000, 9999) . '-' . $seat->seat_code;
                    } while (Ticket::where('ticket_code', $ticketCode)->exists());

                    Ticket::create([
                        'ticket_code' => $ticketCode,
                        'booking_id' => $booking->id,
                        'trip_seat_id' => $seat->id,
                        'price' => $trip->ticket_price,
                        'status' => 'paid',
                    ]);

                    $createdTicketCodes[] = $ticketCode;
                }

                return [
                    'booking' => $booking,
                    'trip_date' => Carbon::parse($trip->departure_time)->format('Y-m-d'),
                    'seats' => $selectedSeatCodes,
                    'tickets' => $createdTicketCodes,
                    'method' => $paymentMethodType === 'cash' ? 'Tiền mặt' : 'Chuyển khoản quầy',
                ];
            });

            return redirect()->route('admin.counter.index', [
                'trip_id' => $tripId,
                'date' => $booking['trip_date'],
            ])->with('success', 'Xuất vé tại quầy thành công!');

        } catch (\Exception $e) {
            // Xử lý ngoại lệ 4a hoặc lỗi dữ liệu
            return redirect()->route('admin.counter.index', ['trip_id' => $tripId])
                ->with('error', $e->getMessage())
                ->withInput();
        }
    }
}
