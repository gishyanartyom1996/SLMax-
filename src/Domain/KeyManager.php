<?php

declare(strict_types=1);

namespace Npt\Domain;

/**
 * Управляет криптографическими ключами Ed25519
 */
final class KeyManager implements KeyManagerInterface
{
    private const KEYS_DIR = 'keys';
    private const SECRET_KEY_FILE = 'secret.key';
    private const PUBLIC_KEY_FILE = 'public.key';

    public function __construct(
        private readonly string $baseDir
    ) {
    }

    /**
     * Генерирует новую пару ключей и сохраняет их
     * 
     * @return array{secret: string, public: string}
     */
    public function generateKeyPair(): array
    {
        $keyPair = sodium_crypto_sign_keypair();
        
        $secretKey = sodium_crypto_sign_secretkey($keyPair);
        $publicKey = sodium_crypto_sign_publickey($keyPair);
        
        $this->ensureKeysDirectory();
        
        $secretPath = $this->getSecretKeyPath();
        $publicPath = $this->getPublicKeyPath();
        
        if (file_put_contents($secretPath, $secretKey) === false) {
            throw new \RuntimeException("Failed to write secret key to {$secretPath}");
        }
        
        if (file_put_contents($publicPath, $publicKey) === false) {
            throw new \RuntimeException("Failed to write public key to {$publicPath}");
        }
        
        // Устанавливаем права доступа
        chmod($secretPath, 0600);
        chmod($publicPath, 0644);
        
        return [
            'secret' => $secretKey,
            'public' => $publicKey,
        ];
    }

    /**
     * Загружает секретный ключ
     */
    public function loadSecretKey(): string
    {
        $path = $this->getSecretKeyPath();
        
        if (!file_exists($path)) {
            throw new \RuntimeException("Secret key not found at {$path}");
        }
        
        $key = file_get_contents($path);
        
        if ($key === false) {
            throw new \RuntimeException("Failed to read secret key from {$path}");
        }
        
        if (strlen($key) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new \RuntimeException('Invalid secret key length');
        }
        
        return $key;
    }

    /**
     * Загружает публичный ключ
     */
    public function loadPublicKey(): string
    {
        $path = $this->getPublicKeyPath();
        
        if (!file_exists($path)) {
            throw new \RuntimeException("Public key not found at {$path}");
        }
        
        $key = file_get_contents($path);
        
        if ($key === false) {
            throw new \RuntimeException("Failed to read public key from {$path}");
        }
        
        if (strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new \RuntimeException('Invalid public key length');
        }
        
        return $key;
    }

    /**
     * Проверяет существование ключей
     */
    public function keysExist(): bool
    {
        return file_exists($this->getSecretKeyPath()) 
            && file_exists($this->getPublicKeyPath());
    }

    private function ensureKeysDirectory(): void
    {
        $dir = $this->baseDir . '/' . self::KEYS_DIR;
        
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0700, recursive: true)) {
                throw new \RuntimeException("Failed to create keys directory: {$dir}");
            }
        }
    }

    private function getSecretKeyPath(): string
    {
        return $this->baseDir . '/' . self::KEYS_DIR . '/' . self::SECRET_KEY_FILE;
    }

    private function getPublicKeyPath(): string
    {
        return $this->baseDir . '/' . self::KEYS_DIR . '/' . self::PUBLIC_KEY_FILE;
    }
}

