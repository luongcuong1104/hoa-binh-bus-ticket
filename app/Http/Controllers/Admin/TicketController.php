<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ticket;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketController extends Controller
{
    /**
     * Use Case 1: Tìm kiếm, theo dõi danh sách các vé đã đặt trên hệ thống
     * Theo mã vé, tên hành khách, chuyến xe hoặc ngày đi.
     */
    public function index(Request $request)
    {
        Trip::syncLifecycleStatuses();
        Ticket::markDepartedTicketsAsUsed(true);

        $search = trim($request->input('search', ''));
        $tripId = $request->input('trip_id');
        $date = $request->input('date');
        $status = $request->input('status');

        $query = Booking::with([
            'user',
            'printedByUser',
            'trip.route',
            'trip.vehicle',
            'tickets' => function ($q) {
                $q->with('tripSeat')->orderBy('id');
            },
        ])->has('tickets');

        // Lọc theo mã đơn, mã vé, tên hành khách, số điện thoại hoặc tên nhân viên bán vé
        if (!empty($search)) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $likeOp) {
                $q->where('booking_code', $likeOp, "%{$search}%")
                  ->orWhere('passenger_name', $likeOp, "%{$search}%")
                  ->orWhere('passenger_phone', $likeOp, "%{$search}%")
                  ->orWhereHas('tickets', function ($t) use ($search, $likeOp) {
                      $t->where('ticket_code', $likeOp, "%{$search}%");
                  })
                  ->orWhere(function ($sq) use ($search, $likeOp) {
                      $sq->whereIn('booked_by', ['staff', 'counter'])
                         ->whereHas('user', function ($u) use ($search, $likeOp) {
                             $u->where('full_name', $likeOp, "%{$search}%")
                               ->orWhere('username', $likeOp, "%{$search}%");
                         });
                  });
            });
        }

        // Lọc theo chuyến xe cụ thể
        if (!empty($tripId)) {
            $query->where('trip_id', $tripId);
        }

        // Lọc theo ngày đi
        if (!empty($date)) {
            $query->whereHas('trip', function ($t) use ($date) {
                $t->whereDate('departure_time', $date);
            });
        }

        // Lọc theo trạng thái vé trong đơn
        if (!empty($status)) {
            $query->whereHas('tickets', function ($t) use ($status) {
                $t->where('status', $status);
            });
        }

        $bookings = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        // Danh sách chuyến xe để hiển thị selectbox lọc
        $trips = Trip::with(['route', 'vehicle'])
            ->where('status', '!=', 'cancelled')
            ->orderBy('departure_time', 'desc')
            ->limit(50)
            ->get();

        return view('admin.tickets.index', compact('bookings', 'trips', 'search', 'tripId', 'date', 'status'));
    }

    /**
     * Hiển thị mẫu vé xe để in (cả đơn hoặc 1 vé cụ thể).
     */
    public function print(Request $request, $id)
    {
        $booking = Booking::with(['trip.route', 'trip.vehicle', 'tickets.tripSeat', 'user'])
            ->findOrFail($id);

        $tickets = $booking->tickets->where('status', '!=', 'cancelled')->values();

        if ($request->filled('ticket_id')) {
            $tickets = $tickets->where('id', (int) $request->input('ticket_id'))->values();
        }

        if ($tickets->isEmpty()) {
            return redirect()->back()->with('error', 'Không có vé hợp lệ để in trong đơn đặt này.');
        }

        // Ghi nhận thông tin người in, thời gian in và tăng số lần in vé
        $booking->printed_by = auth()->id();
        $booking->printed_at = Carbon::now();
        $booking->print_count = (int) ($booking->print_count ?? 0) + 1;
        $booking->save();

        return view('admin.tickets.print', compact('booking', 'tickets'));
    }

    /**
     * Ghi nhận thêm 1 lần in vé khi nhấn nút "In vé" trực tiếp trên trang xem trước bản in.
     */
    public function recordPrint(Request $request, $id)
    {
        $booking = Booking::findOrFail($id);
        $booking->printed_by = auth()->id();
        $booking->printed_at = Carbon::now();
        $booking->print_count = (int) ($booking->print_count ?? 0) + 1;
        $booking->save();

        return response()->json([
            'ok' => true,
            'print_count' => $booking->print_count,
            'printed_at' => $booking->printed_at->format('H:i - d/m/Y'),
            'printed_by' => auth()->user()?->full_name ?? 'Nhân viên',
        ]);
    }

    /**
     * Cập nhật thông tin hành khách (Họ tên, SĐT) cho đơn đặt vé tại quầy (Admin/Staff).
     */
    public function updatePassenger(Request $request, $id)
    {
        $booking = Booking::with(['trip', 'tickets'])->findOrFail($id);

        if (!$booking->isCounterBooking()) {
            return redirect()->back()->with('error', 'Chỉ được phép cập nhật thông tin hành khách đối với đơn đặt vé tại quầy.');
        }

        $allCancelled = $booking->tickets->isNotEmpty() && $booking->tickets->every(fn ($t) => $t->status === 'cancelled');
        $allCompleted = $booking->tickets->isNotEmpty() && $booking->tickets->every(fn ($t) => $t->status === 'completed');

        if ($booking->payment_status === 'cancelled' || $allCancelled || $allCompleted || $booking->trip?->status === 'completed') {
            return redirect()->back()->with('error', 'Không thể cập nhật thông tin cho đơn đã hủy hoặc chuyến xe đã hoàn thành.');
        }

        $validated = $request->validate([
            'passenger_name' => 'required|string|max:100',
            'passenger_phone' => ['required', 'regex:/^0\d{9}$/'],
        ], [
            'passenger_name.required' => 'Vui lòng nhập họ và tên hành khách.',
            'passenger_name.max' => 'Họ và tên hành khách tối đa 100 ký tự.',
            'passenger_phone.required' => 'Vui lòng nhập số điện thoại hành khách.',
            'passenger_phone.regex' => 'Số điện thoại phải gồm đúng 10 chữ số bắt đầu bằng số 0.',
        ]);

        $booking->passenger_name = trim($validated['passenger_name']);
        $booking->passenger_phone = trim($validated['passenger_phone']);
        $booking->save();

        return redirect()->back()->with('success', "Đã cập nhật thông tin hành khách cho đơn #{$booking->booking_code}.");
    }

    /**
     * Use Case 2: Cập nhật trạng thái xử lý của vé theo thực tế vận hành
     * (paid: Đã thanh toán, used: Đã sử dụng, cancelled: Đã hủy)
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:paid,used,cancelled',
        ], [
            'status.required' => 'Vui lòng chọn trạng thái mới cho vé.',
            'status.in' => 'Trạng thái chuyển đổi không hợp lệ.',
        ]);

        $ticket = Ticket::with(['booking', 'tripSeat'])->findOrFail($id);
        $newStatus = $request->input('status');
        $currentStatus = $ticket->status;

        // Luồng sự kiện ngoại lệ 3a:
        // Vé đã ở trạng thái "Đã sử dụng" (used), "Đã hoàn thành" (completed) hoặc "Đã hủy" (cancelled)
        // nên không được phép chuyển đổi sang trạng thái khác.
        if (in_array($currentStatus, ['used', 'completed', 'cancelled'], true)) {
            $label = match ($currentStatus) {
                'used' => 'Đã lên xe',
                'completed' => 'Đã hoàn thành',
                default => 'Đã hủy',
            };
            return redirect()->back()->with(
                'error',
                "Thao tác không hợp lệ: Vé #{$ticket->ticket_code} hiện đang ở trạng thái \"{$label}\" nên không được phép chuyển đổi trạng thái!"
            );
        }

        DB::beginTransaction();
        try {
            // Cập nhật trạng thái vé
            $ticket->status = $newStatus;
            $ticket->save();

            // Nếu chuyển sang trạng thái "Đã hủy" (cancelled)
            // Đồng thời giải phóng vị trí ghế tương ứng của chuyến xe về trạng thái "available" (Trống)
            if ($newStatus === 'cancelled') {
                if ($ticket->tripSeat) {
                    $ticket->tripSeat->status = 'available';
                    $ticket->tripSeat->locked_until = null;
                    $ticket->tripSeat->save();
                }

                // Nếu tất cả các vé của đơn này đều bị hủy, chuyển đơn sang cancelled
                $booking = $ticket->booking;
                if ($booking) {
                    $otherTicketsCount = Ticket::where('booking_id', $booking->id)
                        ->where('status', '!=', 'cancelled')
                        ->count();
                    if ($otherTicketsCount === 0) {
                        $booking->payment_status = 'cancelled';
                        $booking->save();
                    }
                }
            } elseif ($newStatus === 'paid') {
                // Xác nhận đã thanh toán: Đảm bảo ghế chuyển thành booked
                if ($ticket->tripSeat && $ticket->tripSeat->status !== 'booked') {
                    $ticket->tripSeat->status = 'booked';
                    $ticket->tripSeat->locked_until = null;
                    $ticket->tripSeat->save();
                }

                if ($ticket->booking && $ticket->booking->payment_status !== 'paid') {
                    $hasPendingTickets = Ticket::where('booking_id', $ticket->booking->id)
                        ->where('status', 'pending')
                        ->exists();
                    if (!$hasPendingTickets) {
                        $ticket->booking->payment_status = 'paid';
                        $ticket->booking->save();
                    }
                }
            } elseif ($newStatus === 'used') {
                // Đã sử dụng (Hành khách đã lên xe / hoàn tất hành trình)
                if ($ticket->tripSeat) {
                    $ticket->tripSeat->status = 'booked';
                    $ticket->tripSeat->save();
                }
            }

            DB::commit();

            $statusText = match ($newStatus) {
                'paid' => 'Đã xác nhận thanh toán!',
                'used' => 'Đã xác nhận lên xe!',
                'cancelled' => 'Đã hủy vé thành công!',
            };

            return redirect()->back()->with('success', $statusText);
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Cập nhật trạng thái vé thất bại!');
        }
    }
}
