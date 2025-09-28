<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('test-runner.ui.title', 'Laravel Test Runner') }}</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Prism.js for syntax highlighting -->
    @if(config('test-runner.ui.enable_syntax_highlighting', true))
    <link href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-core.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
    @endif
</head>
<body>
<div class="container-fluid mt-4">
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header">
                @if(config('test-runner.ui.show_counters', true))
                <!-- Test Addition Counter -->
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="alert alert-info border-0 bg-light" style="margin-bottom: 1rem;">
                            <div class="row text-center">
                                <div class="col-md-3 col-6 mb-2">
                                    <h5 class="mb-1 text-primary">{{ collect($tests)->sum(function($test) { return count($test['methods']); }) }}</h5>
                                    <small class="text-muted"><strong>Total Test Methods</strong></small>
                                </div>
                                <div class="col-md-3 col-6 mb-2">
                                    <h5 class="mb-1 text-info">{{ count($tests) }}</h5>
                                    <small class="text-muted"><strong>Test Files</strong></small>
                                </div>
                                <div class="col-md-3 col-6 mb-2">
                                    <h5 class="mb-1 text-success" id="last-added-count">0</h5>
                                    <small class="text-muted"><strong>Recently Added</strong></small>
                                </div>
                                <div class="col-md-3 col-6 mb-2">
                                    <h5 class="mb-1 text-warning" id="session-start-count">{{ collect($tests)->sum(function($test) { return count($test['methods']); }) }}</h5>
                                    <small class="text-muted"><strong>Session Start Count</strong></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">
                        <i class="fas fa-vial text-primary me-2"></i>
                        {{ config('test-runner.ui.title', 'Laravel Test Runner') }}
                    </h4>
                    <div>
                        <span class="badge bg-info">{{ config('app.env') }}</span>
                        <button class="btn btn-outline-secondary btn-sm" onclick="location.reload()">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>
            </div>

            <div class="card-body">
                <!-- Progress Bar -->
                <div class="progress mb-3" style="height: 6px; display: none;" id="progress-container">
                    <div class="progress-bar progress-bar-striped progress-bar-animated"
                         role="progressbar" style="width: 0%" id="progress-bar"></div>
                </div>

                <!-- Test Results Summary -->
                <div class="row mb-4" id="test-results-summary" style="display: none;">
                    <div class="col-md-3 col-6 mb-2">
                        <div class="text-center">
                            <h4 class="mb-1 text-success" id="tests-passed">0</h4>
                            <small class="text-muted">Passed</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <div class="text-center">
                            <h4 class="mb-1 text-danger" id="tests-failed">0</h4>
                            <small class="text-muted">Failed</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <div class="text-center">
                            <h4 class="mb-1 text-warning" id="tests-errors">0</h4>
                            <small class="text-muted">Errors</small>
                        </div>
                    </div>
                    <div class="col-md-3 col-6 mb-2">
                        <div class="text-center">
                            <h4 class="mb-1 text-info" id="tests-assertions">0</h4>
                            <small class="text-muted">Assertions</small>
                        </div>
                    </div>
                </div>

                <!-- Search and Filters -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" id="test-search" placeholder="Search tests...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="type-filter">
                            <option value="">All Types</option>
                            <option value="Feature">Feature</option>
                            <option value="Unit">Unit</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="database-filter">
                            <option value="">All Tests</option>
                            <option value="database">Uses Database</option>
                            <option value="no-database">No Database</option>
                        </select>
                    </div>
                </div>

                <!-- Tests List -->
                <div class="row" id="tests-container">
                    @foreach($tests as $test)
                    <div class="col-lg-6 col-xl-4 mb-3 test-item"
                         data-type="{{ $test['type'] }}"
                         data-database="{{ $test['usesDatabase'] ? 'database' : 'no-database' }}"
                         data-search="{{ strtolower($test['displayName'] . ' ' . implode(' ', $test['methods'])) }}">
                        <div class="card h-100 test-card border-start border-4
                             @if($test['type'] === 'Feature') border-primary
                             @elseif($test['type'] === 'Unit') border-success
                             @else border-secondary @endif">

                            <div class="card-header d-flex justify-content-between align-items-center bg-light">
                                <h6 class="mb-0">
                                    <span class="badge
                                          @if($test['type'] === 'Feature') bg-primary
                                          @elseif($test['type'] === 'Unit') bg-success
                                          @else bg-secondary @endif me-2">{{ $test['type'] }}</span>
                                    {{ $test['displayName'] }}
                                </h6>

                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-sm btn-outline-primary run-full-test"
                                            data-test-path="{{ $test['path'] }}" data-test-name="{{ $test['name'] }}">
                                        <i class="fas fa-play"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-info"
                                            data-bs-toggle="collapse" data-bs-target="#methods-{{ $loop->index }}">
                                        <i class="fas fa-list"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="row mb-2">
                                    <div class="col-8">
                                        <small class="text-muted d-block">Methods: {{ count($test['methods']) }}</small>
                                        @if($test['usesDatabase'])
                                        <span class="badge bg-warning text-dark">
                                            <i class="fas fa-database"></i> Database
                                        </span>
                                        @else
                                        <span class="badge bg-info">
                                            <i class="fas fa-bolt"></i> Fast
                                        </span>
                                        @endif
                                    </div>
                                    <div class="col-4 text-end">
                                        <div class="test-status-indicator" data-test="{{ $test['path'] }}">
                                            <i class="fas fa-circle text-muted"></i>
                                        </div>
                                    </div>
                                </div>

                                <!-- Test Methods -->
                                <div class="collapse" id="methods-{{ $loop->index }}">
                                    <div class="border-top pt-2">
                                        @if(count($test['methods']) > 0)
                                        <small class="text-muted d-block mb-2">Test Methods:</small>
                                        @foreach($test['methods'] as $method)
                                        <div class="d-flex justify-content-between align-items-center mb-1 method-item">
                                            <small class="text-truncate me-2" style="max-width: 200px;">{{ $method }}</small>
                                            <div>
                                                <button class="btn btn-xs btn-outline-secondary me-1 view-method-code"
                                                        data-test-path="{{ $test['path'] }}"
                                                        data-method="{{ $method }}"
                                                        data-bs-toggle="tooltip" title="View Code">
                                                    <i class="fas fa-code" style="font-size: 10px;"></i>
                                                </button>
                                                <button class="btn btn-xs btn-outline-primary run-method"
                                                        data-test-path="{{ $test['path'] }}"
                                                        data-method="{{ $method }}"
                                                        data-test-name="{{ $test['name'] }}"
                                                        data-bs-toggle="tooltip" title="Run Method">
                                                    <i class="fas fa-play" style="font-size: 10px;"></i>
                                                </button>
                                            </div>
                                        </div>
                                        @endforeach
                                        @else
                                        <small class="text-muted">No test methods found</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Test Output Modal -->
