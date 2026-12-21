<?php
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$user = \App\Models\User::where("email", "kasir@arkin.com")->first();
if (!$user) {
    echo "Kasir user not found!\n";
    exit(1);
}

// Create a request to /products
$request = Illuminate\Http\Request::create("/products", "GET");
$request->setUserResolver(function () use ($user) {
    return $user;
});

// Since we bypass the normal auth session, we need to bind the user
auth()->login($user);

$response = $kernel->handle($request);
echo "Status Code for /products as Kasir: " . $response->getStatusCode() . "\n";
