<?php

declare(strict_types=1);

/**
 * WebhookLab Master Test Suite Runner
 * Executes all automated tests across Milestones 1 to 9.
 */

$testFiles = [
    'tests/FoundationTest.php',
    'tests/AuthTest.php',
    'tests/UiShellTest.php',
    'tests/OutboundEngineTest.php',
    'tests/HistoryAndCollectionsTest.php',
    'tests/InboundCatcherTest.php',
    'tests/N8nIntegrationTest.php',
    'tests/SuperAdminTest.php',
    'tests/SecurityAndProductionTest.php',
    'tests/SmtpAndOtpTest.php',
    'tests/PlansAndSidebarTest.php',
];

echo "========================================================\n";
echo "   WebhookLab — Master Regression Test Suite Runner     \n";
echo "========================================================\n\n";

$allPassed = true;
$summary = [];

foreach ($testFiles as $file) {
    echo "Running {$file}...\n";
    $startTime = microtime(true);
    $output = [];
    $returnCode = 0;

    exec("php " . escapeshellarg($file), $output, $returnCode);

    $duration = round(microtime(true) - $startTime, 2);
    $outText = implode("\n", $output);

    // Parse counts
    preg_match('/(\d+)\s+Passed,\s+(\d+)\s+Failed/i', $outText, $matches);
    $passed = $matches[1] ?? '?';
    $failed = $matches[2] ?? '?';

    if ($returnCode === 0 && ($failed === '0' || $failed === '?')) {
        echo "  -> SUCCESS ({$passed} passed, {$failed} failed in {$duration}s)\n\n";
        $summary[] = ['file' => $file, 'status' => 'PASS', 'passed' => $passed, 'failed' => $failed, 'time' => $duration];
    } else {
        echo "  -> FAILED with exit code {$returnCode}\n";
        echo "--------------------------------------------------------\n";
        echo $outText . "\n";
        echo "--------------------------------------------------------\n\n";
        $summary[] = ['file' => $file, 'status' => 'FAIL', 'passed' => $passed, 'failed' => $failed, 'time' => $duration];
        $allPassed = false;
    }
}

echo "========================================================\n";
echo "                   EXECUTION SUMMARY                    \n";
echo "========================================================\n";
$totalPassedCount = 0;
$totalFailedCount = 0;

foreach ($summary as $res) {
    $statusStr = $res['status'] === 'PASS' ? '[PASS]' : '[FAIL]';
    echo sprintf("%-6s %-40s | %4s passed | %4s failed | %5.2fs\n", $statusStr, $res['file'], $res['passed'], $res['failed'], $res['time']);
    if (is_numeric($res['passed'])) {
        $totalPassedCount += (int) $res['passed'];
    }
    if (is_numeric($res['failed'])) {
        $totalFailedCount += (int) $res['failed'];
    }
}

echo "--------------------------------------------------------\n";
echo "TOTAL: {$totalPassedCount} Passed, {$totalFailedCount} Failed\n";
echo "========================================================\n";

if ($allPassed && $totalFailedCount === 0) {
    echo "🎉 ALL TEST SUITES PASSED! RELEASE VERIFICATION COMPLETE.\n";
    exit(0);
} else {
    echo "❌ SOME TEST SUITES FAILED. PLEASE REVIEW LOGS ABOVE.\n";
    exit(1);
}
