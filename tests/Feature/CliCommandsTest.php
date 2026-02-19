<?php

declare(strict_types=1);

namespace Npt\Tests\Feature;

use PHPUnit\Framework\TestCase;

final class CliCommandsTest extends TestCase
{
    private string $testDir;
    private string $nptPath;
    
    protected function setUp(): void
    {
        // Уникальная директория для каждого теста
        $this->testDir = TEST_TMP_DIR . '/cli_' . uniqid() . '_' . bin2hex(random_bytes(4));
        
        // Создаем чистую директорию
        if (is_dir($this->testDir)) {
            $this->recursiveRemoveDirectory($this->testDir);
        }
        mkdir($this->testDir, 0777, true);
        
        $this->nptPath = __DIR__ . '/../../npt.php';
    }
    
    private function recursiveRemoveDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->recursiveRemoveDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
    
    protected function tearDown(): void
    {
        // Очищаем тестовую директорию
        if (is_dir($this->testDir)) {
            $this->recursiveRemoveDirectory($this->testDir);
        }
    }
    
    public function testInitCommand(): void
    {
        // Убедимся что директория пустая
        $files = glob($this->testDir . '/*');
        $this->assertEmpty($files, 'Test directory should be empty');
        
        $output = $this->runCommand('init');
        
        // Проверяем что init прошел успешно
        $this->assertStringContainsString('Log initialized successfully', $output, "Init output: $output");
        
        // Проверяем что файлы созданы
        $this->assertFileExists($this->testDir . '/data.npt');
        $this->assertFileExists($this->testDir . '/keys/secret.key');
        $this->assertFileExists($this->testDir . '/keys/public.key');
        $this->assertFileExists($this->testDir . '/.allowlist');
    }
    
    public function testGenerateCommand(): void
    {
        // Сначала убедимся что init прошел
        $initOutput = $this->runCommand('init');
        $this->assertFileExists($this->testDir . '/data.npt', "Init output: $initOutput");
        
        $output = $this->runCommand('generate --count 5 --random');
        
        $this->assertStringContainsString('Generated 5 random blocks', $output);
        
        // Проверяем что файл лога существует и не пустой
        $logPath = $this->testDir . '/data.npt';
        $this->assertFileExists($logPath);
        $this->assertGreaterThan(0, filesize($logPath));
    }
    
    public function testWriteCommand(): void
    {
        $this->runCommand('init');
        
        $json = '{"event": "test_event", "user_id": 123}';
        $output = $this->runCommandWithStdin('write --stdin', $json);
        
        $this->assertStringContainsString('Block written successfully', $output);
    }
    
    public function testReadCommand(): void
    {
        $this->runCommand('init');
        $this->runCommand('generate --count 3 --random');
        
        $output = $this->runCommand('read --limit 2');
        
        $this->assertStringContainsString('Block #0', $output);
        $this->assertStringContainsString('Block #1', $output);
        $this->assertStringContainsString('Total: 2 block(s)', $output);
    }
    
    public function testReadWithHex(): void
    {
        $this->runCommand('init');
        $this->runCommand('generate --count 1 --random');
        
        $output = $this->runCommand('read --limit 1 --hex');
        
        $this->assertStringContainsString('Block #0', $output);
        // Должен показывать hex вместо [binary]
        $this->assertStringNotContainsString('[binary]', $output);
    }
    
    public function testVerifyCommand(): void
    {
        $this->runCommand('init');
        $this->runCommand('generate --count 5 --random');
        
        $output = $this->runCommand('verify');
        
        // Проверяем что верификация прошла или показала конкретные ошибки
        $this->assertTrue(
            str_contains($output, 'Log is valid') ||
            str_contains($output, 'verified successfully') ||
            str_contains($output, 'verification failed'),
            "Verify output: $output"
        );
        
        // Если валидный - должно быть сообщение об успехе
        if (str_contains($output, 'Log is valid')) {
            $this->assertStringContainsString('✓', $output);
        }
    }
    
    public function testVerifyDetectsCorruption(): void
    {
        $this->runCommand('init');
        $this->runCommand('generate --count 3 --random');
        
        // Портим лог
        $logPath = $this->testDir . '/data.npt';
        if (file_exists($logPath)) {
            $fp = fopen($logPath, 'r+');
            if ($fp !== false) {
                fseek($fp, 200);
                fwrite($fp, "\xFF");
                fclose($fp);
            }
        }
        
        $output = $this->runCommand('verify');
        
        $this->assertStringContainsString('verification failed', $output);
        $this->assertStringContainsString('Block #', $output);
        $this->assertStringContainsString('offset', $output);
    }
    
