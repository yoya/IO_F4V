IO_F4V
======

This is a PHP library for the box structure of F4V (the ISOBMFF/MP4-based Flash Video format).
`IO_F4V` is a plain subclass of `IO_ISOBMFF` from IO_ISOBMFF; IO_ISOBMFF does the box parsing and writing.
This package contains an F4V sample tool, f4vdump.php.
It requires IO_Bit and IO_ISOBMFF (and IO_ICC, which IO_ISOBMFF depends on).
Not limited in use, free to copy and modify by MIT license.
Please contact me if it doesn't work in your environment or you want new features.

# License

MIT License

# Install

```
% composer require yoya/io_f4v
```

Run the sample at the top of the project where you installed it with Composer (IO_F4V and its dependencies are loaded from `vendor/autoload.php` in the current directory).

# Usage

- f4vdump.php (box tree dump. `-t` for types only, `-h` with a hex dump, `-f -` reads from stdin)

```
% php vendor/yoya/io_f4v/sample/f4vdump.php
Usage: php f4vdump.php -f <f4v_file> [-htvd]
ex) php f4vdump.php -f input.f4v -t
% php vendor/yoya/io_f4v/sample/f4vdump.php -f input.f4v -t
type:ftyp
type:free
type:mdat
type:moov
    type:mvhd version:0 flags:0
    type:trak
        type:tkhd version:0 flags:3
        type:edts
        type:mdia
            type:mdhd
            type:hdlr version:0 flags:0
            type:minf
    type:trak
        type:tkhd version:0 flags:3
        type:edts
        type:mdia
            type:mdhd
            type:hdlr version:0 flags:0
            type:minf
    type:udta
```

```
% php vendor/yoya/io_f4v/sample/f4vdump.php -f input.f4v
|
type:ftyp(offset:0 len:28):File Type and compatibility
  major:f4v  minor:512  alt:isom, iso2, avc1
|
type:free(offset:28 len:8):
|
type:mdat(offset:36 len:1291830):Media Data
|
type:moov(offset:1291866 len:3717):Movie Box
|-  type:mvhd(offset:1291874 len:108):
      version:0 flags:0
      creationTime:0
      modificationTime:0
      timeScale:1000
      duration:2649
(omit)
```

- Other options
  - `-d`: print debug information to STDERR for each box read.
  - `-r`: strict reading. Inconsistencies such as a box whose content does not match its length are errors (exit code 1) instead of warnings.

For use from PHP (`parse`, `build`, `getBoxesByTypes`, ...), see the IO_ISOBMFF README. Replace `new IO_ISOBMFF()` with `new IO_F4V()` and it works the same way.

# Design

| Class | Role |
|---|---|
| `IO_F4V` | Plain subclass of `IO_ISOBMFF` (no added methods) |
| `IO_ISOBMFF` (separate package) | Box tree parse / build / dump / tree |
| `IO_Bit`, `IO_ICC` (separate packages) | Bit-level reading and writing / printing ICC profiles |

# Known limitations

- The limitations of IO_ISOBMFF apply as they are (see "Known limitations" in the IO_ISOBMFF README).
- IO_ISOBMFF mainly targets HEIF/AVIF and parses few of the F4V (video) boxes. It reads into moov, trak and mdia, and parses ftyp, mvhd, tkhd, hdlr and a few others. mdhd, edts, minf (and stbl, stsd, stco, ... under it), udta and F4V-specific boxes (abst, afra, ...) are not parsed (build writes their original bytes).
- build does not rewrite stco/co64 (chunk offsets). If a box before mdat changes its size, the chunk offsets become wrong.
- Building an F4V makes IO_ISOBMFF print `ERROR mdat no _mdatId` to STDERR (the output is not affected).
- f4vdump.php accepts `-v` but it does nothing for now.

# Test

```
% php -d include_path=.:../IO_Bit:../IO_ICC:../IO_ISOBMFF tests/run.php
```

IO_ISOBMFF, IO_Bit and IO_ICC are loaded from `vendor/` (after composer install) or include_path.

# Reference

- https://www.adobe.com/devnet/f4v.html
- https://github.com/yoya/IO_ISOBMFF
