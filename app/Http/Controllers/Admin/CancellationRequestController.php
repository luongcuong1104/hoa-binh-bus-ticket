<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\PaymentTransaction;
use App\Models\Trip;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CancellationRequestController extends Controller
{
    public function __construct(protected NotificationService $notificationService) {}

    /**
     * Danh sách yêu cầu hủy đơn từ khách hàng (sau khi xe xuất bến / hoàn thành).
     */
    public function index(Request $request)
    {
        Trip::syncLifecycleStatuses();

        $status = $request->input('status', 'pending');
        $search = trim((string) $request->input('search', ''));

        $query = CancellationRequest::with([
            'booking.trip.route',
            'booking.trip.vehicle',
            'booking.tickets.tripSeat',
            'user',
            'reviewer',
        ]);

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($outer) use ($search) {
                $outer->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('booking', function ($q) use ($search) {
                        $q->where('booking_code', 'like', "%{$search}%")
                            ->orWhere('passenger_name', 'like', "%{$search}%")
                            ->orWhere('passenger_phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('full_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $requests = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END ASC")
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $counts = [
            'pending' => CancellationRequest::where('status', 'pending')->count(),
            'approved' => CancellationRequest::where('status', 'approved')->count(),
            'rejected' => CancellationRequest::where('status', 'rejected')->count(),
            'all' => CancellationRequest::count(),
        ];

        return view('admin.cancellation_requests.index', compact('requests', 'status', 'search', 'counts'));
    }

    /**
     * Admin đồng ý yêu cầu hủy đơn & hoàn tiền (Chuyển khoản hoặc Tiền mặt tại quầy).
     */
    public function approve(Request $request, int $id)
    {
        $request->validate([
            'refund_method' => 'required|in:bank_transfer,cash_counter',
            'refund_amount' => 'required|numeric|min:0',
            'admin_note' => 'nullable|string|max:500',
        ], [
            'refund_method.required' => 'Vui lòng chọn phương thức hoàn tiền.',
            'refund_method.in' => 'Phương thức hoàn tiền không hợp lệ.',
            'refund_amount.required' => 'Vui lòng nhập số tiền hoàn.',
        ]);

        $refundMethod = $request->input('refund_method');
        $refundAmount = (float) $request->input('refund_amount');
        $adminNote = trim((string) $request->input('admin_note', ''));

        $result = DB::transaction(function () use ($id, $refundMethod, $refundAmount, $adminNote) {
            $cancelReq = CancellationRequest::with(['booking.tickets.tripSeat', 'booking.trip'])
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cancelReq->status !== 'pending') {
                return ['status' => 'already_processed', 'request' => $cancelReq];
            }

            $booking = Booking::with(['tickets.tripSeat', 'trip'])
                ->whereKey($cancelReq->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            $booking->update([
                'payment_status' => 'cancelled',
                'expired_at' => null,
            ]);

            $trip = $booking->trip;
            $shouldReleaseSeats = $trip && $trip->status !== 'completed';

            foreach ($booking->tickets as $ticket) {
                $ticket->update(['status' => 'cancelled']);
                if ($shouldReleaseSeats && $ticket->tripSeat) {
                    $ticket->tripSeat->update([
                        'status' => 'available',
                        'locked_until' => null,
                    ]);
                }
            }

            if ($refundAmount > 0) {
                PaymentTransaction::create([
                    'booking_id' => $booking->id,
                    'gateway' => $refundMethod,
                    'txn_ref' => $booking->booking_code . '-REFUND-' . $cancelReq->id,
                    'amount' => $refundAmount,
                    'response_code' => '00',
                    'status' => 'refunded',
                    'payload' => [
                        'cancellation_request_id' => $cancelReq->id,
                        'refund_method' => $refundMethod,
                        'admin_note' => $adminNote,
                        'reviewed_by' => Auth::id(),
                    ],
                ]);
            }

            $cancelReq->update([
                'status' => 'approved',
                'refund_method' => $refundMethod,
                'refund_amount' => $refundAmount,
                'admin_note' => $adminNote !== '' ? $adminNote : null,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => Carbon::now(),
            ]);

            return ['status' => 'approved', 'request' => $cancelReq, 'booking' => $booking];
        });

        if ($result['status'] === 'already_processed') {
            return back()->with('warning', 'Yêu cầu hủy đơn này đã được xử lý trước đó.');
        }

        /** @var CancellationRequest $cancelReq */
        $cancelReq = $result['request'];
        /** @var Booking $booking */
        $booking = $result['booking'];

        $methodLabel = $refundMethod === 'bank_transfer' ? 'Chuyển khoản ngân hàng' : 'Trả tiền mặt tại quầy';
        $amountFormatted = number_format($refundAmount, 0, ',', '.') . 'đ';
        $noteSuffix = $adminNote !== '' ? " Ghi chú: {$adminNote}." : '';

        $this->notificationService->notifyUser(
            (int) $cancelReq->user_id,
            'cancel_request_approved',
            "Yêu cầu hủy đơn #{$booking->booking_code} đã được chấp nhận",
            "Admin đã đồng ý hủy đơn #{$booking->booking_code}. Hoàn tiền {$amountFormatted} qua hình thức {$methodLabel}.{$noteSuffix}",
            route('booking.my-bookings'),
            ['booking_id' => $booking->id, 'cancellation_request_id' => $cancelReq->id],
            "cancel_req:approved:{$cancelReq->id}"
        );

        return back()->with('success', "Đã duyệt hủy đơn #{$booking->booking_code} và ghi nhận hoàn {$amountFormatted} ({$methodLabel}).");
    }

    /**
     * Admin từ chối yêu cầu hủy đơn.
     */
    public function reject(Request $request, int $id)
    {
        $request->validate([
            'admin_note' => 'required|string|min:3|max:500',
        ], [
            'admin_note.required' => 'Vui lòng nhập lý do từ chối yêu cầu hủy đơn.',
            'admin_note.min' => 'Lý do từ chối phải có ít nhất 3 ký tự.',
        ]);

        $adminNote = trim((string) $request->input('admin_note'));

        $result = DB::transaction(function () use ($id, $adminNote) {
            $cancelReq = CancellationRequest::with('booking')
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cancelReq->status !== 'pending') {
                return ['status' => 'already_processed', 'request' => $cancelReq];
            }

            $cancelReq->update([
                'status' => 'rejected',
                'admin_note' => $adminNote,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => Carbon::now(),
            ]);

            return ['status' => 'rejected', 'request' => $cancelReq];
        });

        if ($result['status'] === 'already_processed') {
            return back()->with('warning', 'Yêu cầu hủy đơn này đã được xử lý trước đó.');
        }

        /** @var CancellationRequest $cancelReq */
        $cancelReq = $result['request'];
        $bookingCode = $cancelReq->booking?->booking_code ?? ('#' . $cancelReq->booking_id);

        $this->notificationService->notifyUser(
            (int) $cancelReq->user_id,
            'cancel_request_rejected',
            "Yêu cầu hủy đơn #{$bookingCode} bị từ chối",
            "Admin không chấp nhận yêu cầu hủy đơn #{$bookingCode}. Lý do: {$adminNote}",
            route('booking.my-bookings'),
            ['booking_id' => $cancelReq->booking_id, 'cancellation_request_id' => $cancelReq->id],
            "cancel_req:rejected:{$cancelReq->id}"
        );

        return back()->with('success', "Đã từ chối yêu cầu hủy đơn #{$bookingCode} và gửi thông báo cho khách hàng.");
    }
}
