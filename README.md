# ClientWork Manager

フリーランス・小規模事業者向けの業務管理アプリです。
顧客と案件の登録から、請求書の送付、オンライン決済、入金の確認までを1つの画面で行えます。

Laravelの学習用に個人で開発しています。画面に写っている会社名・氏名・金額はすべてデモデータです。

![ダッシュボード](public/images/lp/dashboard.png)

| 案件一覧 | 請求書一覧 | 請求書詳細 |
| --- | --- | --- |
| ![案件一覧](public/images/lp/projects-index.png) | ![請求書一覧](public/images/lp/invoices-index.png) | ![請求書詳細](public/images/lp/invoice-detail.png) |

## できること

| 機能 | 内容 |
| --- | --- |
| 顧客 | 連絡先と名刺画像（表・裏）の管理、CSV出力 |
| 案件 | 顧客・カテゴリ・タグとの紐づけ、検索と絞り込み、CSV出力 |
| タスク | 案件ごとの進捗率、ドラッグでの並び替え、期限のメール通知、CSV出力 |
| 請求書 | 自動採番、PDF作成、メール送付、振込の入金記録、キャンセル、期限超過の自動判定 |
| オンライン決済 | 顧客がログインせずに支払える公開ページ（Stripe） |
| アカウント | 登録、メールアドレスの確認、ログイン、パスワード再設定、請求書に載せる事業者情報 |

## 請求書から入金までの流れ

```mermaid
flowchart LR
    A[請求書を作成<br>下書き] --> B[PDFを付けて<br>メール送付]
    B --> C[顧客が公開ページで<br>カード払い]
    C --> D[Stripeが<br>Webhookで通知]
    D --> E[入金済み]
    B --> F[銀行振込]
    F --> G[入金を手動で記録]
    G --> E
```

| 状態 | 編集 | 削除 | 顧客の公開ページ |
| --- | --- | --- | --- |
| 下書き | できる | できる（決済の記録がない場合） | 表示しない（404） |
| 送信済み | できない | できない | 支払える |
| 期限超過 | できない | できない | 支払える |
| 入金済み | できない | できない | 支払い済みと表示 |
| キャンセル | できない | できない | キャンセルと表示 |

入金の記録とキャンセルは取り消せません。

## 設計で決めたこと

お金を扱うため、次の点は特に注意して実装しています。

**入金済みにするのは、Stripeに確認できたときだけ**
ブラウザの完了画面は途中で閉じられることも、書き換えられることもあります。署名を検証したWebhookを受け取ったうえで、Stripeから最新の状態を取り直して反映します。通知が前後して届いても、一度入金済みになった記録は古い状態で上書きしません。
→ [StripeWebhookController](app/Http/Controllers/Api/Webhook/StripeWebhookController.php)、[PaymentIntentSynchronizer](app/Services/Stripe/PaymentIntentSynchronizer.php)

**外部との通信中は、DBをロックしない**
Stripeの応答やメール送信が遅れると、ロックを待つ他の処理まで止まります。「確認する」「通信する」「保存する」を分け、保存の直前にもう一度状態を確かめます。
→ [CreateInvoicePaymentIntentAction](app/Actions/Payment/CreateInvoicePaymentIntentAction.php)、[SendInvoiceAction](app/Actions/Invoice/SendInvoiceAction.php)

**二重払いを防ぐ**
同じ請求書の同じ試行には、毎回同じ冪等性キーを使います。振込を記録するときは、開始済みのカード決済をStripe側で先に取り消します。
→ [CloseInvoiceAction](app/Actions/Invoice/CloseInvoiceAction.php)

**金額はブラウザの値を信用しない**
消費税と合計は、送られてきた値を使わずサーバーで計算し直します。金額はすべて整数で扱います。

**発行した請求書の内容は変わらない**
請求先と発行者の情報は、請求書を保存した時点のものを写して持ちます。後から顧客名や口座を変えても、発行済みの請求書には影響しません。口座番号は暗号化して保存します。

