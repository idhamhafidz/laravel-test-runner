<?php

namespace IdhamSumitro\LaravelTestRunner\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class TestRunnerController extends Controller
{
    /**
     * Display the test runner interface
     */
    public function index()
    {
        $this->checkEnvironment();

        $tests = $this->getAvailableTests();

        return view('test-runner::index', compact('tests'));
    }

    /**
     * Run a specific test
     */
    public function runTest(Request $request)
    {
        $this->checkEnvironment();

        $testPath = $request->input('test_path');
        $testMethod = $request->input('test_method');

        if (!$this->isValidTestPath($testPath)) {
            return response()->json(['error' => 'Invalid test path'], 400);
        }

        try {
            $command = $this->buildTestCommand($testPath, $testMethod);
            $process = $this->createTestProcess($command);
            $process->run();

            $output = $process->getOutput();
            $errorOutput = $process->getErrorOutput();
            $isSuccessful = $process->isSuccessful();

            $results = $this->parseTestOutput($output . $errorOutput, $testPath);

            $cleanOutput = $this->cleanOutput($output . $errorOutput);
            $cleanResults = json_decode(json_encode($results, JSON_INVALID_UTF8_SUBSTITUTE), true);

            return response()->json([
                'success' => $isSuccessful,
                'output' => $cleanOutput,
                'results' => $cleanResults,
                'exitCode' => $process->getExitCode()
            ], 200, ['Content-Type' => 'application/json; charset=utf-8']);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $this->cleanOutput($e->getMessage()),
                'results' => ['total' => 0, 'passed' => 0, 'failed' => 0, 'errors' => 1]
            ], 500);
        }
    }

    /**
     * Get method source code
     */
    public function getMethodCode(Request $request)
    {
        $this->checkEnvironment();

        $testPath = $request->input('test_path');
        $methodName = $request->input('method_name');

        if (!$testPath || !$methodName || !$this->isValidTestPath($testPath)) {
            return response()->json(['error' => 'Invalid parameters'], 400);
        }

        try {
            $fullPath = base_path($testPath);
            $content = File::get($fullPath);
            $methodInfo = $this->extractMethodCode($content, $methodName);

            if (!$methodInfo) {
                return response()->json(['error' => "Method '{$methodName}' not found"], 404);
            }

            return response()->json([
                'success' => true,
                'code' => $methodInfo['code'],
                'start_line' => $methodInfo['start_line'],
                'end_line' => $methodInfo['end_line'],
                'method_name' => $methodName,
                'test_path' => $testPath,
            ])->header('Cache-Control', 'no-cache, no-store, must-revalidate');

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Check if environment allows test runner
     */
    protected function checkEnvironment(): void
    {
        $allowedEnvironments = config('test-runner.allowed_environments', ['local', 'development']);

        if (!in_array(config('app.env'), $allowedEnvironments)) {
            abort(403, 'Test runner is only available in allowed environments');
        }
    }

    /**
     * Get available tests
     */
    protected function getAvailableTests(): array
    {
        $tests = [];
        $testDirectory = config('test-runner.test_directory', 'tests');
        $directoryNumber = 0;

        $testTypes = ['Feature', 'Unit'];

        foreach ($testTypes as $type) {
            $testPath = base_path($testDirectory . '/' . $type);
            if (File::exists($testPath)) {
                $typeTests = $this->scanTestDirectoryWithNumbering($testPath, $type, $directoryNumber);
                $tests = array_merge($tests, $typeTests);
            }
        }

        return $tests;
    }

    /**
     * Scan test directory and assign numbers
     */
    protected function scanTestDirectoryWithNumbering(string $path, string $type, int &$directoryNumber): array
    {
        $tests = [];
        $directories = [];

        $files = File::allFiles($path);

        foreach ($files as $file) {
            if ($this->isTestFile($file)) {
                $relativePath = str_replace(base_path() . '/', '', $file->getPathname());
                $subdirectory = $this->getSubdirectory($relativePath, $type);

                if (!isset($directories[$subdirectory])) {
                    $directories[$subdirectory] = [];
                }

                $directories[$subdirectory][] = $file;
            }
        }

        ksort($directories);

        foreach ($directories as $subdirectory => $dirFiles) {
            $directoryNumber++;
            $fileNumber = 0;

            usort($dirFiles, function($a, $b) {
                return strcmp($a->getFilename(), $b->getFilename());
            });

            foreach ($dirFiles as $file) {
                $fileNumber++;
                $relativePath = str_replace(base_path() . '/', '', $file->getPathname());
                $className = $this->getClassNameFromFile($file->getPathname());
                $methods = $this->getTestMethods($file->getPathname());
                $usesDatabase = $this->checkIfTestUsesDatabase($file->getPathname());

                $displayName = sprintf('%d.%d %s', $directoryNumber, $fileNumber, $file->getFilenameWithoutExtension());
                if ($subdirectory) {
                    $displayName = sprintf('%d.%d %s/%s', $directoryNumber, $fileNumber, $subdirectory, $file->getFilenameWithoutExtension());
                }

                $tests[] = [
                    'name' => $file->getFilenameWithoutExtension(),
                    'displayName' => $displayName,
                    'path' => $relativePath,
                    'type' => $type,
                    'className' => $className,
                    'methods' => $methods,
                    'usesDatabase' => $usesDatabase,
                    'namespace' => $this->getNamespaceFromFile($file->getPathname()),
                    'directoryNumber' => $directoryNumber,
                    'fileNumber' => $fileNumber,
                    'subdirectory' => $subdirectory
                ];
            }
        }

        return $tests;
    }

    /**
     * Build test command
     */
    protected function buildTestCommand(string $testPath, ?string $testMethod = null): array
    {
        $useSail = config('test-runner.use_sail', false);
        $baseCommand = config('test-runner.test_command', './vendor/bin/phpunit');

        $isInsideSail = file_exists('/.dockerenv') || getenv('SAIL_XDEBUG_MODE') !== false;

        if ($useSail && !$isInsideSail) {
            $command = ['./vendor/bin/sail', 'test', $testPath, '--no-coverage'];
        } else {
            $command = explode(' ', $baseCommand);
            $command[] = $testPath;
            $command[] = '--no-coverage';
            $command[] = '--env=testing';
        }

        if ($testMethod) {
            $command[] = '--filter';
            $command[] = $testMethod;
        }

        return $command;
    }

    /**
     * Create test process
     */
    protected function createTestProcess(array $command): Process
    {
        $env = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => config('test-runner.database.test_database_suffix', 'laravel_test'),
            'SESSION_DRIVER' => 'array',
            'CACHE_DRIVER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
        ];

        $process = new Process($command, base_path(), $env);
        $process->setTimeout(config('test-runner.timeout', 60));

        return $process;
    }

    /**
     * Helper methods (extracted from original controller)
     */
    protected function isTestFile($file): bool
    {
        $patterns = config('test-runner.test_patterns', ['*Test.php', 'Test*.php']);

        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $file->getFilename())) {
                return $file->getExtension() === 'php';
            }
        }

        return false;
    }

    protected function getSubdirectory(string $relativePath, string $type): string
    {
        $pathParts = explode('/', $relativePath);
        array_shift($pathParts); // Remove 'tests'
        array_shift($pathParts); // Remove 'Feature' or 'Unit'
        array_pop($pathParts); // Remove filename

        return empty($pathParts) ? '' : implode('/', $pathParts);
    }

    protected function isValidTestPath(string $path): bool
    {
        $fullPath = base_path($path);
        $testsPath = base_path(config('test-runner.test_directory', 'tests'));

        return str_starts_with($fullPath, $testsPath) &&
               File::exists($fullPath) &&
               str_ends_with($path, 'Test.php');
    }

    protected function getClassNameFromFile(string $filePath): ?string
    {
        $content = File::get($filePath);
        if (preg_match('/class\s+(\w+)/', $content, $matches)) {
            return $matches[1];
        }
        return null;
    }

    protected function getNamespaceFromFile(string $filePath): ?string
    {
        $content = File::get($filePath);
        if (preg_match('/namespace\s+([^;]+)/', $content, $matches)) {
            return $matches[1];
        }
        return null;
    }

    protected function getTestMethods(string $filePath): array
    {
        $content = File::get($filePath);
        $methods = [];

        preg_match_all('/public\s+function\s+(test\w+)\s*\(/', $content, $matches);
        if (!empty($matches[1])) {
            $methods = array_merge($methods, $matches[1]);
        }

        preg_match_all('/\/\*\*[^\/]*@test[^\/]*\*\/\s*public\s+function\s+(\w+)\s*\(/s', $content, $matches);
        if (!empty($matches[1])) {
            $methods = array_merge($methods, $matches[1]);
        }

        return array_unique($methods);
    }

    protected function checkIfTestUsesDatabase(string $filePath): bool
    {
        $content = File::get($filePath);

        $databaseIndicators = [
            'RefreshDatabase', 'DatabaseTransactions', 'DatabaseMigrations',
            '\$this->assertDatabaseHas', '\$this->assertDatabaseMissing',
            'factory(', '::factory(', 'DB::', 'Schema::'
        ];

        foreach ($databaseIndicators as $indicator) {
            if (str_contains($content, $indicator)) {
                return true;
            }
        }

        return false;
    }

    protected function parseTestOutput(string $output, ?string $testPath = null): array
    {
        $results = [
            'total' => 0, 'passed' => 0, 'failed' => 0, 'errors' => 0, 'skipped' => 0,
            'assertions' => 0, 'method_results' => []
        ];

        // Clean output and parse results
        $cleanOutput = preg_replace('/\x1B\[[0-9;]*m/', '', $output);
        $lines = explode("\n", $cleanOutput);

        foreach ($lines as $line) {
            if (preg_match('/^\s*(.)\s+(.+?)\s+\d+\.\d+s\s*$/u', $line, $matches) ||
                preg_match('/^\s*(.)\s+(.+?)\s*$/u', $line, $matches)) {

                $symbol = $matches[1];
                $description = trim($matches[2]);

                if ($symbol === '✓') {
                    $status = 'passed';
                } elseif ($symbol === '⨯') {
                    $status = 'failed';
                } else {
                    continue;
                }

                $methodName = 'test_' . str_replace(' ', '_', strtolower($description));
                $results['method_results'][$methodName] = $status;
            }
        }

        // Parse summary
        if (preg_match('/Tests:\s+(\d+)\s+passed/', $output, $matches)) {
            $results['passed'] = (int)$matches[1];
            $results['total'] = $results['passed'];
        }

        if (preg_match('/(\d+)\s+failed/', $output, $matches)) {
            $results['failed'] = (int)$matches[1];
            $results['total'] += $results['failed'];
        }

        if (preg_match('/(\d+)\s+errors?/', $output, $matches)) {
            $results['errors'] = (int)$matches[1];
            $results['total'] += $results['errors'];
        }

        if (preg_match('/\((\d+)\s+assertions?\)/', $output, $matches)) {
            $results['assertions'] = (int)$matches[1];
        }

        return $results;
    }

    protected function extractMethodCode(string $content, string $methodName): ?array
    {
        $lines = explode("\n", $content);
        $methodStartLine = null;
        $methodEndLine = null;
        $braceCount = 0;
        $inMethod = false;
        $methodCode = [];

        foreach ($lines as $lineNumber => $line) {
            $lineNum = $lineNumber + 1;

            if (!$inMethod && preg_match('/public\s+function\s+' . preg_quote($methodName, '/') . '\s*\(/', $line)) {
                $methodStartLine = $lineNum;
                $inMethod = true;
                $methodCode[] = $line;
                $braceCount += substr_count($line, '{') - substr_count($line, '}');

                if ($braceCount === 0 && strpos($line, '{') !== false) {
                    $methodEndLine = $lineNum;
                    break;
                }
                continue;
            }

            if ($inMethod) {
                $methodCode[] = $line;
                $braceCount += substr_count($line, '{') - substr_count($line, '}');

                if ($braceCount === 0) {
                    $methodEndLine = $lineNum;
                    break;
                }
            }
        }

        if ($methodStartLine && $methodEndLine) {
            return [
                'code' => implode("\n", $methodCode),
                'start_line' => $methodStartLine,
                'end_line' => $methodEndLine
            ];
        }

        return null;
    }

    protected function cleanOutput(string $output): string
    {
        $cleanOutput = iconv('UTF-8', 'UTF-8//IGNORE', $output);
        return $cleanOutput ?: utf8_encode($output);
    }
}