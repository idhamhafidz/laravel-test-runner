# Laravel Test Runner

A beautiful web-based test runner for Laravel applications with real-time output, test tracking, and developer-friendly interface.

![Laravel Test Runner Interface](https://via.placeholder.com/800x400/2563eb/ffffff?text=Laravel+Test+Runner)

## Features

- 🚀 **Beautiful Web Interface** - Clean, modern UI for running and viewing tests
- ⚡ **Real-time Output** - Live test execution output with colored formatting
- 📊 **Test Tracking** - Track test results, assertions, and performance
- 🔍 **Method Inspection** - View individual test method source code
- 🛡️ **Environment Security** - Restricted to development environments only
- 🎨 **Syntax Highlighting** - Beautiful code display with highlight.js
- 📱 **Responsive Design** - Works on desktop and mobile devices
- ⚙️ **Configurable** - Extensive configuration options for customization
- 🐳 **Laravel Sail Support** - Built-in support for Sail-based development

## Installation

You can install the package via Composer:

```bash
composer require idham-sumitro/laravel-test-runner --dev
```

The package will automatically register its service provider through Laravel's package auto-discovery.

### Publish Configuration (Optional)

```bash
php artisan vendor:publish --tag=test-runner-config
```

### Publish Views (Optional)

```bash
php artisan vendor:publish --tag=test-runner-views
```

## Configuration

The package comes with sensible defaults but can be customized through the configuration file:

```php
// config/test-runner.php

return [
    // Environments where test runner is allowed
    'allowed_environments' => ['local', 'development', 'testing'],

    // Test directory relative to base path
    'test_directory' => 'tests',

    // Test file patterns to match
    'test_patterns' => ['*Test.php', 'Test*.php'],

    // Default test command
    'test_command' => env('TEST_RUNNER_COMMAND', './vendor/bin/phpunit'),

    // Laravel Sail support
    'use_sail' => env('TEST_RUNNER_USE_SAIL', false),

    // UI Configuration
    'ui' => [
        'title' => 'Laravel Test Runner',
        'show_counters' => true,
        'enable_syntax_highlighting' => true,
        'enable_test_tracking' => true,
        'auto_refresh_interval' => 5000,
    ],

    // Security settings
    'security' => [
        'require_debug_mode' => true,
        'allowed_ips' => [],
        'csrf_protection' => true,
    ],

    // Database configuration
    'database' => [
        'auto_migrate' => true,
        'test_database_suffix' => '_test',
        'backup_before_tests' => false,
    ],
];
```

## Usage

### Accessing the Test Runner

Once installed, you can access the test runner through your browser:

```
http://your-app.test/test-runner
```

The interface will only be available in allowed environments (local, development, testing by default).

### Environment Variables

You can configure the package using environment variables:

```env
# Custom test command
TEST_RUNNER_COMMAND=./vendor/bin/phpunit

# Enable Laravel Sail support
TEST_RUNNER_USE_SAIL=true
```

### Features Overview

#### 1. Test Discovery
- Automatically scans your `tests/` directory
- Discovers both Feature and Unit tests
- Organizes tests by subdirectories
- Shows test methods for each test class

#### 2. Test Execution
- Run entire test files or individual methods
- Real-time output streaming
- Colored output with ANSI support
- Performance tracking and metrics

#### 3. Method Inspection
- View source code of individual test methods
- Syntax highlighting for better readability
- Line number references
- Quick navigation between methods

#### 4. Test Results
- Pass/fail status with detailed information
- Assertion counts and performance metrics
- Error messages and stack traces
- Test history and tracking

## Security

This package is designed for **development environments only**. It includes several security measures:

- **Environment Restrictions**: Only works in specified environments
- **Debug Mode Requirement**: Requires debug mode to be enabled
- **IP Filtering**: Optional IP address restrictions
- **CSRF Protection**: Built-in CSRF protection for all requests

## Laravel Sail Integration

The package has built-in support for Laravel Sail:

```env
TEST_RUNNER_USE_SAIL=true
```

When enabled, the package will automatically use Sail commands for test execution.

## Requirements

- PHP 8.1 or higher
- Laravel 10.0 or higher
- PHPUnit for test execution

## Development

### Local Development

1. Clone the repository
2. Install dependencies: `composer install`
3. Set up your test Laravel application
4. Configure the package as needed

### Testing

```bash
composer test
```

## Contributing

Please see [CONTRIBUTING.md](CONTRIBUTING.md) for details on how to contribute to this project.

## Security Issues

If you discover any security issues, please email security@example.com instead of using the issue tracker.

## License

This package is open-sourced software licensed under the [MIT license](LICENSE.md).

## Credits

- **Idham Sumitro** - Package Author
- **Laravel Community** - Framework and ecosystem
- All contributors who help improve this package

## Changelog

Please see [CHANGELOG.md](CHANGELOG.md) for more information on what has changed recently.