<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** EXAMPLE DATA FOR DEVELOPMENT ONLY: one invented client for the demo project. */
class DemoClientSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo data is only for local development.');
        }

        $project = Project::where('code', 'DEMO-1')->first();
        $password = config('app.demo_password');

        if (! $project || ! $password) {
            throw new RuntimeException('Run DemoSeeder first and set DEMO_PASSWORD in .env.');
        }

        if (User::where('email', 'client@demo.test')->exists()) {
            return;
        }

        $client = Client::firstOrCreate(['name' => 'Example Client (Demo)']);
        $contact = new User(['name' => 'Demo Client', 'email' => 'client@demo.test', 'password' => $password, 'status' => 'active']);
        $contact->forceFill(['type' => 'client', 'client_id' => $client->id])->save();

        $project->update(['client_id' => $client->id, 'portal_visible' => true, 'portal_summary' => 'Example description written for the client.']);
        $manager = $project->manager_user_id;

        $project->updates()->create(['user_id' => $manager, 'title' => 'First screens ready (Demo)', 'body' => 'Example progress update.', 'progress' => 40, 'published_at' => now()]);
        $project->deliverables()->create(['user_id' => $manager, 'title' => 'Sign-in screen design (Demo)', 'description' => 'Example item to review.', 'status' => 'awaiting_client', 'submitted_at' => now()]);
    }
}
