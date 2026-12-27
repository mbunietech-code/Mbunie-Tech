<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BookingUpdate;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Notification::fake();
        config(['mail.default' => 'smtp']);
        // Monday 09:30 in Dar es Salaam.
        Carbon::setTestNow(Carbon::parse('2027-03-01 09:30', 'Africa/Dar_es_Salaam'));
    }

    private function request(array $change = []): array
    {
        return $change + [
            'name' => 'Asha', 'email' => 'asha@example.com', 'topic' => 'A new app',
            'date' => '2027-03-03', 'time' => '10:00', 'consent' => '1',
        ];
    }

    private function admin(): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync(Role::whereIn('slug', ['system-administrator', 'employee'])->pluck('id'));

        return $user;
    }

    public function test_open_times_skip_weekends_and_short_notice(): void
    {
        $days = collect($this->getJson('/api/booking/slots')->assertOk()->json('days'))->pluck('times', 'date');

        $this->assertArrayNotHasKey('2027-03-01', $days->all()); // today
        $this->assertSame(['10:00', '11:00', '14:00', '15:00', '16:00'], $days['2027-03-02']); // 09:00 is under 24h away
        $this->assertArrayNotHasKey('2027-03-06', $days->all()); // Saturday
    }

    public function test_a_time_can_only_be_booked_once(): void
    {
        $this->postJson('/api/booking', $this->request())->assertCreated();
        $this->postJson('/api/booking', $this->request(['email' => 'b@example.com']))->assertStatus(422)->assertJsonValidationErrors('time');
        $this->assertSame(1, Booking::count());
        $this->assertNotContains('10:00', collect($this->getJson('/api/booking/slots')->json('days'))->firstWhere('date', '2027-03-03')['times']);
        Notification::assertSentTo(new AnonymousNotifiable, BookingUpdate::class);
    }

    public function test_invalid_past_and_bot_requests_create_nothing(): void
    {
        $this->postJson('/api/booking', $this->request(['date' => '2027-02-26']))->assertStatus(422);
        $this->postJson('/api/booking', $this->request(['time' => '13:00']))->assertStatus(422);
        $this->postJson('/api/booking', $this->request(['consent' => '0']))->assertStatus(422);
        $this->postJson('/api/booking', $this->request(['website' => 'spam']))->assertCreated();
        $this->assertSame(0, Booking::count());
    }

    public function test_staff_confirm_and_cancel_which_frees_the_time(): void
    {
        $this->postJson('/api/booking', $this->request())->assertCreated();
        $booking = Booking::firstOrFail();
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/api/admin/bookings')->assertOk()->assertJsonPath('data.0.startsAt', '2027-03-03 10:00');
        $this->actingAs($admin)->putJson("/api/admin/bookings/{$booking->id}", ['status' => 'confirmed'])->assertOk();
        $this->actingAs($admin)->putJson("/api/admin/bookings/{$booking->id}", ['status' => 'cancelled'])->assertOk();
        $this->assertNull($booking->fresh()->slot_key);

        $this->postJson('/api/booking', $this->request(['email' => 'c@example.com']))->assertCreated();
        $this->actingAs($admin)->putJson("/api/admin/bookings/{$booking->id}", ['status' => 'confirmed'])->assertStatus(422);
    }

    public function test_bookings_are_private(): void
    {
        $this->getJson('/api/admin/bookings')->assertUnauthorized();
        $this->actingAs(User::factory()->create(['status' => 'active']))->getJson('/api/admin/bookings')->assertForbidden();
    }
}
