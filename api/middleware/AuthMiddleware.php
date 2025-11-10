<?php

class AuthMiddleware {
    /**
     * Authenticate user from request headers
     * Returns user data if authenticated, null otherwise
     */
    public static function authenticate(): ?array {
        error_log("[AuthMiddleware] Starting authentication");
        error_log("[AuthMiddleware] Request method: " . $_SERVER['REQUEST_METHOD']);
        error_log("[AuthMiddleware] Request URI: " . $_SERVER['REQUEST_URI']);
        
        $token = self::getTokenFromRequest();
        
        if (!$token) {
            error_log("[AuthMiddleware] No token found in request");
            return null;
        }
        
        error_log("[AuthMiddleware] Token found: " . substr($token, 0, 20) . "...");
        
        try {
            $user = self::validateToken($token);
            
            if ($user) {
                error_log("[AuthMiddleware] Token validated successfully for user ID: " . $user['id']);
            } else {
                error_log("[AuthMiddleware] Token validation returned null");
            }
            
            return $user;
        } catch (Exception $e) {
            error_log("[AuthMiddleware] Token validation exception: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Require authentication - throws exception if not authenticated
     */
    public static function requireAuth(): array {
        error_log("[AuthMiddleware] requireAuth called");
        
        $user = self::authenticate();
        
        if (!$user) {
            error_log("[AuthMiddleware] Authentication failed - throwing 401");
            throw new Exception('Authentication required', 401);
        }
        
        error_log("[AuthMiddleware] Authentication successful for user ID: " . $user['id']);
        return $user;
    }
    
    /**
     * Generate JWT token for user
     */
    public static function generateToken(int $userId): string {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'user_id' => $userId,
            'exp' => time() + JWT_EXPIRATION
        ]);
        
        $base64UrlHeader = self::base64UrlEncode($header);
        $base64UrlPayload = self::base64UrlEncode($payload);
        
        $signature = hash_hmac(
            'sha256',
            $base64UrlHeader . "." . $base64UrlPayload,
            JWT_SECRET,
            true
        );
        $base64UrlSignature = self::base64UrlEncode($signature);
        
        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }
    
    /**
     * Validate JWT token
     */
    public static function validateToken(string $token): ?array {
        error_log("[AuthMiddleware] Validating token, length: " . strlen($token));
        
        // Check if token is empty or too short
        if (empty($token) || strlen($token) < 10) {
            error_log("[AuthMiddleware] Token is empty or too short");
            throw new Exception('Invalid token format', 401);
        }
        
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            error_log("[AuthMiddleware] Invalid token format - expected 3 parts, got " . count($parts));
            throw new Exception('Malformed token', 401);
        }
        
        list($base64UrlHeader, $base64UrlPayload, $base64UrlSignature) = $parts;
        
        // Verify each part is not empty
        if (empty($base64UrlHeader) || empty($base64UrlPayload) || empty($base64UrlSignature)) {
            error_log("[AuthMiddleware] Token has empty parts");
            throw new Exception('Malformed token', 401);
        }
        
        try {
            // Verify signature
            $signature = self::base64UrlDecode($base64UrlSignature);
            $expectedSignature = hash_hmac(
                'sha256',
                $base64UrlHeader . "." . $base64UrlPayload,
                JWT_SECRET,
                true
            );
            
            if (!hash_equals($signature, $expectedSignature)) {
                error_log("[AuthMiddleware] Token signature verification failed");
                throw new Exception('Invalid token signature', 401);
            }
            
            error_log("[AuthMiddleware] Token signature verified");
            
            // Decode payload
            $payload = json_decode(self::base64UrlDecode($base64UrlPayload), true);
            
            if (!$payload || !is_array($payload)) {
                error_log("[AuthMiddleware] Failed to decode token payload or payload is not array");
                throw new Exception('Invalid token payload', 401);
            }
            
            if (!isset($payload['user_id'])) {
                error_log("[AuthMiddleware] Token payload missing user_id");
                throw new Exception('Invalid token payload', 401);
            }
            
            error_log("[AuthMiddleware] Token payload decoded: user_id=" . $payload['user_id']);
            
            // Check expiration
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                error_log("[AuthMiddleware] Token expired - exp: " . $payload['exp'] . ", now: " . time());
                throw new Exception('Token expired', 401);
            }
            
            error_log("[AuthMiddleware] Token is valid and not expired");
            
            return [
                'id' => (int)$payload['user_id']
            ];
            
        } catch (Exception $e) {
            if ($e->getCode() === 401) {
                throw $e; // Re-throw auth exceptions
            }
            error_log("[AuthMiddleware] Token validation error: " . $e->getMessage());
            throw new Exception('Token validation failed', 401);
        }
    }
    
    /**
     * Get token from request headers
     */
    private static function getTokenFromRequest(): ?string {
        $headers = getallheaders();
        
        // Handle case-insensitive headers
        $headers = array_change_key_case($headers, CASE_LOWER);
        
        error_log("[AuthMiddleware] All request headers: " . json_encode($headers));
        
        if (isset($headers['authorization'])) {
            $auth = $headers['authorization'];
            error_log("[AuthMiddleware] Authorization header found: " . substr($auth, 0, 30) . "...");
            
            if (preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) {
                $token = trim($matches[1]);
                error_log("[AuthMiddleware] Bearer token extracted, length: " . strlen($token));
                error_log("[AuthMiddleware] Token preview: " . substr($token, 0, 50) . "...");
                return $token;
            } else {
                error_log("[AuthMiddleware] Authorization header doesn't match Bearer pattern: " . $auth);
            }
        } else {
            error_log("[AuthMiddleware] No Authorization header found");
            error_log("[AuthMiddleware] Available headers: " . implode(', ', array_keys($headers)));
        }
        
        return null;
    }
    
    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    /**
     * Base64 URL decode
     */
    private static function base64UrlDecode(string $data): string {
        // Add padding if needed
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        
        if ($decoded === false) {
            throw new Exception('Invalid base64 encoding');
        }
        
        return $decoded;
    }
}
