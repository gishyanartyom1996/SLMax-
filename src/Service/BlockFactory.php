<?php

declare(strict_types=1);

namespace Npt\Service;

use Npt\Domain\Block;
use Npt\Domain\BlockEncoder;
use Npt\Domain\BlockHasher;
use Npt\Domain\BlockSigner;
use Npt\Domain\KeyManagerInterface;
use Npt\Repository\LogWriterInterface;

/**
 * Сервис для создания блоков
 */
final class BlockFactory implements BlockFactoryInterface
{
    public function __construct(
        private readonly LogWriterInterface $writer,
        private readonly BlockHasher $hasher,
        private readonly BlockSigner $signer,
        private readonly BlockEncoder $encoder,
        private readonly KeyManagerInterface $keyManager
    ) {
    }

    /**
     * Создает новый блок с payload
     */
    public function createBlock(array $payload): Block
    {
        $timestamp = hrtime(as_number: true);
        $previousHash = $this->writer->getLastBlockHash();
        
        $payloadJson = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        
        $secretKey = $this->keyManager->loadSecretKey();
        $publicKey = $this->keyManager->loadPublicKey();
        
        $signature = $this->signer->sign(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payloadJson: $payloadJson,
            secretKey: $secretKey
        );
        
        // Создаем временный блок для вычисления хеша
        $tempBlock = new Block(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payload: $payload,
            publicKey: $publicKey,
            signature: $signature,
            hash: str_repeat("\x00", 32) // Временный хеш
        );
        
        $hash = $this->hasher->hashBlock($tempBlock, $this->encoder);
        
        return new Block(
            timestamp: $timestamp,
            previousHash: $previousHash,
            payload: $payload,
            publicKey: $publicKey,
            signature: $signature,
            hash: $hash
        );
    }
}