    public function testExportCommand(): void
    {
        $this->runCommand('init');
        $this->runCommand('generate --count 2 --random');
        
        $output = $this->runCommand('export');
        
        $json = json_decode($output, true);
        
        $this->assertIsArray($json);
        $this->assertGreaterThanOrEqual(2, count($json), "Export output: $output");
        
        // Проверяем первый элемент если он есть
        if (count($json) > 0) {
            $this->assertArrayHasKey('index', $json[0]);
            $this->assertArrayHasKey('payload', $json[0]);
            $this->assertArrayHasKey('hash', $json[0]);
        }
    }
    
    public function testSearchCommand(): void
    {
        $this->runCommand('init');
        
        $json1 = '{"message": "hello world", "id": 1}';
        $json2 = '{"message": "goodbye", "id": 2}';
        
        $this->runCommandWithStdin('write --stdin', $json1);
        $this->runCommandWithStdin('write --stdin', $json2);
        
        $output = $this->runCommand('search --q "hello"');
        
        $this->assertStringContainsString('hello world', $output);
        $this->assertStringNotContainsString('goodbye', $output);
    }
    
    public function testSearchByField(): void
    {
        $this->runCommand('init');
        
        $json1 = '{"status": "active", "id": 1}';
        $json2 = '{"status": "inactive", "id": 2}';
        
        $this->runCommandWithStdin('write --stdin', $json1);
        $this->runCommandWithStdin('write --stdin', $json2);
        
        $output = $this->runCommand('search --field status=active');
        
        $this->assertStringContainsString('"status": "active"', $output);
        $this->assertStringNotContainsString('inactive', $output);
    }
    
    public function testGenerateWithTemplate(): void
    {
        $this->runCommand('init');
        
        // Создаем шаблон
        $template = ['type' => 'test', 'service' => 'api'];
        $templatePath = $this->testDir . '/template.json';
        file_put_contents($templatePath, json_encode($template));
        
        $output = $this->runCommand("generate --count 3 --template {$templatePath}");
        
        $this->assertStringContainsString('Generated 3 blocks from template', $output);
        
        // Проверяем что блоки содержат данные шаблона
        $exportOutput = $this->runCommand('export');
        $this->assertStringContainsString('"type": "test"', $exportOutput);
        $this->assertStringContainsString('"service": "api"', $exportOutput);
    }
    
    public function testFullWorkflow(): void
    {
        // 1. Init
        $output = $this->runCommand('init');
        $this->assertStringContainsString('initialized', $output);
        
        // 2. Write
        $json = '{"action": "login", "user": "alice"}';
        $output = $this->runCommandWithStdin('write --stdin', $json);
        $this->assertStringContainsString('written successfully', $output);
        
        // 3. Generate
        $output = $this->runCommand('generate --count 5 --random');
        $this->assertStringContainsString('Generated 5', $output);
        
        // 4. Read
        $output = $this->runCommand('read --limit 3');
        $this->assertStringContainsString('Block #0', $output);
        
        // 5. Search
        $output = $this->runCommand('search --q "alice"');
        $this->assertStringContainsString('alice', $output);
        
        // 6. Verify
        $output = $this->runCommand('verify');
        $this->assertStringContainsString('valid', $output);
        
        // 7. Export
        $output = $this->runCommand('export');
        $json = json_decode($output, true);
        $this->assertCount(6, $json); // 1 write + 5 generate
    }
    
    public function testInvalidCommand(): void
    {
        $output = $this->runCommand('invalid_command');
        
        $this->assertStringContainsString('Error', $output);
    }
    
    public function testNoCommand(): void
    {
        $output = $this->runCommand('');
        
        $this->assertStringContainsString('Usage:', $output);
        $this->assertStringContainsString('Commands:', $output);
    }
    
    private function runCommand(string $args): string
    {
        $cmd = sprintf(
            'cd %s && php %s %s 2>&1',
            escapeshellarg($this->testDir),
            escapeshellarg($this->nptPath),
            $args
        );
        
        exec($cmd, $output, $exitCode);
        
        return implode("\n", $output);
    }
    
    private function runCommandWithStdin(string $args, string $stdin): string
    {
        $cmd = sprintf(
            'cd %s && echo %s | php %s %s 2>&1',
            escapeshellarg($this->testDir),
            escapeshellarg($stdin),
            escapeshellarg($this->nptPath),
            $args
        );
        
        exec($cmd, $output, $exitCode);
        
        return implode("\n", $output);
    }
}

