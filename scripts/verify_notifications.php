<?php

use App\Models\User;
use App\Models\Adoption;
use App\Models\Notification;
use App\Enums\RolesEnum;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Starting Notification Verification...\n";

// 1. Setup Users
$user = User::factory()->create(['role' => RolesEnum::OWNER->value, 'email' => 'testuser' . time() . '@example.com']);
$moderator = User::factory()->create(['role' => RolesEnum::MODERATOR->value, 'email' => 'testmod' . time() . '@example.com']);
$admin = User::factory()->create(['role' => RolesEnum::ADMIN->value, 'email' => 'testadmin' . time() . '@example.com']);

echo "Created User: {$user->id}, Mod: {$moderator->id}, Admin: {$admin->id}\n";

$notificationService = app(NotificationService::class);

// 2. Test: User creates Adoption -> Notify Mod & Admin
echo "\n--- Testing New Adoption Notification ---\n";
$adoption = Adoption::factory()->create([
    'user_id' => $user->id,
    'title' => 'Test Puppy',
    'moderation_status' => 'pending'
]);

$notificationService->notifyModeratorsOnNewAdoption($adoption);

$modNotif = Notification::where('user_id', $moderator->id)->where('type', 'adoption_pending')->latest()->first();
$adminNotif = Notification::where('user_id', $admin->id)->where('type', 'adoption_pending')->latest()->first();

if ($modNotif && $adminNotif) {
    echo "SUCCESS: Moderator and Admin received 'adoption_pending' notification.\n";
} else {
    echo "FAILURE: Missing notification. Mod: " . ($modNotif ? 'OK' : 'MISSING') . ", Admin: " . ($adminNotif ? 'OK' : 'MISSING') . "\n";
}

// 3. Test: Escalation -> Notify Admin
echo "\n--- Testing Escalation Notification ---\n";
$adoption->moderation_status = 'escalated';
$adoption->escalated_to = $admin->id;
$adoption->moderation_reason = 'Too cute to handle';
$adoption->escalated_at = now();
$adoption->save();

$notificationService->notifyAdminOnEscalatedAdoption($adoption);

$escalationNotif = Notification::where('user_id', $admin->id)->where('type', 'adoption_escalated')->latest()->first();
if ($escalationNotif && $escalationNotif->data['adoption_id'] == $adoption->id) {
    echo "SUCCESS: Admin received 'adoption_escalated' notification.\n";
} else {
    echo "FAILURE: Admin did not receive escalation notification.\n";
}

// 4. Test: Rejection -> Notify User
echo "\n--- Testing Rejection Notification ---\n";
$adoption->moderation_status = 'rejected';
$adoption->moderation_reason = 'Verification failed';
$adoption->save();

$notificationService->notifyUserOnAdoptionModerated($adoption);

$userNotif = Notification::where('user_id', $user->id)->where('type', 'adoption_moderated')->latest()->first();
if ($userNotif && str_contains($userNotif->body, 'Verification failed')) {
    echo "SUCCESS: User received rejection notification with reason.\n";
} else {
    echo "FAILURE: User did not receive rejection notification.\n";
}

// Cleanup
echo "\nCleaning up...\n";
$user->delete();
$moderator->delete();
$admin->delete();
$adoption->delete();
Notification::whereIn('user_id', [$user->id, $moderator->id, $admin->id])->delete();
echo "Done.\n";
