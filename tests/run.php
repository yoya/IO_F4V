<?php
/*
 * regression tests (no dependency)
 * usage: php tests/run.php
 *   IO_ISOBMFF, IO_Bit and IO_ICC are loaded from vendor/ (composer install) or include_path.
 */

$root = dirname(dirname(__FILE__));
if (is_readable($root.'/vendor/autoload.php')) {
    require_once $root.'/vendor/autoload.php';
}
set_include_path($root.PATH_SEPARATOR.get_include_path());
require_once 'IO/F4V.php';

$failed = 0;
$passed = 0;

function check($name, $expect, $actual) {
    global $failed, $passed;
    if ($expect === $actual) {
        $passed++;
        return;
    }
    $failed++;
    echo "FAIL: $name".PHP_EOL;
    echo "  expect: ".var_export($expect, true).PHP_EOL;
    echo "  actual: ".var_export($actual, true).PHP_EOL;
}

function box($type, $payload) {
    return pack('N', 8 + strlen($payload)).$type.$payload;
}

function fullbox($type, $version, $flags, $payload) {
    return box($type, chr($version).substr(pack('N', $flags), 1).$payload);
}

// exit code of a sample tool run with $data on stdin
function runSample($script, $args, $data) {
    global $root;
    $cmd = escapeshellarg(PHP_BINARY).' -d include_path='.escapeshellarg(get_include_path()).
         ' '.escapeshellarg("$root/sample/$script").' -f - '.$args;
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
    fwrite($pipes[0], $data);
    fclose($pipes[0]);
    stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return proc_close($proc);
}

$ftyp = box('ftyp', 'f4v '.pack('N', 0x200).'isom');

/*
 * f4vdump: -r (restrict) is accepted
 */
// mvhd (version 0) with one extra byte after its fields
$mvhd = fullbox('mvhd', 0, 0, str_repeat("\0", 96)."\x01");
$data = $ftyp.box('moov', $mvhd);
check('f4vdump.php without -r', 0, runSample('f4vdump.php', '', $data));
check('f4vdump.php -r', 1, runSample('f4vdump.php', '-r', $data));

echo "passed: $passed, failed: $failed".PHP_EOL;
exit($failed ? 1 : 0);
