@extends('layouts.app')

@section('title', '案件作成 | ClientWork Manager')

@section('page-title', '案件作成')
@section('page-description', '案件の基本情報、進捗、予算、日程を登録します。')

@section('content')
    <section class="page-section">
        <div class="breadcrumb">
            <a href="{{ route('dashboard') }}">ホーム</a>
            <span>/</span>
            <a href="{{ route('projects.index') }}">案件一覧</a>
            <span>/</span>
            <span>案件作成</span>
        </div>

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
    </section>
@endsection
