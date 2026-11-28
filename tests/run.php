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

function parseF4V($data, $opts = array()) {
    $f4v = new IO_F4V();
    $f4v->parse($data, $opts);
    return $f4v;
}

// [return value of $func, messages of the warnings raised in it]
function withWarnings($func) {
    $warnings = [];
    set_error_handler(function($errno, $errstr) use (&$warnings) {
        $warnings []= $errstr;
        return true;
    });
    try {
        $ret = $func();
    } finally {
        restore_error_handler();
    }
    return [$ret, $warnings];
}

function firstBox($f4v, $type) {
    $boxes = $f4v->getBoxesByTypes([$type]);
    return count($boxes) ? $boxes[0] : null;
}

/*
 * test data in tests/data (made by tests/data/make.php)
 */
$dataDir = "$root/tests/data";

// run php with $args in the repo root (include_path inherited, every error shown on stderr)
// [exit code (null on timeout), stdout, stderr]
function runPHP($args, $stdin = '', $timeout = 30) {
    global $root;
    $cmd = array_merge([PHP_BINARY, '-d', 'include_path='.get_include_path(),
                        '-d', 'error_reporting='.E_ALL, '-d', 'display_errors=stderr'], $args);
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
    fwrite($pipes[0], $stdin);
    fclose($pipes[0]);
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $out = $err = '';
    $code = null;
    $deadline = microtime(true) + $timeout;
    while (true) {
        $read = [$pipes[1], $pipes[2]];
        $write = $except = null;
        stream_select($read, $write, $except, 0, 100000);
        $out .= stream_get_contents($pipes[1]);
        $err .= stream_get_contents($pipes[2]);
        $status = proc_get_status($proc);
        if (! $status['running']) {
            $code = $status['exitcode'];
            break;
        }
        if (microtime(true) > $deadline) {
            proc_terminate($proc, 9);
            break;
        }
    }
    $out .= stream_get_contents($pipes[1]);
    $err .= stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    return [$code, $out, $err];
}

// PHP errors (warning, notice, deprecated, fatal) in the output of runPHP
function phpErrors($text) {
    preg_match_all('/(?:Warning|Notice|Deprecated|Fatal error|Parse error): .* on line \d+/', $text, $m);
    return $m[0];
}

// $func() output, and the messages of the PHP errors raised in it
function outputOf($func) {
    return withWarnings(function() use ($func) {
        ob_start();
        try {
            $func();
        } finally {
            $out = ob_get_clean();
        }
        return $out;
    });
}

// exception class and message of $func(), or 'no exception'
function exceptionOf($func) {
    ob_start(); // parse in restrict mode var_dumps the box
    try {
        $func();
        $result = 'no exception';
    } catch (Exception $e) {
        $result = get_class($e).': '.$e->getMessage();
    }
    ob_end_clean();
    return $result;
}

function boxTypes($boxList) {
    return array_column($boxList, 'type');
}

$dataNames = [];
foreach (glob("$dataDir/*") as $path) {
    if (basename($path) !== 'make.php') {
        $dataNames []= basename($path);
    }
}
check('data files', ['basic.f4v', 'large_mdat.f4v', 'moov_first.f4v', 'truncated.f4v'], $dataNames);

/*
 * make.php reproduces the test data
 */
$tmpDir = sys_get_temp_dir().'/io_f4v_make_'.getmypid();
mkdir($tmpDir);
list($code, $out, $err) = runPHP(["$dataDir/make.php", $tmpDir]);
check('make.php exit', [0, []], [$code, phpErrors($err)]);
foreach ($dataNames as $name) {
    $made = is_file("$tmpDir/$name") ? file_get_contents("$tmpDir/$name") : null;
    check("make.php $name", file_get_contents("$dataDir/$name"), $made);
    if (is_file("$tmpDir/$name")) {
        unlink("$tmpDir/$name");
    }
}
rmdir($tmpDir);

$unity = [0x10000, 0, 0, 0, 0x10000, 0, 0, 0, 0x40000000];

/*
 * basic.f4v: ftyp, free, mdat, moov (mvhd v0, video and audio trak, udta)
 */
