<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ClientWork Manager | フリーランス向け案件管理アプリ</title>

    <meta name="description" content="ClientWork Managerは、案件・顧客・タスク・請求書・決済をひとつにつなげて管理できる、フリーランス・小規模事業者向けの業務管理アプリです。">

    @vite('resources/css/app.css')
</head>

<body class="landing-page">
    <a class="landing-skip-link" href="#main-content">
        本文へ移動
    </a>

    <header class="landing-header">
        <div class="landing-container landing-header__inner">
            <a class="landing-brand" href="{{ url('/') }}" aria-label="ClientWork Manager トップページ">
                <span class="landing-brand__logo">
                    <img src="{{ asset('images/clientwork-manager-logo.png') }}" alt="" width="40" height="40">
                </span>

                <span class="landing-brand__copy">
                    <strong class="landing-brand__name">
                        ClientWork Manager
                    </strong>

                    <span class="landing-brand__description">
                        フリーランス向け案件管理アプリ
                    </span>
                </span>
            </a>

            <nav class="landing-header__navigation" aria-label="メインナビゲーション">
                <a href="#about">
                    できること
                </a>

                <a href="#screens">
                    実際の画面
                </a>
            </nav>

            <div class="landing-header__actions">
                @auth
                    <a class="landing-button landing-button--primary landing-button--small" href="{{ route('dashboard') }}">
                        ダッシュボードへ
                    </a>
                @else
                    <a class="landing-button landing-button--secondary landing-button--small" href="{{ route('login') }}">
                        ログイン
                    </a>

                    <a class="landing-button landing-button--primary landing-button--small" href="{{ route('register') }}">
                        アカウントを登録
                    </a>
                @endauth
            </div>

            <details class="landing-mobile-menu">
                <summary aria-label="メニューを開く">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </summary>

                <div class="landing-mobile-menu__panel">
                    <nav aria-label="スマートフォン用ナビゲーション">
                        <a href="#about">
                            できること
                        </a>

                        <a href="#screens">
                            実際の画面
                        </a>
                    </nav>

                    <div class="landing-mobile-menu__actions">
                        @auth
                            <a class="landing-button landing-button--primary" href="{{ route('dashboard') }}">
                                ダッシュボードへ
                            </a>
                        @else
                            <a class="landing-button landing-button--secondary" href="{{ route('login') }}">
                                ログイン
                            </a>

                            <a class="landing-button landing-button--primary" href="{{ route('register') }}">
                                アカウントを登録
                            </a>
                        @endauth
                    </div>
                </div>
            </details>
        </div>
    </header>

    <main id="main-content">
        <section class="landing-hero">
            <div class="landing-container landing-hero__inner">
                <div class="landing-hero__content">
                    <p class="landing-eyebrow">
                        フリーランス・小規模事業者向け
                    </p>

                    <h1 class="landing-hero__title">
                        ひとりで抱える仕事を助け、
                        <span>
                            支えるツール。
                        </span>
                    </h1>

                    <p class="landing-hero__description">
                        案件・タスク・顧客・請求をまとめて、
                        <br>
                        日々の仕事を整理する秘書のようなツールです。
                    </p>

                    <div class="landing-hero__actions">
                        @auth
                            <a class="landing-button landing-button--primary landing-button--large"
                                href="{{ route('dashboard') }}">
                                ダッシュボードを開く
                            </a>
                        @else
                            <a class="landing-button landing-button--primary landing-button--large"
                                href="{{ route('register') }}">
                                アカウントを登録
                            </a>
                        @endauth

                        <a class="landing-button landing-button--secondary landing-button--large" href="#screens">
                            実際の画面を見る
                        </a>
                    </div>
                </div>

                <div class="landing-hero__visual">
                    <div class="landing-product-shot">
                        <img src="{{ asset('images/lp/dashboard.png') }}" alt="ClientWork Managerのダッシュボード画面"
                            width="1440" height="900">
                    </div>

                    <p class="landing-product-shot__caption">
                        実際のアプリ画面
                    </p>
                </div>
            </div>
        </section>

        <section id="about" class="landing-workflow">
            <div class="landing-container landing-workflow__inner">
                <div class="landing-workflow__heading">
                    <h2>
                        案件の登録から、
                        <br>
                        入金の確認まで。
                    </h2>
                </div>

                <div class="landing-workflow__list">
                    <div class="landing-workflow-item">
                        <h3>優先する案件が分かる</h3>
                        <p>納期・優先度・タスクの進み具合を、案件ごとに並べて確認できます。</p>
                    </div>

                    <div class="landing-workflow-item">
                        <h3>期限の近いタスクを見落とさない</h3>
                        <p>今日が期限のタスクをダッシュボードに出し、3日前と前日にもメールで知らせます。</p>
                    </div>

                    <div class="landing-workflow-item">
                        <h3>請求書の作成から入金まで続けて進む</h3>
                        <p>PDFの作成とメール送信のあと、顧客はカードで支払えます。入金は請求書に自動で反映されます。</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="screens" class="landing-screens">
            <div class="landing-container">
                <div class="landing-section-heading">
                    <h2>
                        実際の画面
                    </h2>
                </div>

                @php
                    $screens = [
                        ['file' => 'dashboard', 'title' => 'ダッシュボード', 'text' => '今月の売上見込みと、今日が期限のタスクを最初に確認できます。'],
                        ['file' => 'projects-index', 'title' => '案件一覧', 'text' => '進捗、優先度、納期で案件を絞り込めます。'],
                        ['file' => 'invoices-index', 'title' => '請求書一覧', 'text' => '入金待ちと期限超過の請求書が分かります。'],
                        ['file' => 'invoice-detail', 'title' => '請求書詳細', 'text' => 'PDFの作成、メール送信、入金の記録をここから行います。'],
                    ];
                @endphp

                <div class="landing-screen-tabs" aria-label="表示する画面">
                    @foreach ($screens as $screen)
                        <button type="button" class="landing-screen-tab" data-screen
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            data-image="{{ asset("images/lp/{$screen['file']}.png") }}"
                            data-text="{{ $screen['text'] }}">
                            {{ $screen['title'] }}
                        </button>
                    @endforeach
                </div>

                <figure class="landing-screen-feature">
                    <img id="landing-screen-image" src="{{ asset('images/lp/dashboard.png') }}"
                        alt="ダッシュボードの画面" width="1440" height="900">

                    <figcaption id="landing-screen-text" aria-live="polite">{{ $screens[0]['text'] }}</figcaption>
                </figure>
            </div>
        </section>

        <section class="landing-message">
            <div class="landing-container landing-message__inner">
                <h2>まずは案件を1件、<br>登録してみてください。</h2>

                <p>登録した案件に、タスクと請求書をつなげて管理できます。</p>

                <div class="landing-message__actions">
                    @auth
                        <a class="landing-button landing-button--cta landing-button--large" href="{{ route('dashboard') }}">
                            ダッシュボードを開く
                        </a>
                    @else
                        <a class="landing-button landing-button--cta landing-button--large" href="{{ route('register') }}">
                            アカウントを登録
                        </a>
                    @endauth
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-container landing-footer__inner">
            <div class="landing-footer__brand">
                <div class="landing-footer__brand-row">
                    <span class="landing-footer__logo">
                        <img src="{{ asset('images/clientwork-manager-logo.png') }}" alt="" width="40" height="40">
                    </span>

                    <strong>
                        ClientWork Manager
                    </strong>
                </div>

                <p>
                    フリーランス・小規模事業者向け案件管理アプリ
                </p>
            </div>

            <div class="landing-footer__links">
                <a href="#about">
                    できること
                </a>

                <a href="#screens">
                    実際の画面
                </a>

                <a href="{{ route('login') }}">
                    ログイン
                </a>
            </div>

            <small>
                © {{ now()->year }} ClientWork Manager
            </small>
        </div>
    </footer>

    <script>
        const screenImage = document.querySelector('#landing-screen-image');
        const screenText = document.querySelector('#landing-screen-text');
        const screenButtons = document.querySelectorAll('[data-screen]');

        screenButtons.forEach((button) => {
            button.addEventListener('click', () => {
                screenImage.src = button.dataset.image;
                screenImage.alt = `${button.textContent.trim()}の画面`;
                screenText.textContent = button.dataset.text;

                screenButtons.forEach((other) => {
                    other.setAttribute('aria-pressed', String(other === button));
                });
            });
        });
    </script>
</body>

</html>