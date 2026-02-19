<?php

declare(strict_types=1);

namespace Npt\Tests\Integration\Repository;

use Npt\Domain\Block;
use Npt\Domain\BlockEncoder;
use Npt\Repository\LogWriter;
use Npt\Repository\SearchEngine;
use PHPUnit\Framework\TestCase;

final class SearchEngineTest extends TestCase
{
    private string $testDir;
    private LogWriter $writer;
    private SearchEngine $searchEngine;
    private string $publicKey;
    
    protected function setUp(): void
    {
        $this->testDir = TEST_TMP_DIR . '/search_' . uniqid();
        mkdir($this->testDir, 0777, true);
        
        $encoder = new BlockEncoder();
        $this->writer = new LogWriter($this->testDir, $encoder);
        $this->searchEngine = new SearchEngine($this->testDir);
        $this->publicKey = random_bytes(32);
        
        $this->writer->createLog();
        $this->populateTestData();
    }
    
    protected function tearDown(): void
    {
        cleanupTestFiles($this->testDir);
        if (is_dir($this->testDir)) {
            rmdir($this->testDir);
        }
    }
    
    private function populateTestData(): void
    {
        $testBlocks = [
            ['id' => 1, 'message' => 'Hello World', 'status' => 'active', 'timestamp' => 1000],
            ['id' => 2, 'message' => 'Test Message', 'status' => 'inactive', 'timestamp' => 2000],
            ['id' => 3, 'message' => 'Hello PHP', 'status' => 'active', 'timestamp' => 3000],
            ['id' => 4, 'message' => 'Another Test', 'status' => 'active', 'timestamp' => 4000],
            ['id' => 5, 'message' => 'Final Entry', 'status' => 'completed', 'timestamp' => 5000],
        ];
        
        foreach ($testBlocks as $payload) {
            $block = new Block(
                timestamp: hrtime(as_number: true),
                previousHash: random_bytes(32),
                payload: $payload,
                publicKey: $this->publicKey,
                signature: random_bytes(64),
                hash: random_bytes(32)
            );
            
            $this->writer->append($block);
        }
    }
    
    public function testSearchByQuery(): void
    {
        $results = iterator_to_array($this->searchEngine->search(['query' => 'Hello']));
        
        $this->assertCount(2, $results);
        
        $messages = array_map(fn($b) => $b->payload['message'], $results);
        $this->assertContains('Hello World', $messages);
        $this->assertContains('Hello PHP', $messages);
    }
    
    public function testSearchByField(): void
    {
        $results = iterator_to_array($this->searchEngine->search(['field' => ['status' => 'active']]));
        
        $this->assertCount(3, $results);
        
        foreach ($results as $block) {
            $this->assertSame('active', $block->payload['status']);
        }
    }
    
    public function testSearchByFieldWithInteger(): void
    {
        $results = iterator_to_array($this->searchEngine->search(['field' => ['id' => 3]]));
        
        $this->assertCount(1, $results);
        $this->assertSame(3, $results[array_key_first($results)]->payload['id']);
    }
    
    public function testSearchByFieldNotFound(): void
    {
        $results = iterator_to_array($this->searchEngine->search(['field' => ['status' => 'nonexistent']]));
        
        $this->assertEmpty($results);
    }
    
    public function testSearchBySince(): void
    {
        $results = iterator_to_array($this->searchEngine->search(['since' => 0]));
        
        // Все блоки должны быть найдены (timestamp > 0)
        $this->assertCount(5, $results);
    }
    
    public function testSearchByUntil(): void
    {
        $results = iterator_to_array($this->searchEngine->search(['until' => hrtime(as_number: true) + 1000]));
        
        // Все блоки должны быть найдены (созданы до now + 1000)
        $this->assertCount(5, $results);
    }
    
    public function testSearchBySinceAndUntil(): void
    {
        // Добавляем блоки с конкретными timestamp
        $specificTime = 9000000000000;
        
        $block1 = new Block(
            timestamp: $specificTime,
            previousHash: random_bytes(32),
            payload: ['time' => 'first'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
        
        $block2 = new Block(
            timestamp: $specificTime + 1000,
            previousHash: random_bytes(32),
            payload: ['time' => 'second'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
        
        $block3 = new Block(
            timestamp: $specificTime + 2000,
            previousHash: random_bytes(32),
            payload: ['time' => 'third'],
            publicKey: random_bytes(32),
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
        
        $this->writer->append($block1);
        $this->writer->append($block2);
        $this->writer->append($block3);
        
        $results = iterator_to_array($this->searchEngine->search([
            'since' => $specificTime,
            'until' => $specificTime + 1500
        ]));
        
        $this->assertCount(2, $results);
    }
    
    public function testSearchByPublicKey(): void
    {
        $specificKey = random_bytes(32);
        
        $block = new Block(
            timestamp: hrtime(as_number: true),
            previousHash: random_bytes(32),
            payload: ['special' => true],
            publicKey: $specificKey,
            signature: random_bytes(64),
            hash: random_bytes(32)
        );
        
        $this->writer->append($block);
        
        $results = iterator_to_array($this->searchEngine->search(['pub' => $specificKey]));
        
        $this->assertCount(1, $results);
        $this->assertTrue($results[array_key_first($results)]->payload['special']);
    }
    
    public function testSearchWithMultipleCriteria(): void
    {
        $results = iterator_to_array($this->searchEngine->search([
            'query' => 'Test',
            'field' => ['status' => 'active']
        ]));
        
        $this->assertCount(1, $results);
        $this->assertSame('Another Test', $results[array_key_first($results)]->payload['message']);
    }
    
    public function testSearchEmptyLog(): void
    {
        $emptyDir = TEST_TMP_DIR . '/empty_' . uniqid();
        mkdir($emptyDir, 0777, true);
        
        $encoder = new BlockEncoder();
        $writer = new LogWriter($emptyDir, $encoder);
        $writer->createLog();
        
        $searchEngine = new SearchEngine($emptyDir);
        $results = iterator_to_array($searchEngine->search(['query' => 'test']));
        
        $this->assertEmpty($results);
        
        cleanupTestFiles($emptyDir);
        rmdir($emptyDir);
    }
    
    public function testSearchNoCriteria(): void
    {
        $results = iterator_to_array($this->searchEngine->search([]));
        
        // Без критериев должны вернуться все блоки
        $this->assertCount(5, $results);
    }
}

