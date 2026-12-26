<?php

namespace App\Http\Controllers;

use App\Mail\BookingStatusMail;
use App\Models\Booking;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $roomTypes = RoomType::orderBy('title')->get();

        $bookingsQuery = Booking::with(['user', 'roomType.owner'])->latest();

        if ($user->isOwner()) {
            $bookingsQuery->whereHas('roomType', function ($query) use ($user): void {
                $query->where('owner_id', $user->id);
            });
        } elseif (! $user->isAdmin()) {
            $bookingsQuery->where('user_id', $user->id);
        }

        return view('bookings.index', [
            'bookings' => $bookingsQuery->get(),
            'roomTypes' => $roomTypes,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_type_id' => ['required', 'exists:room_types,id'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
        ]);

        $roomType = RoomType::with('owner')->findOrFail($validated['room_type_id']);
        $checkIn = Carbon::parse($validated['check_in']);
        $checkOut = Carbon::parse($validated['check_out']);
        $nights = $checkIn->diffInDays($checkOut);
        $totalPrice = $nights * $roomType->price;

        $booking = Booking::create([
            'user_id' => $request->user()->id,
            'room_type_id' => $roomType->id,
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkOut->toDateString(),
            'total_price' => $totalPrice,
            'status' => Booking::STATUS_PENDING,
        ]);

        $booking->load(['user', 'roomType.owner']);

        $notified = [strtolower(trim($booking->user->email))];

        Mail::to($booking->user->email)->send(new BookingStatusMail(
            booking: $booking,
            subjectLine: 'Booking Confirmation - #'.$booking->id,
            heading: 'Your booking is confirmed',
            messageText: 'Thank you for booking with us. Your booking has been saved and is currently pending approval.',
        ));

        $ownerEmail = $booking->roomType?->owner?->email ?? User::ownerEmails()->first();

        if ($ownerEmail && ! in_array(strtolower(trim($ownerEmail)), $notified, true)) {
            $notified[] = strtolower(trim($ownerEmail));

            Mail::to($ownerEmail)->send(new BookingStatusMail(
                booking: $booking,
                subjectLine: 'New Booking Request - #'.$booking->id,
                heading: 'New booking request received',
                messageText: 'A customer has submitted a new booking for your property.',
            ));
        }

        foreach (User::adminEmails() as $adminEmail) {
            if (in_array($adminEmail, $notified, true)) {
                continue;
            }
            $notified[] = $adminEmail;

            Mail::to($adminEmail)->send(new BookingStatusMail(
                booking: $booking,
                subjectLine: 'New Booking Alert - #'.$booking->id,
                heading: 'New booking submitted',
                messageText: 'A customer has submitted booking #'.$booking->id.' on the website.',
            ));
        }

        return redirect()->route('bookings.index')
            ->with('success', 'Booking created and pending approval. Confirmation emails have been sent.');
    }

    public function approve(Request $request, Booking $booking): RedirectResponse
    {
        $booking->load(['user', 'roomType.owner']);
        $this->authorizeManageBooking($request->user(), $booking);

        if ($booking->status !== Booking::STATUS_PENDING) {
            return redirect()->route('bookings.index')
                ->with('error', 'Only pending bookings can be approved.');
        }

        $booking->update(['status' => Booking::STATUS_APPROVED]);

        Mail::to($booking->user->email)->send(new BookingStatusMail(
            booking: $booking,
            subjectLine: 'Booking Approved - #'.$booking->id,
            heading: 'Your booking has been approved',
            messageText: 'Good news! Your reservation has been approved and confirmed.',
        ));

        return redirect()->route('bookings.index')
            ->with('success', 'Booking #'.$booking->id.' approved.');
    }

    public function decline(Request $request, Booking $booking): RedirectResponse
    {
        $booking->load(['user', 'roomType.owner']);
        $this->authorizeManageBooking($request->user(), $booking);

        if ($booking->status !== Booking::STATUS_PENDING) {
            return redirect()->route('bookings.index')
                ->with('error', 'Only pending bookings can be declined.');
        }

        $booking->update(['status' => Booking::STATUS_DECLINED]);

        Mail::to($booking->user->email)->send(new BookingStatusMail(
            booking: $booking,
            subjectLine: 'Booking Declined - #'.$booking->id,
            heading: 'Your booking has been declined',
            messageText: 'Unfortunately, your reservation request could not be accommodated.',
        ));

        return redirect()->route('bookings.index')
            ->with('success', 'Booking #'.$booking->id.' declined.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $booking->load(['user', 'roomType.owner']);

        if ($booking->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403, 'You are not authorized to cancel this booking.');
        }

        if (! in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_APPROVED], true)) {
            return redirect()->route('bookings.index')
                ->with('error', 'This booking cannot be cancelled.');
        }

        $booking->update(['status' => Booking::STATUS_CANCELLED]);

        $notified = [];

        $ownerEmail = $booking->roomType?->owner?->email ?? User::ownerEmails()->first();
        if ($ownerEmail) {
            $notified[] = strtolower(trim($ownerEmail));

            Mail::to($ownerEmail)->send(new BookingStatusMail(
                booking: $booking,
                subjectLine: 'Booking Cancelled - #'.$booking->id,
                heading: 'A booking has been cancelled',
                messageText: 'The customer has cancelled booking #'.$booking->id.' for your property.',
            ));
        }

        foreach (User::adminEmails() as $adminEmail) {
            if (in_array($adminEmail, $notified, true)) {
                continue;
            }
            $notified[] = $adminEmail;

            Mail::to($adminEmail)->send(new BookingStatusMail(
                booking: $booking,
                subjectLine: 'Booking Cancelled - #'.$booking->id,
                heading: 'A booking has been cancelled',
                messageText: 'Booking #'.$booking->id.' was cancelled by '.$request->user()->name.'.',
            ));
        }

        return redirect()->route('bookings.index')
            ->with('success', 'Booking #'.$booking->id.' cancelled.');
    }

    protected function authorizeManageBooking(User $user, Booking $booking): void
    {
        $isPropertyOwner = $booking->roomType?->owner_id === $user->id;

        if (! $user->isAdmin() && ! $isPropertyOwner) {
            abort(403, 'You are not authorized to manage this booking.');
        }
    }
}
