
<?php

/**
 * Mock Webhook Receiver
 * HMAC-SHA256 signature verification.
 * Returns HTTP 200 for valid webhook requests.
 */

$WEBHOOK_SECRET = 'my-test-secret-key-12345';

// Read raw request body
$rawBody = file_get_contents('php://input');

// Read webhook headers
$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
$eventId = $_SERVER['HTTP_X_EVENT_ID'] ?? '';
$timestamp = $_SERVER['HTTP_X_TIMESTAMP'] ?? '';

// Verify signature
$expectedSignature = hash_hmac(
    'sha256',
    $rawBody,
    $WEBHOOK_SECRET
);

if (empty($signature)) {
    http_response_code(400);
    exit("FAIL: No signature provided\n");
}

if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(401);
    exit("FAIL: Invalid HMAC signature\n");
}

// Validate JSON
$payload = json_decode($rawBody, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    exit("FAIL: Invalid JSON payload\n");
}

// Successful webhook response
http_response_code(200);

echo "=== Mock Webhook Receiver ===\n";
echo "Event ID: {$eventId}\n";
echo "Timestamp: {$timestamp}\n";
echo "PASS: HMAC signature verified!\n";
echo "PASS: Valid JSON payload received!\n";

echo "\n=== Webhook Payload ===\n";
echo json_encode($payload, JSON_PRETTY_PRINT) . "\n";

echo "\nPASS: Webhook processed successfully!\n";
