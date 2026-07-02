# GitHubでベータ版として公開する手順

## 1. GitHubで新規リポジトリを作る

GitHubにログインして、右上の **+ → New repository** を選びます。

おすすめ設定:

- Repository name: `shigezone-shorturl-for-woo-wp`
- Description: `Safe short URL slug tool for WooCommerce and WordPress posts/pages.`
- Visibility: 最初は `Public` でも `Private` でもOK。公開テストするなら `Public`。
- Add a README: チェックしない。すでにREADMEがあります。
- Add .gitignore: チェックしない。すでにあります。
- Choose a license: チェックしない。すでにGPLv2があります。

## 2. ローカルからアップロードする方法

ZIPを展開したフォルダで以下を実行します。

```bash
git init
git add .
git commit -m "Initial beta release"
git branch -M main
git remote add origin https://github.com/YOUR_ACCOUNT/shigezone-shorturl-for-woo-wp.git
git push -u origin main
```

`YOUR_ACCOUNT` は自分のGitHubアカウント名に置き換えてください。

## 3. GitHub Releasesでベータ版を出す

1. GitHubリポジトリを開く
2. 右側または上部の **Releases** を開く
3. **Draft a new release** を押す
4. Tagに以下を入力

```text
v1.1.0-beta.1
```

5. Release title:

```text
Shigezone ShortURL for Woo/WP 1.1.0-beta.1
```

6. Descriptionには `RELEASE_NOTES.md` の内容を貼る
7. **Set as a pre-release** にチェックを入れる
8. 配布用ZIP `shigezone-shorturl-for-woo-wp.zip` を添付
9. **Publish release** を押す

## 4. WordPress利用者向けの案内文

公開ページには、最低限こう書くのがおすすめです。

```text
This is a beta release. Please test on a staging site or after taking a full backup.
The plugin does not change existing URLs just by activation. Run Dry Run first.
```

日本語:

```text
これはベータ版です。本番サイトでは、必ずバックアップ後またはステージング環境でテストしてください。
有効化しただけでは既存URLは変更されません。まずDry Runで変更予定を確認してください。
```

## 5. リダイレクトについての説明

このプラグインには内蔵301リダイレクトがありますが、対象は「このプラグインがリダイレクト記録ONの状態で変更したURL」に限られます。

より厳密に管理したい場合は、無料プラグイン **Redirection** を併用してください。

おすすめ案内:

```text
For important production sites, use the built-in redirect feature plus a dedicated redirect plugin such as Redirection for manual verification of critical old URLs.
```

## 6. ベータテスターに確認してもらうこと

- 有効化しただけではURLが変わらないか
- Dry Runに変更予定が正しく出るか
- WooCommerce商品SKUベースURLに変わるか
- SKU空欄時に `p商品ID` で補完されるか
- 投稿/固定ページを `p投稿ID` に短縮できるか
- 旧URLから新URLへ301リダイレクトされるか
- 日本語環境で管理画面が日本語表示されるか

## 7. 次の改善候補

- Redirectionプラグイン向けCSVエクスポート
- 変更対象をID範囲やカテゴリで絞る機能
- 旧URL/新URL対応表のダウンロード
- WP-CLI対応
