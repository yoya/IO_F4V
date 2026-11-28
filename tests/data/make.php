<?php
/*
 * generator of the synthetic test data (no dependency)
 * usage: php tests/data/make.php
 *   writes the files next to this script (or into the directory given as the argument).
 *   The output is the same on every run.
 * ref) Adobe Flash Video File Format Specification (F4V), ISO/IEC 14496-12 (ISOBMFF)
 * The media data are dummy bytes.
 */

$dir = isset($argv[1]) ? $argv[1] : dirname(__FILE__);

function box($type, $payload) {
    return pack('N', 8 + strlen($payload)).$type.$payload;
}

function fullbox($type, $version, $flags, $payload) {
    return box($type, chr($version).substr(pack('N', $flags), 1).$payload);
}

// box with the 64-bit largesize
function largebox($type, $payload) {
    return pack('N', 1).$type.pack('J', 16 + strlen($payload)).$payload;
}

// unity matrix
function matrix() {
    return pack('N9', 0x10000, 0, 0, 0, 0x10000, 0, 0, 0, 0x40000000);
}

// version 0: 32-bit times, version 1: 64-bit times
function mvhdBox($version, $creation, $modification, $timeScale, $duration, $nextTrackID) {
    $times = $version ? pack('JJNJ', $creation, $modification, $timeScale, $duration)
           : pack('NNNN', $creation, $modification, $timeScale, $duration);
    return fullbox('mvhd', $version, 0, $times.pack('Nn', 0x10000, 0x100).pack('n', 0).str_repeat("\0", 8).
                   matrix().str_repeat("\0", 24).pack('N', $nextTrackID));
}

function tkhdBox($version, $flags, $trackID, $duration, $layer, $alternateGroup, $volume, $width, $height) {
    $times = $version ? pack('JJNNJ', 0, 0, $trackID, 0, $duration) : pack('NNNNN', 0, 0, $trackID, 0, $duration);
    return fullbox('tkhd', $version, $flags, $times.str_repeat("\0", 8).
                   pack('nnnn', $layer & 0xffff, $alternateGroup, $volume, 0).matrix().
                   pack('NN', $width << 16, $height << 16));
}

function hdlrBox($handler, $name) {
    return fullbox('hdlr', 0, 0, pack('N', 0).$handler.str_repeat("\0", 12).$name."\0");
}

function mdhdBox($timeScale, $duration) {
    return fullbox('mdhd', 0, 0, pack('NNNN', 0, 0, $timeScale, $duration).pack('nn', 0x55c4, 0));
}

// trak with tkhd, edts and mdia (mdhd, hdlr, minf with an empty stbl)
function trakBox($tkhd, $handler, $name, $timeScale, $duration) {
    $edts = box('edts', fullbox('elst', 0, 0, pack('N', 1).pack('NNnn', $duration, 0, 1, 0)));
    $minf = box('minf', box('stbl', fullbox('stco', 0, 0, pack('N', 0))));
    return box('trak', $tkhd.$edts.box('mdia', mdhdBox($timeScale, $duration).hdlrBox($handler, $name).$minf));
}

$files = [];
$ftyp = box('ftyp', 'f4v '.pack('N', 0x200).'isomiso2avc1');
$video = trakBox(tkhdBox(0, 3, 1, 2649, 0, 0, 0, 320, 240), 'vide', 'VideoHandler', 24000, 63576);
$audio = trakBox(tkhdBox(0, 3, 2, 2649, 0, 1, 0x100, 0, 0), 'soun', 'SoundHandler', 44100, 116820);

/*
 * basic.f4v: ftyp, free, mdat, moov (mvhd version 0, a video and an audio trak, udta)
 */
$files['basic.f4v'] = $ftyp.box('free', '').box('mdat', 'VIDEO-AUDIO-DATA').
                    box('moov', mvhdBox(0, 0, 0, 1000, 2649, 3).$video.$audio.box('udta', 'meta'));

/*
 * moov_first.f4v: moov before mdat, mvhd and tkhd version 1 (64-bit times),
 * F4V bootstrap box (abst) left unparsed, mdat with size 0 (to the end of the file)
 */
$files['moov_first.f4v'] = $ftyp.
                         box('moov', mvhdBox(1, 0x100000000, 0x100000001, 1000, 0x200000000, 2).
                             trakBox(tkhdBox(1, 1, 1, 0x200000000, -1, 0, 0, 160, 120), 'vide', '', 90000, 180000)).
                         fullbox('abst', 0, 0, pack('N', 1)."\x00".pack('NJJ', 1000, 0, 0)."\0\0\0\0\0").
                         pack('N', 0).'mdat'.'FRAMES';

/*
 * large_mdat.f4v: mdat with the 64-bit largesize, before moov
 */
$files['large_mdat.f4v'] = $ftyp.largebox('mdat', 'LARGE-MDAT').box('moov', mvhdBox(0, 0, 0, 600, 1200, 2).$audio);

/*
 * truncated.f4v: basic.f4v cut in the middle of moov
 */
$files['truncated.f4v'] = substr($files['basic.f4v'], 0, strlen($files['basic.f4v']) - 100);

foreach ($files as $name => $data) {
    file_put_contents("$dir/$name", $data);
    echo "$name: ".strlen($data).PHP_EOL;
}
