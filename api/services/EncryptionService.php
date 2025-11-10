<?php

class EncryptionService {
    private const CIPHER = 'aes-256-cbc';
    
    /**
     * Encrypt data using AES-256-CBC
     */
    public static function encrypt(string $data): string {
        $key = self::getKey();
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::CIPHER));
        
        $encrypted = openssl_encrypt($data, self::CIPHER, $key, 0, $iv);
        
        if ($encrypted === false) {
            throw new Exception('Encryption failed');
        }
        
        // Combine IV and encrypted data
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Decrypt data using AES-256-CBC
     */
    public static function decrypt(string $encryptedData): string {
        $key = self::getKey();
        $data = base64_decode($encryptedData);
        
        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        
        $decrypted = openssl_decrypt($encrypted, self::CIPHER, $key, 0, $iv);
        
        if ($decrypted === false) {
            throw new Exception('Decryption failed');
        }
        
        return $decrypted;
    }
    
    /**
     * Get encryption key from config
     */
    private static function getKey(): string {
        if (!defined('ENCRYPTION_KEY')) {
            throw new Exception('ENCRYPTION_KEY not defined in config');
        }
        
        // Hash the key to ensure it's the right length for AES-256
        return hash('sha256', ENCRYPTION_KEY, true);
    }
}
