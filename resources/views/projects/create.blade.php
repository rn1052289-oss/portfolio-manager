@extends('layouts.app')

@section('title', '案件作成 | ClientWork Manager')

@section('content')
    <section class="page-section">
        <div class="breadcrumb">
            <a href="{{ route('dashboard') }}">ホーム</a>
            <span>/</span>
            <a href="{{ route('projects.index') }}">案件一覧</a>
            <span>/</span>
            <span>案件作成</span>
        </div>

        <div class="page-section__header page-section__header--compact">
            <div>
                <p class="section-label">Project Form</p>
                <h1 class="section-title">案件作成</h1>
                <p class="section-description">
                    案件の基本情報、進行状況、優先度、予算、スケジュール、カテゴリ・タグを登録します。
                </p>
            </div>

            <a href="{{ route('projects.index') }}" class="button button--secondary">
                案件一覧へ戻る
            </a>
        </div>

        <div class="project-editor-layout">
            <form action="{{ route('projects.store') }}" method="POST" enctype="multipart/form-data"
                class="project-editor-form">
                @csrf

                @include('projects.partials.form-fields')

                <div class="editor-actions">
                    <a href="{{ route('projects.index') }}" class="button button--secondary">
                        戻る
                    </a>

                    <button type="submit" class="button button--primary">
                        保存
                    </button>
                </div>
            </form>

            <aside class="project-editor-guide">
                <div class="guide-panel">
                    <p class="guide-panel__label">Form Guide</p>
                    <h2>なぜフィールドを分けるのか</h2>
                    <p>
                        関連する情報をグループ化することで、入力のしやすさ・見やすさ・管理のしやすさが上がります。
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
                        案件を分類し、タグで特徴を追加できます。あとから検索や絞り込みにも使いやすくなります。
                    </p>
                </div>

                <div class="guide-step">
                    <span>4</span>
                    <h3>案件画像</h3>
                    <p>
                        案件を視覚的に識別しやすくする代表画像を登録できます。画像なしでも案件作成は可能です。
                    </p>
                </div>
            </aside>
        </div>
    </section>
@endsection
