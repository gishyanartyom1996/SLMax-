<?php

declare(strict_types=1);

namespace Npt\Service;

use Npt\Domain\KeyManagerInterface;
use Npt\Repository\LogWriterInterface;

/**
 * Сервис для записи блоков в лог
 */
final class WriteService implements WriteServiceInterface
{
    public function __construct(
        private readonly LogWriterInterface $writer,
        private readonly BlockFactoryInterface $factory,
        private readonly AllowlistInterface $allowlist,
        private readonly KeyManagerInterface $keyManager
    ) {
    }

    /**
     * Записывает блок с payload в лог
     * 
     * @throws \RuntimeException если ключ не в allowlist
     */
    public function write(array $payload): void
    {
        $publicKey = $this->keyManager->loadPublicKey();
        
        if (!$this->allowlist->isAllowed($publicKey)) {
            throw new \RuntimeException('Public key is not in allowlist');
        }
        
        $block = $this->factory->createBlock($payload);
        $this->writer->append($block);
    }
}

