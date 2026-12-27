<?php

use App\Console\Backup;
use App\Console\Reminders;
use App\Models\Offboarding;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountService;
use App\Support\Audit;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

// The only way to make the first administrator: no default account exists.
Artisan::command('app:create-admin', function () {
    $this->call('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

    $data = [
        'name' => text('Full name', required: true),
        'email' => text('Email', required: true),
        'password' => password('Password (at least 12 characters, letters and numbers)', required: true),
    ];

    $validator = Validator::make($data, [
        'name' => ['max:120'], 'email' => ['email', 'unique:users,email'],
        'password' => [Password::min(12)->letters()->numbers()],
    ]);

    if ($validator->fails()) {
        collect($validator->errors()->all())->each(fn ($e) => $this->error($e));

        return 1;
    }

    DB::transaction(function () use ($data) {
        $user = User::create($data + ['status' => 'active']);
        $user->roles()->attach(Role::whereIn('slug', ['system-administrator', 'employee'])->pluck('id'));
        Audit::log('user.first_admin_created', $user);
    });

    $this->info('Administrator created. Sign in at /login.');

    return 0;
})->purpose('Create an administrator account interactively');

Artisan::command('app:reminders', function (Reminders $reminders) {
    $this->info($reminders->run().' reminder(s) sent.');
})->purpose('Send due, overdue, approval and contract reminders');

Artisan::command('app:offboard', function (AccountService $accounts) {
    Offboarding::whereNull('completed_at')->whereDate('effective_on', '<=', today())->get()
        ->each(fn ($o) => $accounts->completeOffboarding($o));
})->purpose('Complete offboardings whose effective date has arrived');

Artisan::command('app:backup', function (Backup $backup) {
    $this->info('Backup written: '.$backup->run());
})->purpose('Write a compressed database backup');

// Needs one cron entry or Windows task running `php artisan schedule:run` each minute.
Schedule::command('app:offboard')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('app:reminders')->hourly()->withoutOverlapping();
Artisan::command('app:instagram-sync', function () {
    if (! \App\Support\Instagram::configured()) {
        return 0;
    }
    $error = \App\Support\Instagram::sync();
    $error ? $this->error($error) : $this->info('Instagram updated.');

    return $error ? 1 : 0;
})->purpose('Read followers and new posts from our Instagram account');

Schedule::command('app:instagram-sync')->hourly()->withoutOverlapping();
Schedule::command('app:backup')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('queue:prune-failed --hours=720')->daily();
