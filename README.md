# IO_F4V

F4V（Flash Video）の box 構造を扱う PHP ライブラリです。

# Usage

```
% php sample/f4vdump.php
Usage: php f4vdump.php -f <f4v_file> [-htvd]
ex) php f4vdump.php -f input.f4v -t
% php sample/f4vdump.php -f t.f4v -t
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

# reference

- https://www.adobe.com/devnet/f4v.html

## IO_Bit の利用箇所

`IO_F4V` は `IO_ISOBMFF` を継承します。box の読み書きは親クラスが担当し、その内部で `IO_Bit` を利用します。 手動配置では `IO_ISOBMFF` とその依存パッケージも読み込めるようにしてください。
Composer を使わずに実行する場合は、各ライブラリを置いたディレクトリを PHP の `include_path` に含めてください。

[IO_Bit Wiki](https://github.com/yoya/IO_Bit/wiki)
