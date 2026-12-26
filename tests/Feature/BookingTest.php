<?php

namespace Tests\Feature;

use App\Mail\BookingStatusMail;
use App\Models\Booking;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private function createRoomType(User $owner, float $price = 120.00): RoomType
    {
        return RoomType::create([
            'owner_id' => $owner->id,
            'thumbnail' => 'img/room-1.jpg',
            'price' => $price,
            'title' => 'Deluxe Suite',
            'star' => 5,
            'accessories' => ['Wifi', 'AC'],
            'description' => 'Spacious room.',
        ]);
    }

    public function test_guests_cannot_access_booking_routes(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomType = $this->createRoomType($owner);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'room_type_id' => $roomType->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(3)->toDateString(),
            'total_price' => 240.00,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->get(route('bookings.index'))->assertRedirect(route('login'));
        $this->post(route('bookings.store'))->assertRedirect(route('login'));
        $this->patch(route('bookings.approve', $booking))->assertRedirect(route('login'));
        $this->patch(route('bookings.decline', $booking))->assertRedirect(route('login'));
        $this->patch(route('bookings.cancel', $booking))->assertRedirect(route('login'));
    }

    public function test_customer_can_create_booking_and_emails_are_sent_to_customer_and_owner(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomType = $this->createRoomType($owner, 150.00);

        $checkIn = now()->addDays(2)->toDateString();
        $checkOut = now()->addDays(5)->toDateString();

        $response = $this->actingAs($customer)->post(route('bookings.store'), [
            'room_type_id' => $roomType->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);

        $response->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'room_type_id' => $roomType->id,
            'total_price' => 450.00,
            'status' => Booking::STATUS_PENDING,
        ]);

        Mail::assertSent(BookingStatusMail::class, 2);
        Mail::assertSent(BookingStatusMail::class, fn (BookingStatusMail $mail) => $mail->hasTo($customer->email));
        Mail::assertSent(BookingStatusMail::class, fn (BookingStatusMail $mail) => $mail->hasTo($owner->email));
    }

    public function test_owner_can_approve_booking_and_customer_is_notified(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomType = $this->createRoomType($owner);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'room_type_id' => $roomType->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'total_price' => 120.00,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($owner)
            ->patch(route('bookings.approve', $booking))
            ->assertRedirect(route('bookings.index'));

        $this->assertSame(Booking::STATUS_APPROVED, $booking->fresh()->status);

        Mail::assertSent(BookingStatusMail::class, 1);
        Mail::assertSent(BookingStatusMail::class, fn (BookingStatusMail $mail) => $mail->hasTo($customer->email));
    }

    public function test_admin_can_decline_booking_and_customer_is_notified(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomType = $this->createRoomType($owner);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'room_type_id' => $roomType->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'total_price' => 120.00,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('bookings.decline', $booking))
            ->assertRedirect(route('bookings.index'));

        $this->assertSame(Booking::STATUS_DECLINED, $booking->fresh()->status);

        Mail::assertSent(BookingStatusMail::class, 1);
        Mail::assertSent(BookingStatusMail::class, fn (BookingStatusMail $mail) => $mail->hasTo($customer->email));
    }

    public function test_customer_cannot_approve_or_decline_booking(): void
    {
        Mail::fake();

        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomType = $this->createRoomType($owner);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'room_type_id' => $roomType->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'total_price' => 120.00,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($customer)->patch(route('bookings.approve', $booking))->assertForbidden();
        $this->actingAs($customer)->patch(route('bookings.decline', $booking))->assertForbidden();
    }

    public function test_customer_can_cancel_booking_and_owner_and_admins_are_notified(): void
    {
        Mail::fake();

        $adminOne = User::factory()->create(['role' => 'admin']);
        $adminTwo = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomType = $this->createRoomType($owner);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'room_type_id' => $roomType->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(3)->toDateString(),
            'total_price' => 240.00,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($customer)
            ->patch(route('bookings.cancel', $booking))
            ->assertRedirect(route('bookings.index'));

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->fresh()->status);

        Mail::assertSent(BookingStatusMail::class, 3);
        Mail::assertSent(BookingStatusMail::class, fn (BookingStatusMail $mail) => $mail->hasTo($owner->email));
        Mail::assertSent(BookingStatusMail::class, fn (BookingStatusMail $mail) => $mail->hasTo($adminOne->email));
        Mail::assertSent(BookingStatusMail::class, fn (BookingStatusMail $mail) => $mail->hasTo($adminTwo->email));
    }

    public function test_bookings_page_renders_role_specific_actions(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $customer = User::factory()->create(['role' => 'customer']);
        $roomType = $this->createRoomType($owner);
        Booking::create([
            'user_id' => $customer->id,
            'room_type_id' => $roomType->id,
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
            'total_price' => 120.00,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($owner)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Approve')
            ->assertSee('Decline')
            ->assertDontSee('Cancel');

        $this->actingAs($customer)
            ->get(route('bookings.index'))
            ->assertOk()
            ->assertSee('Cancel')
            ->assertDontSee('Approve')
            ->assertDontSee('Decline');
    }
}
