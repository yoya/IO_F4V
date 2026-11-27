IO_F4V
======

English version: [README.en.md](README.en.md)

F4V (Flash Video のうち、ISOBMFF/MP4 形式のもの) の box 構造を扱う PHP ライブラリです。
`IO_F4V` は IO_ISOBMFF の `IO_ISOBMFF` をそのまま継承したクラスで、box の解釈・書き出しは IO_ISOBMFF が行います。
このパッケージには F4V 向けのサンプルツール f4vdump.php が入っています。
IO_Bit と IO_ISOBMFF (と、その依存の IO_ICC) が必要です。
利用に制限はかけません。コピーも改変もご自由にどうぞ。MIT ライセンスにしました。
自分の環境だと動かないとか、機能が欲しいとかいった要望があれば連絡下さい。

# License

MIT License

# Install

```
% composer require yoya/io_f4v
```

サンプルは、Composer で入れたプロジェクトのトップで動かして下さい (IO_F4V と依存ライブラリをカレントディレクトリの `vendor/autoload.php` から読みます)。

# Usage

- f4vdump.php (box の木のダンプ。`-t` で type だけ、`-h` で 16 進ダンプ付き、`-f -` で標準入力から読む)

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

- その他のオプション
  - `-d`: box を読むたびにデバッグ情報を STDERR に出す。
  - `-r`: 厳しく読む。box の長さと中身が合わないなどの不整合を、警告でなくエラーにする (終了コード 1)。

PHP から使う方法 (`parse`, `build`, `getBoxesByTypes` など) は IO_ISOBMFF の README を見て下さい。`new IO_ISOBMFF()` を `new IO_F4V()` に替えれば同じように使えます。

# 設計概要

| クラス | 役割 |
|---|---|
| `IO_F4V` | `IO_ISOBMFF` を継承しただけのクラス (追加のメソッドは無い) |
| `IO_ISOBMFF` (別パッケージ) | box の木の parse / build / dump / tree |
| `IO_Bit`, `IO_ICC` (別パッケージ) | ビット単位の読み書き / ICC プロファイルの表示 |

# 既知の制限

- IO_ISOBMFF の制限をそのまま受け継ぐ (IO_ISOBMFF の README の「既知の制限」を参照)。
- IO_ISOBMFF は主に HEIF/AVIF 向けで、F4V (動画) の box はあまり解釈しない。中まで読むのは moov, trak, mdia と、ftyp, mvhd, tkhd, hdlr など。mdhd, edts, minf (その下の stbl, stsd, stco など), udta や、F4V 独自の box (abst, afra など) は中身を読まない (build では元のバイト列のまま書く)。
- build は stco/co64 (チャンクのオフセット) を書き直さない。mdat より前の box の大きさを変えると、チャンクのオフセットがずれる。
- F4V を build すると、IO_ISOBMFF が STDERR に `ERROR mdat no _mdatId` と出す (出力には影響しない)。
- f4vdump.php の `-v` は受け付けるが、今は何もしない。

# Test

```
% php -d include_path=.:../IO_Bit:../IO_ICC:../IO_ISOBMFF tests/run.php
```

IO_ISOBMFF・IO_Bit・IO_ICC は `vendor/` (composer install した場合) か include_path から読みます。

# Reference

- https://www.adobe.com/devnet/f4v.html
- https://github.com/yoya/IO_ISOBMFF

## IO_Bit の利用箇所

`IO_F4V` は `IO_ISOBMFF` を継承します。box の読み書きは親クラスが担当し、その内部で `IO_Bit` を利用します。 手動配置では `IO_ISOBMFF` とその依存パッケージも読み込めるようにしてください。
Composer を使わずに実行する場合は、各ライブラリを置いたディレクトリを PHP の `include_path` に含めてください。

[IO_Bit Wiki](https://github.com/yoya/IO_Bit/wiki)