**他人のデータには触れない**
案件・顧客・タスク・請求書・分類の操作は、すべてPolicyで所有者を確認します。公開ページのURLには、連番ではなく推測できないUUIDを使います。

## 使用技術

| 分類 | 技術 |
| --- | --- |
| サーバー | PHP 8.3以上、Laravel 13、MySQL 8.4 |
| 画面 | Blade、CSS、JavaScript、Vite 8、SortableJS |
| 認証 | Laravel Fortify |
| 決済 | Stripe（PaymentIntent、Payment Element、Webhook） |
| PDF | Dompdf、IPAフォント |
| 開発環境 | Laravel Sail（Docker）、Mailpit、phpMyAdmin |
| 品質 | PHPUnit 12、Laravel Pint、GitHub Actions |

## 動かし方

Docker DesktopとComposerが必要です。

```bash
git clone https://github.com/rn1052289-oss/portfolio-manager.git
cd portfolio-manager
composer install
cp .env.example .env

./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

| 画面 | URL |
| --- | --- |
| アプリ | http://localhost |
| 送信したメールの確認（Mailpit） | http://localhost:8025 |
| phpMyAdmin | http://localhost:8080 |

### デモデータ

```bash
./vendor/bin/sail artisan db:seed --class=DemoSeeder
```

メールアドレス `demo@clientwork.test`、パスワード `password` でログインできます。

### オンライン決済を試す

Stripeの設定がなくても、決済以外の機能はすべて使えます。
試す場合は、Stripeのテスト用キーを `.env` に設定します。

```env
STRIPE_KEY=pk_test_xxxxxxxxxxxxx
STRIPE_SECRET=sk_test_xxxxxxxxxxxxx
STRIPE_WEBHOOK_SECRET=whsec_xxxxxxxxxxxxx
```

入金の通知を手元で受け取るには、Stripe CLIを使います。表示された `whsec_` で始まる値を `STRIPE_WEBHOOK_SECRET` に設定してください。

```bash
stripe listen --forward-to http://localhost/api/webhooks/stripe
```

カード番号は、Stripeのテスト用 `4242 4242 4242 4242` を使います。

### 毎日の自動処理

| 時刻 | コマンド | 内容 |
| --- | --- | --- |
| 0:05 | `invoices:mark-overdue` | 支払期限を過ぎた送信済みの請求書を、期限超過にする |
| 9:00 | `tasks:send-due-notifications` | 期限の3日前・前日・当日・超過後に、未完了のタスクをメールで知らせる |

手元で動かす場合は `./vendor/bin/sail artisan schedule:work` を実行したままにします。
本番では、サーバーのcronから `php artisan schedule:run` を毎分実行してください。

通知の対象だけを確かめるときは、送信せずに一覧を表示できます。

```bash
./vendor/bin/sail artisan tasks:send-due-notifications --dry-run --date=2030-07-10
```

## テスト

```bash
./vendor/bin/sail artisan test
./vendor/bin/sail pint --test
```

GitHubでは、mainへの反映時とプルリクエストの作成時に、PHP 8.3と8.5で自動実行します。
Stripeとの通信とメール送信はテスト用の代役に置き換えているため、キーの設定は不要です。

決済まわりは、Webhookの順番の入れ替わりと再送、金額や通貨の食い違い、通信中のキャンセル、二重の開始など、正常に進まない場合を重点的に確認しています。

## 主なフォルダ

```text
app/
├── Actions/      請求書の送付、入金の記録、決済の開始など、1つの業務操作
├── Console/      毎日の自動処理
├── Http/         画面の受け口と入力チェック
├── Models/       データと関連
├── Policies/     所有者の確認
└── Services/     採番、PDF、CSV、検索、Stripeとの同期
tests/
├── Fakes/        Stripeの代役
├── Feature/      画面と業務の流れ
└── Unit/         部品ごと
```

## 未対応

- 返金と一部入金
- メール送信のキュー化（現在は送信が終わるまで画面が待ちます）
- 軽減税率など、10%以外の税率
- 本番環境への公開
