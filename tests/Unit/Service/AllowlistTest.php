<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Service;

use Npt\Service\Allowlist;
use PHPUnit\Framework\TestCase;

final class AllowlistTest extends TestCase
{
    private string $testDir;
    private Allowlist $allowlist;
    
    protected function setUp(): void
    {
        $this->testDir = TEST_TMP_DIR . '/allowlist_' . uniqid();
        mkdir($this->testDir, 0777, true);
        $this->allowlist = new Allowlist($this->testDir);
    }
    
    protected function tearDown(): void
    {
        cleanupTestFiles($this->testDir);
        if (is_dir($this->testDir)) {
            rmdir($this->testDir);
        }
    }
    
    public function testAddAndIsAllowed(): void
    {
        $publicKey = random_bytes(32);
        
        $this->assertFalse($this->allowlist->isAllowed($publicKey));
        
        $this->allowlist->add($publicKey);
        
        $this->assertTrue($this->allowlist->isAllowed($publicKey));
    }
    
    public function testAddDuplicateKey(): void
    {
        $publicKey = random_bytes(32);
        
        $this->allowlist->add($publicKey);
        $this->allowlist->add($publicKey); // Добавляем второй раз
        
        $keys = $this->allowlist->getAll();
        
        // Должен быть только один ключ
        $this->assertCount(1, $keys);
    }
    
    public function testRemove(): void
    {
        $publicKey = random_bytes(32);
        
        $this->allowlist->add($publicKey);
        $this->assertTrue($this->allowlist->isAllowed($publicKey));
        
        $this->allowlist->remove($publicKey);
        $this->assertFalse($this->allowlist->isAllowed($publicKey));
    }
    
    public function testRemoveNonExistentKey(): void
    {
        $publicKey = random_bytes(32);
        
        // Не должно быть исключения
        $this->allowlist->remove($publicKey);
        
        $this->assertFalse($this->allowlist->isAllowed($publicKey));
    }
    
    public function testGetAll(): void
    {
        $key1 = random_bytes(32);
        $key2 = random_bytes(32);
        $key3 = random_bytes(32);
        
        $this->allowlist->add($key1);
        $this->allowlist->add($key2);
        $this->allowlist->add($key3);
        
        $keys = $this->allowlist->getAll();
        
        $this->assertCount(3, $keys);
        $this->assertContains(bin2hex($key1), $keys);
        $this->assertContains(bin2hex($key2), $keys);
        $this->assertContains(bin2hex($key3), $keys);
    }
    
    public function testInitialize(): void
    {
        $publicKey = random_bytes(32);
        
        $this->assertFalse($this->allowlist->exists());
        
        $this->allowlist->initialize($publicKey);
        
        $this->assertTrue($this->allowlist->exists());
        $this->assertTrue($this->allowlist->isAllowed($publicKey));
    }
    
    public function testInitializeThrowsIfAlreadyExists(): void
    {
        $publicKey = random_bytes(32);
        
        $this->allowlist->initialize($publicKey);
        
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Allowlist already exists');
        
        $this->allowlist->initialize($publicKey);
    }
    
    public function testInvalidPublicKeyLength(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid public key length');
        
        $this->allowlist->add('invalid');
    }
    
    public function testPersistence(): void
    {
        $publicKey = random_bytes(32);
        
        $this->allowlist->add($publicKey);
        
        // Создаем новый экземпляр Allowlist с тем же базовым каталогом
        $newAllowlist = new Allowlist($this->testDir);
        
        // Ключ должен быть загружен из файла
        $this->assertTrue($newAllowlist->isAllowed($publicKey));
    }
    
    public function testEmptyAllowlist(): void
    {
        $keys = $this->allowlist->getAll();
        $this->assertEmpty($keys);
        $this->assertFalse($this->allowlist->exists());
    }
}

