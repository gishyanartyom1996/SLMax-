<?php

declare(strict_types=1);

namespace Npt;

use Npt\Controller\ExportController;
use Npt\Controller\GenerateController;
use Npt\Controller\InitController;
use Npt\Controller\ReadController;
use Npt\Controller\SearchController;
use Npt\Controller\VerifyController;
use Npt\Controller\WriteController;
use Npt\Domain\BlockEncoder;
use Npt\Domain\BlockHasher;
use Npt\Domain\BlockSigner;
use Npt\Domain\KeyManager;
use Npt\Repository\LogReader;
use Npt\Repository\LogVerifier;
use Npt\Repository\LogWriter;
use Npt\Repository\SearchEngine;
use Npt\Service\Allowlist;
use Npt\Service\BlockFactory;
use Npt\Service\GeneratorService;
use Npt\Service\InitService;
use Npt\Service\WriteService;
use Npt\Validator\ExportRequestValidator;
use Npt\Validator\GenerateRequestValidator;
use Npt\Validator\InitRequestValidator;
use Npt\Validator\ReadRequestValidator;
use Npt\Validator\SearchRequestValidator;
use Npt\Validator\VerifyRequestValidator;
use Npt\Validator\WriteRequestValidator;

/**
 * CLI Application - главный роутер команд
 */
final class Application
{
    public function __construct(
        private readonly string $baseDir
    ) {
    }

    /**
     * @param array<string> $argv
     */
    public function run(array $argv): void
    {
        if (count($argv) < 2) {
            $this->showUsage();
            exit(1);
        }
        
        $command = $argv[1];
        $args = array_slice($argv, 2);
        
        try {
            match ($command) {
                'init' => $this->executeInit($args),
                'write' => $this->executeWrite($args),
                'generate' => $this->executeGenerate($args),
                'read' => $this->executeRead($args),
                'verify' => $this->executeVerify($args),
                'export' => $this->executeExport($args),
                'search' => $this->executeSearch($args),
                default => throw new \InvalidArgumentException("Unknown command: {$command}")
            };
        } catch (\InvalidArgumentException $e) {
            echo "Error: {$e->getMessage()}\n";
            exit(1);
        } catch (\RuntimeException $e) {
            echo "Error: {$e->getMessage()}\n";
            exit(1);
        } catch (\Throwable $e) {
            echo "Fatal error: {$e->getMessage()}\n";
            echo $e->getTraceAsString() . "\n";
            exit(1);
        }
    }

    /**
     * @param array<string> $args
     */
    private function executeInit(array $args): void
    {
        $validator = new InitRequestValidator();
        $request = $validator->validate($args);
        
        $keyManager = new KeyManager($this->baseDir);
        $allowlist = new Allowlist($this->baseDir);
        $encoder = new BlockEncoder();
        $writer = new LogWriter($this->baseDir, $encoder);
        
        $service = new InitService($writer, $allowlist, $keyManager);
        $controller = new InitController($service);
        
        $controller->execute($request);
    }

    /**
     * @param array<string> $args
     */
    private function executeWrite(array $args): void
    {
        $validator = new WriteRequestValidator();
        $request = $validator->validate($args);
        
        $encoder = new BlockEncoder();
        $hasher = new BlockHasher();
        $signer = new BlockSigner();
        $keyManager = new KeyManager($this->baseDir);
        $writer = new LogWriter($this->baseDir, $encoder);
        $allowlist = new Allowlist($this->baseDir);
        
        $factory = new BlockFactory($writer, $hasher, $signer, $encoder, $keyManager);
        $service = new WriteService($writer, $factory, $allowlist, $keyManager);
        
        $controller = new WriteController($service);
        $controller->execute($request);
    }

    /**
     * @param array<string> $args
     */
    private function executeGenerate(array $args): void
    {
        $validator = new GenerateRequestValidator();
        $request = $validator->validate($args);
        
        $encoder = new BlockEncoder();
        $hasher = new BlockHasher();
        $signer = new BlockSigner();
        $keyManager = new KeyManager($this->baseDir);
        $writer = new LogWriter($this->baseDir, $encoder);
        $allowlist = new Allowlist($this->baseDir);
        
        $factory = new BlockFactory($writer, $hasher, $signer, $encoder, $keyManager);
        $writeService = new WriteService($writer, $factory, $allowlist, $keyManager);
        $service = new GeneratorService($writeService);
        
        $controller = new GenerateController($service);
        $controller->execute($request);
    }

    /**
     * @param array<string> $args
     */
    private function executeRead(array $args): void
    {
        $validator = new ReadRequestValidator();
        $request = $validator->validate($args);
        
        $reader = new LogReader($this->baseDir);
        $controller = new ReadController($reader);
        
        $controller->execute($request);
    }

    /**
     * @param array<string> $args
     */
    private function executeVerify(array $args): void
    {
        $validator = new VerifyRequestValidator();
        $request = $validator->validate($args);
        
        $encoder = new BlockEncoder();
        $hasher = new BlockHasher();
        $signer = new BlockSigner();
        $verifier = new LogVerifier($this->baseDir, $hasher, $signer, $encoder);
        
        $controller = new VerifyController($verifier);
        $controller->execute($request);
    }

    /**
     * @param array<string> $args
     */
    private function executeExport(array $args): void
    {
        $validator = new ExportRequestValidator();
        $request = $validator->validate($args);
        
        $reader = new LogReader($this->baseDir);
        $controller = new ExportController($reader);
        
        $controller->execute($request);
    }

    /**
     * @param array<string> $args
     */
    private function executeSearch(array $args): void
    {
        $validator = new SearchRequestValidator();
        $request = $validator->validate($args);
        
        $searchEngine = new SearchEngine($this->baseDir);
        $controller = new SearchController($searchEngine);
        
        $controller->execute($request);
    }

    private function showUsage(): void
    {
        echo <<<USAGE
NPT - Append-only Binary Log with Cryptographic Verification

Usage:
  php npt.php <command> [options]

Commands:
  init                           Initialize new log
  write --stdin                  Write block from stdin (JSON)
  generate --count N [options]   Generate N test blocks
    --random                     Generate random data (default)
    --template <path>            Use JSON template
  read [options]                 Read blocks
    --from <offset>              Start from block index (default: 0)
    --limit <count>              Limit number of blocks
    --hex                        Show binary data as hex
  verify                         Verify log integrity
  export                         Export all blocks as JSON
  search [options]               Search blocks
    --q <substring>              Text search in payload
    --field <key=value>          Search by field
    --since <timestamp>          From timestamp
    --until <timestamp>          Until timestamp
    --pub <hex>                  Filter by public key

Examples:
  php npt.php init
  echo '{"message":"hello"}' | php npt.php write --stdin
  php npt.php generate --count 5 --random
  php npt.php read --limit 10 --hex
  php npt.php verify
  php npt.php search --q "hello" --since 1234567890

USAGE;
    }
}

