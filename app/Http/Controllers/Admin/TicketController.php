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
        Ticket::markDepartedTicketsAsUsed(true);

        $search = trim($request->input('search', ''));
        $tripId = $request->input('trip_id');
        $date = $request->input('date');
        $status = $request->input('status');

        $query = Booking::with([
            'user',
            'trip.route',
            'trip.vehicle',
            'tickets' => function ($q) {
                $q->with('tripSeat')->orderBy('id');
            },
        ])->has('tickets');

        // Lọc theo mã đơn, mã vé, tên hành khách hoặc số điện thoại
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'ilike', "%{$search}%")
                  ->orWhere('passenger_name', 'ilike', "%{$search}%")
                  ->orWhere('passenger_phone', 'ilike', "%{$search}%")
                  ->orWhereHas('tickets', function ($t) use ($search) {
                      $t->where('ticket_code', 'ilike', "%{$search}%");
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

        return view('admin.tickets.print', compact('booking', 'tickets'));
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
                    $ticket->booking->payment_status = 'paid';
                    $ticket->booking->save();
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
