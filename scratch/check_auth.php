<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

$admin = User::where('email', 'admin@example.com')->first();
echo "Admin user found: " . ($admin ? 'YES' : 'NO') . "\n";
if ($admin) {
    echo "Is admin flag: " . ($admin->is_admin ? 'TRUE' : 'FALSE') . "\n";
    echo "Hash check for Password123: " . (Hash::check('Password123', $admin->password) ? 'MATCH' : 'MISMATCH') . "\n";
    echo "Auth attempt: " . (Auth::attempt(['email' => 'admin@example.com', 'password' => 'Password123']) ? 'SUCCESS' : 'FAIL') . "\n";
}

$user = User::where('email', 'user@example.com')->first();
echo "\nRegular user found: " . ($user ? 'YES' : 'NO') . "\n";
if ($user) {
    echo "Auth attempt: " . (Auth::attempt(['email' => 'user@example.com', 'password' => 'Password123']) ? 'SUCCESS' : 'FAIL') . "\n";
}
