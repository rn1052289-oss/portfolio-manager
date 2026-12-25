@extends('layouts.app')

@section('title', '案件編集 | ClientWork Manager')

@section('page-title', '案件編集')
@section('page-description', '案件の内容を変更します。')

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
    </section>
@endsection