$data = file_get_contents("$dataDir/basic.f4v");
list($f4v, $warnings) = withWarnings(function() use ($data) {
    return parseF4V($data);
});
check('basic parse no warning', [], $warnings);
check('basic class', 'IO_F4V', get_class($f4v));
check('basic top boxes', ['ftyp', 'free', 'mdat', 'moov'], boxTypes($f4v->boxTree));
$ftyp = firstBox($f4v, 'ftyp');
check('basic ftyp', ['f4v ', 0x200, ['isom', 'iso2', 'avc1']], [$ftyp['major'], $ftyp['minor'], $ftyp['alt']]);
$mdat = firstBox($f4v, 'mdat');
check('basic mdat', [36, 8 + 16], [$mdat['_offset'], $mdat['_length']]);
$moov = firstBox($f4v, 'moov');
check('basic moov', ['mvhd', 'trak', 'trak', 'udta'], boxTypes($moov['boxList']));
$mvhd = firstBox($f4v, 'mvhd');
check('basic mvhd', [0, 0, 0, 0, 1000, 2649, 0x10000, 0x100, $unity, 3],
      [$mvhd['version'], $mvhd['flags'], $mvhd['creationTime'], $mvhd['modificationTime'], $mvhd['timeScale'],
       $mvhd['duration'], $mvhd['preferredRate'], $mvhd['preferredVolume'], $mvhd['matrix'], $mvhd['nextTrackID']]);
$traks = $f4v->getBoxesByTypes(['trak']);
check('basic trak', [['tkhd', 'edts', 'mdia'], ['tkhd', 'edts', 'mdia']], [boxTypes($traks[0]['boxList']), boxTypes($traks[1]['boxList'])]);
check('basic mdia', ['mdhd', 'hdlr', 'minf'], boxTypes($f4v->getBoxesByTypes(['mdia'])[0]['boxList']));
$tkhds = $f4v->getBoxesByTypes(['tkhd']);
foreach (['version' => [0, 0], 'flags' => [3, 3], 'trackId' => [1, 2], 'duration' => [2649, 2649],
          'layer' => [0, 0], 'alternateGroup' => [0, 1], 'volume' => [0, 0x100],
          'matrix' => [$unity, $unity], 'width' => [320 << 16, 0], 'height' => [240 << 16, 0]] as $key => $expect) {
    check("basic tkhd $key", $expect, array_column($tkhds, $key));
}
$hdlrs = $f4v->getBoxesByTypes(['hdlr']);
check('basic hdlr', [['vide', 'soun'], ["VideoHandler\0", "SoundHandler\0"]],
      [array_column($hdlrs, 'componentSubType'), array_column($hdlrs, 'componentName')]);
check('basic unparsed boxes', [36, 32, 12], [firstBox($f4v, 'edts')['_length'], firstBox($f4v, 'mdhd')['_length'], firstBox($f4v, 'udta')['_length']]);
list($out, $warnings) = outputOf(function() use ($data) {
    parseF4V($data)->dump(['typeonly' => true]);
});
check('basic dump typeonly', [[], "type:ftyp\ntype:free\ntype:mdat\ntype:moov\n    type:mvhd version:0 flags:0\n".
                              str_repeat("    type:trak\n        type:tkhd version:0 flags:3\n        type:edts\n".
                                         "        type:mdia\n            type:mdhd\n            type:hdlr version:0 flags:0\n".
                                         "            type:minf\n", 2)."    type:udta\n"], [$warnings, $out]);
