<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Allowed Environments
    |--------------------------------------------------------------------------
    |
    | Define which environments the test runner is allowed to run in.
    | By default, it's restricted to development environments for security.
    |
    */
    'allowed_environments' => ['local', 'development', 'testing'],

    /*
    |--------------------------------------------------------------------------
    | Test Directory
    |--------------------------------------------------------------------------
    |
    | The directory where your tests are located. This should be relative
    | to your application's base path.
    |
    */
    'test_directory' => 'tests',

    /*
    |--------------------------------------------------------------------------
    | Test Patterns
    |--------------------------------------------------------------------------
    |
    | File patterns to match when scanning for test files.
    |
    */
    'test_patterns' => [
        '*Test.php',
        'Test*.php',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Test Command
    |--------------------------------------------------------------------------
    |
    | The default command used to run tests. You can customize this based
    | on your testing setup (e.g., using Sail, different PHPUnit paths).
    |
    */
    'test_command' => env('TEST_RUNNER_COMMAND', './vendor/bin/phpunit'),

    /*
    |--------------------------------------------------------------------------
    | Sail Support
    |--------------------------------------------------------------------------
    |
    | Enable this if you're using Laravel Sail. This will automatically
    | prefix the test command with the Sail wrapper.
    |
    */
    'use_sail' => env('TEST_RUNNER_USE_SAIL', false),

    /*
    |--------------------------------------------------------------------------
    | UI Configuration
    |--------------------------------------------------------------------------
    |
    | Customize the appearance and behavior of the test runner interface.
    |
    */
    'ui' => [
        'title' => 'Laravel Test Runner',
        'show_counters' => true,
        'enable_syntax_highlighting' => true,
        'enable_test_tracking' => true,
        'auto_refresh_interval' => 5000, // milliseconds
    ],

    /*
    |--------------------------------------------------------------------------
    | Security
    |--------------------------------------------------------------------------
    |
    | Additional security settings for the test runner.
    |
    */
    'security' => [
        'require_debug_mode' => true,
        'allowed_ips' => [], // Empty array allows all IPs
        'csrf_protection' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    |
    | Settings related to test database management.
    |
    */
    'database' => [
        'auto_migrate' => true,
        'test_database_suffix' => '_test',
        'backup_before_tests' => false,
    ],
];