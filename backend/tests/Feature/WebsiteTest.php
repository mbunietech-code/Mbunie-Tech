<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\ContentVersion;
use App\Models\Role;
use App\Models\User;
use App\Services\SiteContent;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function person(string $role = 'employee'): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->roles()->sync(Role::where('slug', $role)->pluck('id'));

        return $user;
    }

    private function publish(User $user, string $key, array $data)
    {
        return $this->actingAs($user)->from(route('website.edit', $key))->put(route('website.update', $key), ['data' => $data, '_complete' => '1']);
    }

    /** Every section must open, and publishing it unchanged must not alter it. */
    public function test_every_section_opens_and_round_trips_without_change(): void
    {
        $editor = $this->person('marketing');
        $content = app(SiteContent::class);
        $keys = array_keys(config('site.sections'));

        $this->assertEqualsCanonicalizing(array_keys($content->defaults()), $keys);
        $this->assertEqualsCanonicalizing($keys, array_merge(...array_values(config('site.groups'))));

        $this->actingAs($editor)->get('/website')->assertOk();

        foreach ($keys as $key) {
            $this->actingAs($editor)->get(route('website.edit', $key))->assertOk();
            $before = $content->get($key);
            $content->save($key, $before);
            // Loose equality: key order may differ, values must not.
            $this->assertEquals($before, $content->get($key), "Section {$key} changed when saved unchanged.");
        }
    }

    public function test_only_people_with_the_permission_can_edit_the_website(): void
    {
        $this->actingAs($this->person())->get('/website')->assertForbidden();
        $this->publish($this->person(), 'clients', ['items' => 'X'])->assertForbidden();
        $this->actingAs($this->person())->get('/messages')->assertForbidden();
    }

    public function test_a_published_change_reaches_the_public_api_and_can_be_undone(): void
    {
        $editor = $this->person('marketing');
        $home = app(SiteContent::class)->get('home');
        $original = $home['hero']['titleStart'];
        $home['hero']['titleStart'] = 'A new headline';

        $this->publish($editor, 'home', $home)->assertSessionHasNoErrors();
        $this->getJson('/api/site')->assertOk()->assertJsonPath('home.hero.titleStart', 'A new headline');

        $version = ContentVersion::where('key', 'home')->firstOrFail();
        $this->actingAs($editor)->post(route('website.restore', ['home', $version]))->assertRedirect();
        $this->getJson('/api/site')->assertJsonPath('home.hero.titleStart', $original);
    }

    public function test_lists_can_be_reordered_emptied_and_hidden_products_stay_private(): void
    {
        $editor = $this->person('marketing');

        $this->publish($editor, 'products', ['items' => [
            'n2' => ['name' => 'Second Product', 'slug' => '', 'published' => '1', 'features' => "One\n\nTwo\n"],
            '0' => ['name' => 'Secret', 'slug' => 'secret', 'published' => '0'],
        ]])->assertSessionHasNoErrors();

        $this->getJson('/api/site')
            ->assertJsonCount(1, 'products.items')
            ->assertJsonPath('products.items.0.slug', 'second-product')
            ->assertJsonPath('products.items.0.features', ['One', 'Two'])
            ->assertDontSee('Secret');

        $this->actingAs($editor)->put(route('website.update', 'testimonials'), ['_complete' => '1'])->assertSessionHasNoErrors();
        $this->getJson('/api/site')->assertJsonCount(0, 'testimonials.items');
    }

    public function test_unsafe_or_invalid_input_is_refused(): void
    {
        $editor = $this->person('marketing');
        $navigation = app(SiteContent::class)->get('navigation');

        foreach (['javascript:alert(1)', '//evil.example', 'data:text/html,x'] as $bad) {
            $navigation['items'][0]['path'] = $bad;
            $this->publish($editor, 'navigation', $navigation)->assertSessionHasErrors('data.items.0.path');
        }

        $this->publish($editor, 'appearance', ['accentColor' => 'red;}body{display:none'])->assertSessionHasErrors('data.accentColor');
        $this->publish($editor, 'products', ['items' => [['name' => 'A', 'slug' => 'same'], ['name' => 'B', 'slug' => 'same']]])->assertSessionHasErrors();
        $this->publish($editor, 'brand', ['name' => '', 'legalName' => 'X'])->assertSessionHasErrors('data.name');
        $this->actingAs($editor)->put(route('website.update', 'clients'), ['data' => ['items' => 'A']])->assertSessionHasErrors('data');
        $this->assertDatabaseCount('site_sections', 0);
    }

    public function test_pictures_are_stored_but_scripts_and_svg_are_refused(): void
    {
        $dir = storage_path('framework/testing/uploads');
        config(['site.upload_dir' => $dir]);
        $editor = $this->person('marketing');

        foreach (['x.svg' => 'image/svg+xml', 'x.php' => 'text/x-php'] as $name => $mime) {
            $this->actingAs($editor)->postJson(route('website.upload'), ['file' => UploadedFile::fake()->create($name, 1, $mime)])->assertStatus(422);
        }

        $url = $this->actingAs($editor)->postJson(route('website.upload'), ['file' => UploadedFile::fake()->image('logo.png', 40, 40)])
            ->assertCreated()->json('url');
        $this->assertFileExists($dir.'/'.basename($url));
        File::deleteDirectory($dir);
    }

    public function test_the_contact_form_reaches_the_inbox_and_notifies_staff(): void
    {
        $reader = $this->person('sales');
        $form = ['name' => 'Asha', 'email' => 'asha@example.com', 'service' => 'Not sure yet', 'message' => 'We need a new website for our shop.', 'consent' => true];

        $this->postJson('/api/contact', ['consent' => false] + $form)->assertStatus(422);
        $this->postJson('/api/contact', $form)->assertCreated();
        $this->postJson('/api/contact', $form + ['website' => 'http://spam.example'])->assertCreated();

        $this->assertSame(1, ContactMessage::count());
        $this->assertSame(1, $reader->notifications()->count());

        $message = ContactMessage::firstOrFail();
        $this->actingAs($reader)->get('/messages')->assertOk()->assertSee('Asha');
        $this->actingAs($reader)->get(route('messages.show', $message))->assertOk();
        $this->actingAs($reader)->put(route('messages.update', $message), ['status' => 'replied'])->assertSessionHasNoErrors();
        $this->assertSame('replied', $message->fresh()->status);
    }

    public function test_the_contact_form_is_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->postJson('/api/contact', []);
        }

        $this->postJson('/api/contact', [])->assertStatus(429);
    }
}
