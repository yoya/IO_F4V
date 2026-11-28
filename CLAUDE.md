# IO_F4V

F4V (ISOBMFF 形式の Flash Video) の box 構造を扱う PHP ライブラリ (IO_ISOBMFF を継承、IO_Bit・IO_ICC にも間接的に依存)。本体は [IO/F4V.php](IO/F4V.php) だが中身は空で、処理はすべて IO_ISOBMFF にある。F4V 向けのサンプルは [sample/f4vdump.php](sample/f4vdump.php) だけ。

# 互換性

IO_F4V に依存するライブラリは無い (`../IO_*/composer.json` と require を grep して確認。IO_FLV は別物で IO_F4V を使っていない)。利用者は sample/ と外部の人。
一方、IO_F4V の挙動はほぼ IO_ISOBMFF で決まる。F4V の不具合の多くは IO_ISOBMFF 側で直すことになるので、その場合は IO_ISOBMFF の CLAUDE.md に従う。

- 既存の挙動を変える修正は、依存側 (`../IO_*`) と sample/ での使われ方を grep で確かめてから行う。
- 明らかなバグ修正以外で挙動が変わるもの (サンプルの出力形式、オプション、エラー時の動きなど) は、メジャーバージョンを上げて扱う。

# テスト

`php tests/run.php` で回帰テストを実行する (失敗すると終了コード 1)。
IO_ISOBMFF・IO_Bit・IO_ICC は vendor/ (composer install) か include_path から読む。例: `php -d include_path=.:../IO_Bit:../IO_ICC:../IO_ISOBMFF tests/run.php`。
テストのデータはテストの中で組み立てる。追跡しているサンプルの F4V ファイルは無い。
バグを直したら、ここにテストを足す。

# リリース作業

バージョン番号は指示されたものを使う。進め方は過去のリリースの形に倣い、迷う点や手順に無い気づきがあれば報告する。

1. 変更の把握
   - 手元が公開済みの状態と揃っていて、リリースに含めない変更が混じっていないことを確かめる。
   - 前回のタグから何が変わったかを、コミットの本文まで読んで把握する。
2. 動作の確認
   - `tests/run.php` が通ることを確かめる。挙動を変えた箇所があれば、f4vdump.php で壊れないことも確かめる。
3. README の更新
   - README.md と README.en.md が、今回の変更を含めた現状を表しているか見直し、必要なら直す。両者の内容は揃える。
   - 直す必要が無ければ、そう判断したことを報告する。
   - 直したものは、バージョン番号の変更とは別のコミットにする。
4. バージョン番号の更新
   - ソースにバージョン表記は無い。タグがバージョン番号になるので、このステップは無い。
5. タグ
   - `1.0.0` のように v なし、3 桁でタグを打ち、ブランチと一緒に公開する。まだタグは無く、最初のリリースは `1.0.0`。
6. GitHub リリース
   - これまで GitHub リリースは作っていない。作るよう指示されたら、タイトルは変更の要約にし、利用者が読んで分かる言葉で書く。
7. Wiki
   - Wiki は別リポジトリ (`git@github.com:yoya/IO_F4V.wiki.git`)。Home (紹介・インストール・ページ一覧) がある。設計やメソッド一覧は IO_ISOBMFF の Wiki を指している。
   - Format (ファイル形式の解説。入門から実務までの 4 段階、図は Wiki の images/ の SVG) のページもある。形式の扱いを変えたら (読めるようになった版や拡張、直した制限など)、その記述も直す。
   - 今回の変更で古くなった記述が無いか見て、あれば直す。README と食い違わないようにする。
8. 反映の確認
   - Packagist (`yoya/io_f4v`) に新しい版が反映されていることを確かめる (リリースを作ったなら、最新版として見えていることも)。
   - まだ Packagist に登録されていない。最初のリリースの前に登録が要る。

## 依存の順序

- Packagist には io_icc → io_isobmff → io_f4v の順に出す。io_f4v は io_isobmff の新しい版が Packagist に出てから出す。
- io_isobmff のメジャーバージョンが上がったら、composer.json の `yoya/io_isobmff` の制約がそれを許すように直す。
  今は `"yoya/io_isobmff": "^4.0"`, `"yoya/io_bit": "^4.0"`。IO_ISOBMFF 2.x は IO_Bit 2.x を要求するので選ばない。

公開する文書 (コミットメッセージ、リリースノート、README、Wiki) には、`./tmp/` 由来のファイル名や中身を入れない。
