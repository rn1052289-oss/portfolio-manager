@extends('layouts.app')

@section('title', '案件編集 | ClientWork Manager')

@section('content')
    <section class="page-section">
        <div class="breadcrumb">
            <a href="{{ route('dashboard') }}">ホーム</a>
            <span>/</span>
            <a href="{{ route('projects.index') }}">案件一覧</a>
            <span>/</span>
            <a href="{{ route('projects.show', $project) }}">案件詳細</a>
            <span>/</span>
            <span>案件編集</span>
        </div>

        <div class="page-section__header page-section__header--compact">
            <div>
                <p class="section-label">Project Edit</p>
                <h1 class="section-title">案件編集</h1>
                <p class="section-description">
                    案件の基本情報、進行状況、優先度、予算、スケジュール、カテゴリ・タグを更新します。
                </p>
            </div>

            <a href="{{ route('projects.show', $project) }}" class="button button--secondary">
                詳細へ戻る
            </a>
        </div>

        <div class="project-editor-layout">
            <form action="{{ route('projects.update', $project) }}" method="POST" enctype="multipart/form-data"
                class="project-editor-form">
                @csrf
                @method('PUT')

                @include('projects.partials.form-fields')

                <div class="editor-actions">
                    <a href="{{ route('projects.show', $project) }}" class="button button--secondary">
                        キャンセル
                    </a>

                    <button type="submit" class="button button--primary">
                        更新する
                    </button>
                </div>
            </form>

            <aside class="project-editor-guide">
                <div class="guide-panel">
                    <p class="guide-panel__label">Edit Guide</p>
                    <h2>編集時の注意</h2>
                    <p>
                        ステータス・金額・納期・タグは、案件管理で特に重要です。変更後は詳細画面で内容を確認しましょう。
                    </p>
                </div>

                <div class="guide-step">
                    <span>1</span>
                    <h3>基本情報</h3>
                    <p>
                        案件名・クライアント名・概要など、案件を識別するための情報です。
                    </p>
                </div>

                <div class="guide-step">
                    <span>2</span>
                    <h3>進捗・条件</h3>
                    <p>
                        ステータス、優先度、予算、開始日、納期をまとめて管理します。
                    </p>
                </div>

                <div class="guide-step">
                    <span>3</span>
                    <h3>カテゴリ・タグ</h3>
                    <p>
                        案件分類と特徴タグを更新できます。検索・絞り込みの精度を高めるための情報です。
                    </p>
                </div>

                <div class="guide-step">
                    <span>4</span>
                    <h3>案件画像</h3>
                    <p>
                        新しい画像を選択した場合だけ代表画像を差し替えます。未選択なら既存画像を維持します。
                    </p>
                </div>
            </aside>
        </div>
    </section>
@endsection
