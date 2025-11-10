<?php
/**
 * Routing System Test Script
 * 
 * Tests all routing functionality including:
 * - Auth endpoints (register, login, logout, me)
 * - Item CRUD endpoints
 * - Route parameter extraction
 * - Middleware protection
 * - 404 responses
 * - Error response format
 */

// Color output helpers
function colorOutput($text, $color = 'green') {
    $colors = [
        'green' => "\033[0;32m",
        'red' => "\033[0;31m",
        'yellow' => "\033[1;33m",
        'blue' => "\033[0;34m",
        'reset' => "\033[0m"
    ];
    return $colors[$color] . $text . $colors['reset'];
}

function testHeader($text) {
    echo "\n" . colorOutput("=== $text ===", 'blue') . "\n";
}

function testPass($text) {
    echo colorOutput("✓ PASS: $text", 'green') . "\n";
}

function testFail($text) {
    echo colorOutput("✗ FAIL: $text", 'red') . "\n";
}

function testInfo($text) {
    echo colorOutput("  → $text", 'yellow') . "\n";
}

// Test configuration
$baseUrl = 'http://localhost:8000/api';
$testResults = [
    'passed' => 0,
    'failed' => 0,
    'total' => 0
];

// Helper function to make HTTP requests
function makeRequest($method, $url, $data = null, $token = null) {
    $ch = curl_init($url);
    
    $headers = [
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_HEADER, true);
    
    if ($data !== null && in_array($method, ['POST', 'PUT', 'PATCH'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    
    curl_close($ch);
    
    return [
        'status' => $statusCode,
        'headers' => $headers,
        'body' => json_decode($body, true),
        'raw_body' => $body
    ];
}

// Test assertion helper
function assertTest($condition, $message, &$results) {
    $results['total']++;
    if ($condition) {
        $results['passed']++;
        testPass($message);
        return true;
    } else {
        $results['failed']++;
        testFail($message);
        return false;
    }
}

// Start testing
echo colorOutput("\n╔════════════════════════════════════════════════════════╗", 'blue') . "\n";
echo colorOutput("║     Laravel-Style Routing System Test Suite          ║", 'blue') . "\n";
echo colorOutput("╚════════════════════════════════════════════════════════╝", 'blue') . "\n";

// Test variables
$testEmail = 'test_' . time() . '@example.com';
$testPassword = 'TestPass123!';
$authToken = null;
$testItemId = null;

// ============================================================================
// Test 1: Auth Endpoints - Register
// ============================================================================
testHeader("Test 1: POST /auth/register");

$response = makeRequest('POST', "$baseUrl/auth/register", [
    'email' => $testEmail,
    'password' => $testPassword,
    'name' => 'Test User'
]);

assertTest($response['status'] === 200, "Register returns 200 status", $testResults);
assertTest(isset($response['body']['success']), "Response has 'success' field", $testResults);
assertTest($response['body']['success'] === true, "Registration successful", $testResults);
assertTest(isset($response['body']['data']['token']), "Response includes auth token", $testResults);
assertTest(isset($response['body']['data']['user']), "Response includes user data", $testResults);
assertTest($response['body']['data']['user']['email'] === $testEmail, "User email matches", $testResults);

if (isset($response['body']['data']['token'])) {
    $authToken = $response['body']['data']['token'];
    testInfo("Auth token captured: " . substr($authToken, 0, 20) . "...");
}

// ============================================================================
// Test 2: Auth Endpoints - Login
// ============================================================================
testHeader("Test 2: POST /auth/login");

$response = makeRequest('POST', "$baseUrl/auth/login", [
    'email' => $testEmail,
    'password' => $testPassword
]);

assertTest($response['status'] === 200, "Login returns 200 status", $testResults);
assertTest($response['body']['success'] === true, "Login successful", $testResults);
assertTest(isset($response['body']['data']['token']), "Response includes auth token", $testResults);
assertTest(isset($response['body']['data']['user']), "Response includes user data", $testResults);

// ============================================================================
// Test 3: Auth Endpoints - Get Current User (Protected)
// ============================================================================
testHeader("Test 3: GET /auth/me (with auth)");

$response = makeRequest('GET', "$baseUrl/auth/me", null, $authToken);

assertTest($response['status'] === 200, "Get current user returns 200 status", $testResults);
assertTest($response['body']['success'] === true, "Request successful", $testResults);
assertTest(isset($response['body']['data']['user']), "Response includes user data", $testResults);
assertTest($response['body']['data']['user']['email'] === $testEmail, "User email matches", $testResults);

// ============================================================================
// Test 4: Middleware Protection - Unauthorized Access
// ============================================================================
testHeader("Test 4: GET /auth/me (without auth)");

$response = makeRequest('GET', "$baseUrl/auth/me");

assertTest($response['status'] === 401, "Returns 401 for unauthorized access", $testResults);
assertTest(isset($response['body']['error']), "Response includes error object", $testResults);
assertTest($response['body']['success'] === false, "Success is false", $testResults);

// ============================================================================
// Test 5: Item CRUD - Create Item
// ============================================================================
testHeader("Test 5: POST /items (create)");

$response = makeRequest('POST', "$baseUrl/items", [
    'title' => 'Test Item',
    'description' => 'This is a test item',
    'status' => 'active'
], $authToken);

assertTest($response['status'] === 200, "Create item returns 200 status", $testResults);
assertTest(isset($response['body']['item']), "Response includes item data", $testResults);
assertTest($response['body']['item']['title'] === 'Test Item', "Item title matches", $testResults);
assertTest(isset($response['body']['item']['id']), "Item has ID", $testResults);

if (isset($response['body']['item']['id'])) {
    $testItemId = $response['body']['item']['id'];
    testInfo("Test item ID: $testItemId");
}

// ============================================================================
// Test 6: Item CRUD - List Items
// ============================================================================
testHeader("Test 6: GET /items (list)");

$response = makeRequest('GET', "$baseUrl/items", null, $authToken);

assertTest($response['status'] === 200, "List items returns 200 status", $testResults);
assertTest(isset($response['body']['items']), "Response includes items array", $testResults);
assertTest(is_array($response['body']['items']), "Items is an array", $testResults);
assertTest(count($response['body']['items']) > 0, "Items array is not empty", $testResults);

// ============================================================================
// Test 7: Route Parameter Extraction - Get Item by ID
// ============================================================================
testHeader("Test 7: GET /items/{id} (show)");

if ($testItemId) {
    $response = makeRequest('GET', "$baseUrl/items/$testItemId", null, $authToken);
    
    assertTest($response['status'] === 200, "Get item by ID returns 200 status", $testResults);
    assertTest(isset($response['body']['item']), "Response includes item data", $testResults);
    assertTest($response['body']['item']['id'] == $testItemId, "Item ID matches route parameter", $testResults);
    assertTest($response['body']['item']['title'] === 'Test Item', "Item data is correct", $testResults);
} else {
    testFail("Skipped - no test item ID available");
    $testResults['total']++;
    $testResults['failed']++;
}

// ============================================================================
// Test 8: Item CRUD - Update Item
// ============================================================================
testHeader("Test 8: PUT /items/{id} (update)");

if ($testItemId) {
    $response = makeRequest('PUT', "$baseUrl/items/$testItemId", [
        'title' => 'Updated Test Item',
        'description' => 'This item has been updated',
        'status' => 'inactive'
    ], $authToken);
    
    assertTest($response['status'] === 200, "Update item returns 200 status", $testResults);
    assertTest(isset($response['body']['item']), "Response includes updated item", $testResults);
    assertTest($response['body']['item']['title'] === 'Updated Test Item', "Item title was updated", $testResults);
    assertTest($response['body']['item']['status'] === 'inactive', "Item status was updated", $testResults);
} else {
    testFail("Skipped - no test item ID available");
    $testResults['total']++;
    $testResults['failed']++;
}

// ============================================================================
// Test 9: 404 Response - Undefined Route
// ============================================================================
testHeader("Test 9: GET /undefined/route (404)");

$response = makeRequest('GET', "$baseUrl/undefined/route", null, $authToken);

assertTest($response['status'] === 404, "Undefined route returns 404 status", $testResults);
assertTest(isset($response['body']['error']), "Response includes error object", $testResults);
assertTest($response['body']['success'] === false, "Success is false", $testResults);
assertTest(isset($response['body']['error']['code']), "Error has code field", $testResults);
assertTest($response['body']['error']['code'] === 'NOT_FOUND', "Error code is NOT_FOUND", $testResults);

// ============================================================================
// Test 10: 404 Response - Non-existent Item
// ============================================================================
testHeader("Test 10: GET /items/99999 (non-existent)");

$response = makeRequest('GET', "$baseUrl/items/99999", null, $authToken);

assertTest($response['status'] === 404, "Non-existent item returns 404 status", $testResults);
assertTest(isset($response['body']['error']), "Response includes error message", $testResults);

// ============================================================================
// Test 11: Middleware Protection - Items without Auth
// ============================================================================
testHeader("Test 11: GET /items (without auth)");

$response = makeRequest('GET', "$baseUrl/items");

assertTest($response['status'] === 401, "Returns 401 for unauthorized access", $testResults);
assertTest(isset($response['body']['error']), "Response includes error object", $testResults);
assertTest($response['body']['success'] === false, "Success is false", $testResults);

// ============================================================================
// Test 12: Item CRUD - Delete Item
// ============================================================================
testHeader("Test 12: DELETE /items/{id} (destroy)");

if ($testItemId) {
    $response = makeRequest('DELETE', "$baseUrl/items/$testItemId", null, $authToken);
    
    assertTest($response['status'] === 200, "Delete item returns 200 status", $testResults);
    assertTest(isset($response['body']['message']), "Response includes success message", $testResults);
    
    // Verify item is deleted
    $verifyResponse = makeRequest('GET', "$baseUrl/items/$testItemId", null, $authToken);
    assertTest($verifyResponse['status'] === 404, "Deleted item returns 404", $testResults);
} else {
    testFail("Skipped - no test item ID available");
    $testResults['total'] += 2;
    $testResults['failed'] += 2;
}

// ============================================================================
// Test 13: Auth Endpoints - Logout
// ============================================================================
testHeader("Test 13: POST /auth/logout");

$response = makeRequest('POST', "$baseUrl/auth/logout", null, $authToken);

assertTest($response['status'] === 200, "Logout returns 200 status", $testResults);
assertTest($response['body']['success'] === true, "Logout successful", $testResults);

// ============================================================================
// Test Summary
// ============================================================================
echo "\n" . colorOutput("╔════════════════════════════════════════════════════════╗", 'blue') . "\n";
echo colorOutput("║                    Test Summary                        ║", 'blue') . "\n";
echo colorOutput("╚════════════════════════════════════════════════════════╝", 'blue') . "\n\n";

echo "Total Tests: " . $testResults['total'] . "\n";
echo colorOutput("Passed: " . $testResults['passed'], 'green') . "\n";
echo colorOutput("Failed: " . $testResults['failed'], $testResults['failed'] > 0 ? 'red' : 'green') . "\n";

$percentage = $testResults['total'] > 0 ? round(($testResults['passed'] / $testResults['total']) * 100, 2) : 0;
echo "\nSuccess Rate: " . colorOutput("$percentage%", $percentage == 100 ? 'green' : 'yellow') . "\n\n";

if ($testResults['failed'] === 0) {
    echo colorOutput("🎉 All tests passed! The routing system is working correctly.", 'green') . "\n\n";
    exit(0);
} else {
    echo colorOutput("⚠️  Some tests failed. Please review the output above.", 'red') . "\n\n";
    exit(1);
}