list($out, $warnings) = outputOf(function() use ($data) {
    parseF4V($data)->dump();
});
check('basic dump no warning', [], $warnings);
foreach (["type:ftyp(offset:0 len:28):File Type and compatibility\n  major:f4v  minor:512  alt:isom, iso2, avc1\n",
          "type:free(offset:28 len:8):\n", "type:mdat(offset:36 len:24):Media Data\n", "type:moov(offset:60 len:634):Movie Box\n",
          "      timeScale:1000\n      duration:2649\n", "      nextTrackID:3\n", "          trackId:2\n",
          "          alternateGroup:1\n          volume:256\n", "          width:20971520\n          height:15728640\n",
          "              componentSubType:soun\n"] as $line) {
    check("basic dump $line", true, strpos($out, $line) !== false);
}
list($out, $warnings) = outputOf(function() use ($data) {
    parseF4V($data)->dump(['hexdump' => true]);
});
check('basic dump hexdump', [[], true], [$warnings, strlen($out) > strlen($data) * 3]);
check('basic rebuild', bin2hex($data), bin2hex(parseF4V($data)->build()));
// removeBoxByType: udta and edts (in each trak)
$f4v = parseF4V($data);
$f4v->removeBoxByType(['udta', 'edts']);
$out = $f4v->build();
$f4v = parseF4V($out);
check('basic remove udta edts', [['mvhd', 'trak', 'trak'], ['tkhd', 'mdia'], strlen($data) - 12 - 2 * 36],
      [boxTypes(firstBox($f4v, 'moov')['boxList']), boxTypes(firstBox($f4v, 'trak')['boxList']), strlen($out)]);
check('basic remove keeps tkhd', [1, 2], array_column($f4v->getBoxesByTypes(['tkhd']), 'trackId'));

/*
 * moov_first.f4v: mvhd and tkhd version 1, abst (not parsed), mdat with size 0
 */
$data = file_get_contents("$dataDir/moov_first.f4v");
list($f4v, $warnings) = withWarnings(function() use ($data) {
    return parseF4V($data);
});
check('moov_first parse no warning', [], $warnings);
check('moov_first top boxes', ['ftyp', 'moov', 'abst', 'mdat'], boxTypes($f4v->boxTree));
$mvhd = firstBox($f4v, 'mvhd');
check('moov_first mvhd', [1, 0x100000000, 0x100000001, 1000, 0x200000000, 2],
      [$mvhd['version'], $mvhd['creationTime'], $mvhd['modificationTime'], $mvhd['timeScale'], $mvhd['duration'], $mvhd['nextTrackID']]);
$tkhd = firstBox($f4v, 'tkhd');
check('moov_first tkhd', [1, 1, 1, 0x200000000, -1, 0, $unity, 160 << 16, 120 << 16],
      [$tkhd['version'], $tkhd['flags'], $tkhd['trackId'], $tkhd['duration'], $tkhd['layer'],
       $tkhd['alternateGroup'], $tkhd['matrix'], $tkhd['width'], $tkhd['height']]);
check('moov_first hdlr empty name', ['vide', "\0"], [firstBox($f4v, 'hdlr')['componentSubType'], firstBox($f4v, 'hdlr')['componentName']]);
check('moov_first abst', 42, firstBox($f4v, 'abst')['_length']);
$mdat = firstBox($f4v, 'mdat');
check('moov_first mdat size 0', [true, 8 + 6, strlen($data) - 14], [$mdat['_sizeZero'], $mdat['_length'], $mdat['_offset']]);
list($out, $warnings) = outputOf(function() use ($data) {
    parseF4V($data)->dump();
});
check('moov_first dump', [[], true, true, true],
      [$warnings, strpos($out, "      duration:8589934592\n") !== false, strpos($out, "          layer:-1\n") !== false,
       strpos($out, "type:abst(offset:409 len:42):\n") !== false]);
check('moov_first rebuild', bin2hex($data), bin2hex(parseF4V($data)->build()));
$f4v = parseF4V($data);
$f4v->removeBoxByType(['abst']);
$out = $f4v->build();
check('moov_first remove abst', [strlen($data) - 42, pack('N', 0).'mdat'.'FRAMES'], [strlen($out), substr($out, -14)]);

/*
 * large_mdat.f4v: mdat with largesize
 */
$data = file_get_contents("$dataDir/large_mdat.f4v");
list($f4v, $warnings) = withWarnings(function() use ($data) {
    return parseF4V($data);
});
check('large_mdat parse no warning', [], $warnings);
$mdat = firstBox($f4v, 'mdat');
check('large_mdat mdat', [true, 16 + 10, 28], [$mdat['_largesize'], $mdat['_length'], $mdat['_offset']]);
check('large_mdat moov', [['mvhd', 'trak'], 600, 'soun'],
      [boxTypes(firstBox($f4v, 'moov')['boxList']), firstBox($f4v, 'mvhd')['timeScale'], firstBox($f4v, 'hdlr')['componentSubType']]);
