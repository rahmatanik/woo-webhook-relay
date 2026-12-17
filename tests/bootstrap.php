<?php
// Tiny assertion helper so the pure classes can be tested without WordPress or PHPUnit.
$GLOBALS['__tests'] = ['pass' => 0, 'fail' => 0];
function test(string $name, callable $fn): void {
    try { $fn(); $GLOBALS['__tests']['pass']++; echo "ok   - $name\n"; }
    catch (Throwable $e) { $GLOBALS['__tests']['fail']++; echo "FAIL - $name: {$e->getMessage()}\n"; }
}
function eq($expected, $actual, string $msg = ''): void {
    if ($expected !== $actual) {
        throw new Exception(($msg ? "$msg: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}
function done(): void {
    $t = $GLOBALS['__tests'];
    echo "\n{$t['pass']} passed, {$t['fail']} failed\n";
    exit($t['fail'] ? 1 : 0);
}
