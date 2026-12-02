
<?php

/**
 * Mock Webhook Receiver
 * HMAC-SHA256 + One-time failure test for Laravel retry.
 */

$WEBHOOK_SECRET = 'my-test-secret-key-12345';

// Read raw request
$rawBody = file_get_contents('php://input');

$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
$eventId = $_SERVER['HTTP_X_EVENT_ID'] ?? '';
$timestamp = $_SERVER['HTTP_X_TIMESTAMP'] ?? '';

echo "=== Mock Webhook Receiver ===\n\n";
echo "Timestamp: {$timestamp}\n";
echo "Event ID: {$eventId}\n";

// Verify HMAC
$expectedSignature = hash_hmac('sha256', $rawBody, $WEBHOOK_SECRET);

if (empty($signature)) {
    http_response_code(400);
    exit("FAIL: No signature provided\n");
}

if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(401);
    exit("FAIL: Invalid signature\n");
}

echo "PASS: HMAC signature verified!\n";

// Validate JSON
$payload = json_decode($rawBody, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    exit("FAIL: Invalid JSON payload\n");
}

// TEMPORARY RETRY TEST
// First request returns 500; subsequent requests succeed.
$failFile = __DIR__ . '/fail-once.txt';

if (!file_exists($failFile)) {
    file_put_contents($failFile, 'failed');

    http_response_code(500);
    echo "TEST: Intentional HTTP 500. Laravel should retry.\n";
    exit;
}

echo "\n=== Webhook Payload ===\n";
echo json_encode($payload, JSON_PRETTY_PRINT) . "\n";

echo "\nPASS: Webhook received successfully after retry!\n";

http_response_code(200);
