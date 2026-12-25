@extends('layouts.auth')

@section('title', 'メールアドレスの確認 | ClientWork Manager')

@section('content')
    <div class="auth-card">
        <div class="auth-card__header">
            <div class="auth-logo">
                <span class="auth-logo__mark">C</span>
                <span class="auth-logo__text">ClientWork Manager</span>
            </div>

            <h1 class="auth-card__title">メールアドレスの確認</h1>
            <p class="auth-card__lead">請求書を送るには、{{ auth()->user()->email }} の確認が必要です。届いた確認メールのリンクを開いてください。</p>
        </div>

        @if (session('status') === 'verification-link-sent')
            <p class="auth-status" role="status">確認メールを送りました。</p>
        @endif

        <form action="{{ route('verification.send') }}" method="POST" class="auth-form">
            @csrf

            <button type="submit" class="auth-button">確認メールを送る</button>
        </form>

        <p class="auth-switch">
            アドレスが違う場合は<a href="{{ route('profile.show') }}">プロフィールで変更</a>してください。
        </p>
    </div>
@endsection
