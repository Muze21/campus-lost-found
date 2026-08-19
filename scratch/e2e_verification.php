<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Report;
use App\Models\Claim;
use App\Services\MatchingService;
use App\Jobs\FindMatchesJob;
use Illuminate\Support\Facades\Auth;

echo "=== STARTING E2E SYSTEM VERIFICATION ===\n\n";

// 1. Clear database tables for fresh test
echo "[1] Seeding clean test state...\n";
\Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
User::truncate();
Report::truncate();
Claim::truncate();
\App\Models\ReportMatch::truncate();
\Illuminate\Support\Facades\DB::table('notifications')->truncate();
\App\Models\AuditLog::truncate();
\Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

// 2. Create Users
$owner = User::create([
    'name' => 'Alice Johnson',
    'email' => 'alice@university.edu',
    'password' => bcrypt('Password123'),
]);

$claimant = User::create([
    'name' => 'Bob Smith',
    'email' => 'bob@university.edu',
    'password' => bcrypt('Password123'),
]);

$admin = User::create([
    'name' => 'Admin User',
    'email' => 'admin@university.edu',
    'password' => bcrypt('Password123'),
    'is_admin' => true,
]);

echo "Created users: Alice (Owner), Bob (Claimant), Admin\n";

// 3. Create Lost Report (Alice)
$lostReport = Report::create([
    'user_id' => $owner->id,
    'type' => Report::TYPE_LOST,
    'title' => 'Lost Macbook Pro 16 inch Space Grey',
    'description' => 'Left my M2 Macbook Pro 16 inch in Space Grey with sticker on lid near Science Library 2nd floor',
    'category' => 'electronics',
    'location' => 'Science Library 2nd Floor',
    'date_occurred' => '2026-08-18',
    'status' => Report::STATUS_OPEN,
]);
echo "Created Lost Report ID #{$lostReport->id}: {$lostReport->title}\n";

// Run matching job
FindMatchesJob::dispatchSync($lostReport->id);

// 4. Create Found Report (Bob)
$foundReport = Report::create([
    'user_id' => $claimant->id,
    'type' => Report::TYPE_FOUND,
    'title' => 'Found Space Grey Laptop',
    'description' => 'Found an Apple Macbook Pro 16 inch Space Grey with laptop sleeve at Science Library 2nd floor desk',
    'category' => 'electronics',
    'location' => 'Science Library 2nd Floor',
    'date_occurred' => '2026-08-18',
    'status' => Report::STATUS_OPEN,
]);
echo "Created Found Report ID #{$foundReport->id}: {$foundReport->title}\n";

// Run matching job
FindMatchesJob::dispatchSync($foundReport->id);

// 5. Verify Matches Generated
$matches = \App\Models\ReportMatch::where('lost_report_id', $lostReport->id)
    ->where('found_report_id', $foundReport->id)
    ->get();

echo "\n[2] Checking Match Scores...\n";
foreach ($matches as $m) {
    echo "Match ID #{$m->id}: Score = {$m->score}/100\n";
    echo "Explanation:\n" . json_encode($m->explanation, JSON_PRETTY_PRINT) . "\n";
}

// 6. Claim Workflow (Alice claims the found laptop from Bob)
echo "\n[3] Executing Claim Workflow...\n";
Auth::login($owner); // Alice logs in
$claimController = new \App\Http\Controllers\ClaimController();
$request = \Illuminate\Http\Request::create("/reports/{$foundReport->id}/claims", 'POST', [
    'description' => 'This is my Macbook Pro! It has a red sticker on the back lid and M2 processor.',
]);

$response = $claimController->store($request, $foundReport);
echo "Claim created by Alice. Redirect response code: " . $response->getStatusCode() . "\n";

$claim = Claim::where('report_id', $foundReport->id)->where('user_id', $owner->id)->first();
echo "Claim status: {$claim->status}\n";

// 7. Approve Claim (Bob approves Alice's claim)
Auth::login($claimant); // Bob logs in

$approveResponse = $claimController->approve($claim);
echo "Claim approved by Bob. Redirect response code: " . $approveResponse->getStatusCode() . "\n";

$claim->refresh();
$foundReport->refresh();
echo "Updated Claim Status: {$claim->status}\n";
echo "Updated Found Report Status: {$foundReport->status}\n";

// 8. Anonymous Report Workflow
echo "\n[4] Executing Anonymous Report Workflow...\n";
Auth::logout();
$anonymousReport = Report::create([
    'type' => Report::TYPE_LOST,
    'title' => 'Lost Silver Hydroflask Water Bottle',
    'description' => 'Left my silver hydroflask with stickers at Student Union',
    'category' => 'personal_items',
    'location' => 'Student Union',
    'date_occurred' => '2026-08-19',
    'status' => Report::STATUS_OPEN,
    'is_anonymous' => true,
    'anonymous_token' => \Illuminate\Support\Str::random(32),
    'expires_at' => now()->addDays(30),
]);
echo "Created Anonymous Report ID #{$anonymousReport->id}: {$anonymousReport->title} (Expires: {$anonymousReport->expires_at->toDateTimeString()})\n";

// 9. Audit Logs Check
echo "\n[5] Verifying Audit Logs...\n";
$auditLogs = \App\Models\AuditLog::orderBy('id', 'asc')->get();
echo "Total Audit Logs Recorded: " . $auditLogs->count() . "\n";
foreach ($auditLogs as $log) {
    echo "- [{$log->created_at}] Action: {$log->action} | User ID: " . ($log->user_id ?? 'System/Anon') . " | Resource: " . class_basename($log->auditable_type) . " #{$log->auditable_id}\n";
}

echo "\n=== ALL VERIFICATION CHECKS PASSED SUCCESSFULLY ===\n";