<div class="modal fade" id="testOutputModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-terminal me-2"></i>
                    Test Output: <span id="modal-test-name"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre id="test-output" class="bg-dark text-light p-3 rounded" style="max-height: 500px; overflow-y: auto;"></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-outline-primary" id="copy-output">
                    <i class="fas fa-copy"></i> Copy Output
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Method Code Modal -->
<div class="modal fade" id="methodCodeModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-code me-2"></i>
                    Method: <span id="modal-method-name"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <pre><code id="method-code" class="language-php"></code></pre>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
</div>

<script>
// Test Runner JavaScript functionality
$(document).ready(function() {
    let currentlyRunning = false;

    // Search functionality
    $('#test-search').on('input', function() {
        filterTests();
    });

    // Filter functionality
    $('#type-filter, #database-filter').on('change', function() {
        filterTests();
    });

    function filterTests() {
        const searchTerm = $('#test-search').val().toLowerCase();
        const typeFilter = $('#type-filter').val();
        const databaseFilter = $('#database-filter').val();

        $('.test-item').each(function() {
            const $item = $(this);
            const searchMatch = $item.data('search').includes(searchTerm);
            const typeMatch = !typeFilter || $item.data('type') === typeFilter;
            const databaseMatch = !databaseFilter || $item.data('database') === databaseFilter;

            if (searchMatch && typeMatch && databaseMatch) {
                $item.show();
            } else {
                $item.hide();
            }
        });
    }

    // Run full test
    $(document).on('click', '.run-full-test', function() {
        if (currentlyRunning) return;

        const testPath = $(this).data('test-path');
        const testName = $(this).data('test-name');
        runTest(testPath, null, testName);
    });

    // Run specific method
    $(document).on('click', '.run-method', function() {
        if (currentlyRunning) return;

        const testPath = $(this).data('test-path');
        const method = $(this).data('method');
        const testName = $(this).data('test-name');
        runTest(testPath, method, testName + '::' + method);
    });

    // View method code
    $(document).on('click', '.view-method-code', function() {
        const testPath = $(this).data('test-path');
        const method = $(this).data('method');
        viewMethodCode(testPath, method);
    });

    function runTest(testPath, method = null, displayName = '') {
        currentlyRunning = true;

        // Update UI
        showProgress(true);
        updateTestStatus(testPath, 'running');

        const data = { test_path: testPath };
        if (method) data.test_method = method;

        $.post('{{ route("test-runner.run") }}', data)
            .done(function(response) {
                showTestOutput(response, displayName);
                updateTestResults(response.results);
                updateTestStatus(testPath, response.success ? 'passed' : 'failed');
            })
            .fail(function(xhr) {
                const response = xhr.responseJSON || {};
                showTestOutput(response, displayName);
                updateTestStatus(testPath, 'failed');
            })
            .always(function() {
                currentlyRunning = false;
                showProgress(false);
            });
    }

    function viewMethodCode(testPath, method) {
        $.post('{{ route("test-runner.method-code") }}', {
            test_path: testPath,
            method_name: method
        })
        .done(function(response) {
            if (response.success) {
                $('#modal-method-name').text(method);
                $('#method-code').text(response.code);

                @if(config('test-runner.ui.enable_syntax_highlighting', true))
                if (typeof Prism !== 'undefined') {
                    Prism.highlightElement(document.getElementById('method-code'));
                }
                @endif

                $('#methodCodeModal').modal('show');
            }
        })
        .fail(function() {
            Swal.fire('Error', 'Failed to load method code', 'error');
        });
    }

    function showTestOutput(response, testName) {
        $('#modal-test-name').text(testName);
        $('#test-output').text(response.output || 'No output available');
        $('#testOutputModal').modal('show');
    }

    function updateTestResults(results) {
        if (results) {
            $('#tests-passed').text(results.passed || 0);
            $('#tests-failed').text(results.failed || 0);
            $('#tests-errors').text(results.errors || 0);
            $('#tests-assertions').text(results.assertions || 0);
            $('#test-results-summary').show();
        }
    }

    function updateTestStatus(testPath, status) {
        const indicator = $(`.test-status-indicator[data-test="${testPath}"] i`);
        indicator.removeClass('text-muted text-primary text-success text-danger fa-circle fa-spinner');

        switch(status) {
            case 'running':
                indicator.addClass('text-primary fa-spinner fa-spin');
                break;
            case 'passed':
                indicator.addClass('text-success fa-circle');
                break;
            case 'failed':
                indicator.addClass('text-danger fa-circle');
                break;
            default:
                indicator.addClass('text-muted fa-circle');
        }
    }

    function showProgress(show) {
        if (show) {
            $('#progress-container').show();
            $('#progress-bar').addClass('progress-bar-animated');
        } else {
            $('#progress-container').hide();
            $('#progress-bar').removeClass('progress-bar-animated');
        }
    }

    // Copy output functionality
    $('#copy-output').on('click', function() {
        const output = $('#test-output').text();
        navigator.clipboard.writeText(output).then(function() {
            Swal.fire({
                title: 'Copied!',
                text: 'Test output copied to clipboard',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        });
    });

    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').each(function() {
        new bootstrap.Tooltip(this);
    });

    @if(config('test-runner.ui.auto_refresh_interval'))
    // Auto-refresh functionality
    setInterval(function() {
        if (!currentlyRunning) {
            // Update test counts or status if needed
        }
    }, {{ config('test-runner.ui.auto_refresh_interval', 5000) }});
    @endif
});
</script>
</body>
</html>