check('large_mdat rebuild', bin2hex($data), bin2hex(parseF4V($data)->build()));

/*
 * broken input
 */
$data = file_get_contents("$dataDir/truncated.f4v");
check('truncated parse', 'Exception: parseBox: hasNext(boxLength:634 - 8) === false (boxOffset:60) (fileOffset:68)',
      exceptionOf(function() use ($data) {
          parseF4V($data);
      }));
$tkhd2 = fullbox('tkhd', 2, 0, str_repeat("\0", 80));
check('tkhd version 2', 'Exception: tkhd box version:2 != 0,1', exceptionOf(function() use ($tkhd2) {
    parseF4V(box('moov', box('trak', $tkhd2)));
}));
check('mvhd short', 'IO_Bit_Exception: ', substr(exceptionOf(function() {
    parseF4V(box('moov', fullbox('mvhd', 0, 0, str_repeat("\0", 20))));
}), 0, 18));
// truncated at every length, in a child process with a timeout
$code = <<<'CODE'
require_once 'IO/F4V.php';
$data = file_get_contents($argv[1]);
$results = [];
for ($n = 0; $n < strlen($data); $n++) {
    $f4v = new IO_F4V();
    try {
        $f4v->parse(substr($data, 0, $n));
        $results[$n] = count($f4v->boxTree);
    } catch (Exception $e) {
        $results[$n] = 'exception';
    }
}
echo json_encode($results);
CODE;
$data = file_get_contents("$dataDir/basic.f4v");
list($status, $out, $err) = runPHP(['-r', $code, "$dataDir/basic.f4v"], '', 120);
check('truncated sweep exit', [0, []], [$status, phpErrors($err)]);
$results = json_decode($out, true);
$ends = [0, 28, 36, 60, strlen($data)];  // ftyp, free, mdat, moov
$expect = [];
$actual = [];
for ($n = 0; $n < strlen($data); $n++) {
    $boxes = 0;
    while ($ends[$boxes + 1] <= $n) {
        $boxes++;
    }
    if ($n === $ends[$boxes]) {
        $expect[$n] = $boxes;          // cut at a box boundary: the boxes before it
    } else if ($n - $ends[$boxes] >= 8) {
        $expect[$n] = 'exception';     // cut inside a box
    } else {
        continue;                      // less than a box header left (not checked)
    }
    $actual[$n] = isset($results[$n]) ? $results[$n] : null;
}
check('truncated sweep basic.f4v', $expect, $actual);

/*
 * f4vdump.php on the test data: exit status 0, no PHP warnings
 */
foreach (['basic.f4v', 'moov_first.f4v', 'large_mdat.f4v'] as $name) {
    foreach ([[], ['-t'], ['-h'], ['-v'], ['-r']] as $args) {
        list($code, $out, $err) = runPHP(array_merge(["$root/sample/f4vdump.php", '-f', "$dataDir/$name"], $args));
        check("f4vdump.php ".implode(' ', $args)." $name", [0, [], true], [$code, phpErrors($err.$out), strlen($out) > 0]);
    }
}
list($code, $out, $err) = runPHP(["$root/sample/f4vdump.php", '-f', '-', '-t'], file_get_contents("$dataDir/basic.f4v"));
check('f4vdump.php stdin', [0, [], "type:ftyp\ntype:free\ntype:mdat\ntype:moov\n"], [$code, phpErrors($err.$out), substr($out, 0, 40)]);
list($code, $out, $err) = runPHP(["$root/sample/f4vdump.php", '-f', "$dataDir/truncated.f4v"]);
check('f4vdump.php truncated.f4v', [1, [], 0], [$code, phpErrors($err.$out), strpos($out, 'ERROR: f4vdump: ')]);
list($code, $out, $err) = runPHP(["$root/sample/f4vdump.php"]);
check('f4vdump.php usage', [1, [], 0], [$code, phpErrors($err.$out), strpos($err, 'Usage: ')]);

echo "passed: $passed, failed: $failed".PHP_EOL;
exit($failed ? 1 : 0);
