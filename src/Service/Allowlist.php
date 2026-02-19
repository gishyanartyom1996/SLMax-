<?php

declare(strict_types=1);

namespace Npt\Service;

/**
 * Управляет списком разрешенных публичных ключей
 */
final class Allowlist implements AllowlistInterface
{
    private const ALLOWLIST_FILE = '.allowlist';

    public function __construct(
        private readonly string $baseDir
    ) {
    }

    /**
     * Добавляет публичный ключ в allowlist
     */
    public function add(string $publicKey): void
    {
        if (strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new \InvalidArgumentException('Invalid public key length');
        }
        
        $keys = $this->load();
        $hex = bin2hex($publicKey);
        
        if (!in_array($hex, $keys, strict: true)) {
            $keys[] = $hex;
            $this->save($keys);
        }
    }

    /**
     * Удаляет публичный ключ из allowlist
     */
    public function remove(string $publicKey): void
    {
        $keys = $this->load();
        $hex = bin2hex($publicKey);
        
        $keys = array_filter($keys, fn($k) => $k !== $hex);
        $this->save(array_values($keys));
    }

    /**
     * Проверяет наличие ключа в allowlist
     */
    public function isAllowed(string $publicKey): bool
    {
        $keys = $this->load();
        $hex = bin2hex($publicKey);
        
        return in_array($hex, $keys, strict: true);
    }

    /**
     * Возвращает все ключи из allowlist
     * 
     * @return array<string> Массив hex-представлений ключей
     */
    public function getAll(): array
    {
        return $this->load();
    }

    /**
     * Инициализирует allowlist с указанным публичным ключом
     */
    public function initialize(string $publicKey): void
    {
        if ($this->exists()) {
            throw new \RuntimeException('Allowlist already exists');
        }
        
        $this->add($publicKey);
    }

    /**
     * Проверяет существование файла allowlist
     */
    public function exists(): bool
    {
        return file_exists($this->getFilePath());
    }

    /**
     * @return array<string>
     */
    private function load(): array
    {
        $path = $this->getFilePath();
        
        if (!file_exists($path)) {
            return [];
        }
        
        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException("Failed to read allowlist from {$path}");
        }
        
        if ($content === '') {
            return [];
        }
        
        $keys = array_filter(
            array_map('trim', explode("\n", $content)),
            fn($k) => $k !== ''
        );
        
        return array_values($keys);
    }

    /**
     * @param array<string> $keys
     */
    private function save(array $keys): void
    {
        $path = $this->getFilePath();
        $content = implode("\n", $keys);
        
        if (file_put_contents($path, $content) === false) {
            throw new \RuntimeException("Failed to write allowlist to {$path}");
        }
        
        chmod($path, 0644);
    }

    private function getFilePath(): string
    {
        return $this->baseDir . '/' . self::ALLOWLIST_FILE;
    }
}

