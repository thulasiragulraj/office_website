<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once __DIR__ . '/../vendor/autoload.php';

// secret key (environment la store panna best practice)
$JWT_SECRET = "your_super_secret_key";  // Change this to long random string

function generate_jwt($user) {
    global $JWT_SECRET;

    $payload = [
        "iss" => "http://localhost",  // issuer
        "aud" => "http://localhost",  // audience
        "iat" => time(),              // issued at
        "exp" => time() + (60*60),    // expire in 1 hour
        "data" => [
            "id" => $user['id'],
            "username" => $user['username'],
            "role" => $user['role'],
            "employee_id" => $user["employee_id"] 
        ]
    ];

    return JWT::encode($payload, $JWT_SECRET, 'HS256');
}

function verify_jwt($token) {
    global $JWT_SECRET;
    return JWT::decode($token, new Key($JWT_SECRET, 'HS256'));
}
