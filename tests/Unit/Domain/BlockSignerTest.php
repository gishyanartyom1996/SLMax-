<?php

declare(strict_types=1);

namespace Npt\Tests\Unit\Domain;

use Npt\Domain\Block;
use Npt\Domain\BlockSigner;
use PHPUnit\Framework\TestCase;

final class BlockSignerTest extends TestCase
{
    private BlockSigner $signer;
    private string $secretKey;
    private string $publicKey;
    
    protected function setUp(): void
    {
        $this->signer = new BlockSigner();
        
        // Генерируем пару ключей для тестов
        $keyPair = sodium_crypto_sign_keypair();
        $this->secretKey = sodium_crypto_sign_secretkey($keyPair);
        $this->publicKey = sodium_crypto_sign_publickey($keyPair);
    }
    
    public function testSign(): void
    {
        $timestamp = 1234567890;
        $previousHash = random_bytes(32);
        $payloadJson = '{"test":"data"}';
        
        $signature = $this->signer->sign(
            $timestamp,
            $previousHash,
            $payloadJson,
            $this->secretKey
        );
        
        $this->assertSame(64, strlen($signature));
    }
    
    public function testSignWithInvalidSecretKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Secret key must be');
        
        $this->signer->sign(
            123,
            random_bytes(32),
            '{}',
            'invalid_key'
        );
    }
    
    public function testVerifySuccess(): void
    {
        $timestamp = 1234567890;
        $previousHash = random_bytes(32);
        $payload = ['test' => 'data'];
        $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        
        $signature = $this->signer->sign(
            $timestamp,
            $previousHash,
            $payloadJson,
            $this->secretKey
        );
        
        $block = new Block(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payload: $payload,
            publicKey: $this->publicKey,
            signature: $signature,
            hash: random_bytes(32)
        );
        
        $this->assertTrue($this->signer->verify($block));
    }
    
    public function testVerifyFailureWithWrongSignature(): void
    {
        $block = new Block(
            timestamp: 1234567890,
            previousHash: random_bytes(32),
            payload: ['test' => 'data'],
            publicKey: $this->publicKey,
            signature: random_bytes(64), // Случайная подпись
            hash: random_bytes(32)
        );
        
        $this->assertFalse($this->signer->verify($block));
    }
    
    public function testVerifyFailureWithWrongPublicKey(): void
    {
        $timestamp = 1234567890;
        $previousHash = random_bytes(32);
        $payloadJson = '{"test":"data"}';
        
        $signature = $this->signer->sign(
            $timestamp,
            $previousHash,
            $payloadJson,
            $this->secretKey
        );
        
        // Используем другой публичный ключ
        $wrongPublicKey = random_bytes(32);
        
        $block = new Block(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payload: json_decode($payloadJson, true),
            publicKey: $wrongPublicKey,
            signature: $signature,
            hash: random_bytes(32)
        );
        
        $this->assertFalse($this->signer->verify($block));
    }
    
    public function testVerifyFailureWithModifiedPayload(): void
    {
        $timestamp = 1234567890;
        $previousHash = random_bytes(32);
        $originalPayload = ['test' => 'data'];
        $payloadJson = json_encode($originalPayload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        
        $signature = $this->signer->sign(
            $timestamp,
            $previousHash,
            $payloadJson,
            $this->secretKey
        );
        
        // Изменяем payload
        $modifiedPayload = ['test' => 'modified'];
        
        $block = new Block(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payload: $modifiedPayload,
            publicKey: $this->publicKey,
            signature: $signature,
            hash: random_bytes(32)
        );
        
        $this->assertFalse($this->signer->verify($block));
    }
    
    public function testSignatureIsDeterministic(): void
    {
        $timestamp = 1234567890;
        $previousHash = random_bytes(32);
        $payloadJson = '{"test":"data"}';
        
        $signature1 = $this->signer->sign(
            $timestamp,
            $previousHash,
            $payloadJson,
            $this->secretKey
        );
        
        $signature2 = $this->signer->sign(
            $timestamp,
            $previousHash,
            $payloadJson,
            $this->secretKey
        );
        
        $this->assertSame($signature1, $signature2);
    }
    
    public function testDifferentDataProducesDifferentSignature(): void
    {
        $timestamp = 1234567890;
        $previousHash = random_bytes(32);
        
        $signature1 = $this->signer->sign(
            $timestamp,
            $previousHash,
            '{"test":"data1"}',
            $this->secretKey
        );
        
        $signature2 = $this->signer->sign(
            $timestamp,
            $previousHash,
            '{"test":"data2"}',
            $this->secretKey
        );
        
        $this->assertNotSame($signature1, $signature2);
    }
}

