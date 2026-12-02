<?php
/**
 * Mock Webhook Receiver - Verifies HMAC-SHA256 signatures
 * 
 * Usage:
 *   php -S localhost:8080 mock-webhook-receiver.php
 * 
 * Then set your webhook endpoint URL to: http://localhost:8080
 */

// Your webhook secret (must match the one in your Laravel app)
$WEBHOOK_SECRET = 'my-test-secret-key-12345';

// Get raw POST body
$rawBody = file_get_contents('php://input');

// Get signature from header
$signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
$eventId = $_SERVER['HTTP_X_EVENT_ID'] ?? '';
$timestamp = $_SERVER['HTTP_X_TIMESTAMP'] ?? '';

echo "=== Mock Webhook Receiver ===\n\n";
echo "Timestamp: {$timestamp}\n";
echo "Event ID:  {$eventId}\n";
echo "Signature: {$signature}\n\n";

// Verify signature
$expectedSignature = hash_hmac('sha256', $rawBody, $WEBHOOK_SECRET);

if (empty($signature)) {
    http_response_code(400);
    echo "❌ FAIL: No signature provided\n";
    exit;
}

if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(401);
    echo "❌ FAIL: Invalid signature\n";
    echo "Expected: {$expectedSignature}\n";
    echo "Received: {$signature}\n";
    exit;
}

echo "✅ PASS: Signature verified!\n\n";

// Parse and display payload
$payload = json_decode($rawBody, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo "❌ FAIL: Invalid JSON payload\n";
    exit;
}

echo "=== Webhook Payload ===\n";
echo json_encode($payload, JSON_PRETTY_PRINT) . "\n\n";

// Display event details
if (isset($payload['type'])) {
    echo "Event Type: {$payload['type']}\n";
}
if (isset($payload['data']['sensor_id'])) {
    echo "Sensor ID:  {$payload['data']['sensor_id']}\n";
}
if (isset($payload['data']['value'])) {
    echo "Value:      {$payload['data']['value']}\n";
}
if (isset($payload['data']['threshold'])) {
    echo "Threshold:  {$payload['data']['threshold']}\n";
}

echo "\n✅ Webhook received and verified successfully!\n";

http_response_code(200);