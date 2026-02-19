<?php

declare(strict_types=1);

namespace Npt\Domain;

/**
 * Подписывает и верифицирует блоки используя Ed25519
 */
final class BlockSigner
{
    /**
     * Подписывает данные блока
     * 
     * Подпись создается от: sha256(TS | PREV | PAYLOAD)
     * 
     * @param int $timestamp
     * @param string $previousHash
     * @param string $payloadJson
     * @param string $secretKey 64-байтовый секретный ключ Ed25519
     * @return string 64-байтовая подпись
     */
    public function sign(
        int $timestamp,
        string $previousHash,
        string $payloadJson,
        string $secretKey
    ): string {
        if (strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new \InvalidArgumentException(
                'Secret key must be ' . SODIUM_CRYPTO_SIGN_SECRETKEYBYTES . ' bytes'
            );
        }
        
        $encoder = new BlockEncoder();
        $data = $encoder->encodeForSigning($timestamp, $previousHash, $payloadJson);
        $dataHash = hash('sha256', $data, binary: true);
        
        return sodium_crypto_sign_detached($dataHash, $secretKey);
    }

    /**
     * Верифицирует подпись блока
     * 
     * @param Block $block
     * @return bool
     */
    public function verify(Block $block): bool
    {
        $encoder = new BlockEncoder();
        $payloadJson = $block->getPayloadJson();
        
        $data = $encoder->encodeForSigning(
            $block->timestamp,
            $block->previousHash,
            $payloadJson
        );
        
        $dataHash = hash('sha256', $data, binary: true);
        
        try {
            return sodium_crypto_sign_verify_detached(
                $block->signature,
                $dataHash,
                $block->publicKey
            );
        } catch (\SodiumException $e) {
            return false;
        }
    }
}

