<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Instagram;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstagramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['services.instagram.token' => 'test-token']);
        Http::preventStrayRequests();
    }

    private function admin(): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync(Role::whereIn('slug', ['system-administrator', 'employee'])->pluck('id'));

        return $user;
    }

    private function fakeAccount(int $followers, array $ids): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake([
            'graph.instagram.com/me/media*' => Http::response(['data' => array_map(fn ($id) => ['id' => $id, 'permalink' => 'https://www.instagram.com/p/'.$id.'/', 'like_count' => 3], $ids)]),
            'graph.instagram.com/refresh_access_token*' => Http::response(['access_token' => 'renewed-token']),
            'graph.instagram.com/me*' => Http::response(['username' => 'mbunietech', 'followers_count' => $followers, 'follows_count' => 7, 'media_count' => count($ids)]),
        ]);
    }

    public function test_admins_see_followers_following_and_posts(): void
    {
        $this->fakeAccount(120, ['a1']);

        $this->actingAs($this->admin())->getJson('/api/admin/instagram')->assertOk()
            ->assertJsonPath('data.followers', 120)->assertJsonPath('data.following', 7)
            ->assertJsonPath('data.recent.0.url', 'https://www.instagram.com/p/a1/')
            ->assertDontSee('test-token');
    }

    public function test_a_new_post_notifies_admins_once(): void
    {
        $admin = $this->admin();
        $this->fakeAccount(10, ['a1']);
        $this->assertNull(Instagram::sync());
        $this->assertSame(0, $admin->notifications()->count());

        $this->fakeAccount(11, ['a2', 'a1']);
        Instagram::sync();
        Instagram::sync();
        $this->assertSame(1, $admin->notifications()->count());
    }

    public function test_a_failure_keeps_the_last_reading(): void
    {
        $this->fakeAccount(55, ['a1']);
        Instagram::sync();
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response(['error' => 'expired'], 400)]);

        $this->actingAs($this->admin())->postJson('/api/admin/instagram/refresh')->assertOk()
            ->assertJsonPath('data.followers', 55)->assertJsonPath('connected', true);
        $this->assertNotNull(Instagram::sync());
    }

    public function test_the_token_is_renewed_weekly_and_stored_encrypted(): void
    {
        $this->fakeAccount(1, []);
        Instagram::sync();
        $this->travel(8)->days();
        Instagram::sync();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/me?') && $request['access_token'] === 'renewed-token');
        $this->assertStringNotContainsString('renewed-token', DB::table('instagram_state')->where('key', 'token')->value('value'));
    }

    public function test_it_says_when_it_is_not_connected_and_stays_private(): void
    {
        config(['services.instagram.token' => '']);

        $this->getJson('/api/admin/instagram')->assertUnauthorized();
        $this->actingAs(User::factory()->create(['status' => 'active']))->getJson('/api/admin/instagram')->assertForbidden();
        $this->actingAs($this->admin())->getJson('/api/admin/instagram')->assertOk()->assertJsonPath('connected', false)->assertJsonPath('data', null);
    }
}
