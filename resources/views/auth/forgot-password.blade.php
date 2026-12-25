@extends('layouts.auth')

@section('title', 'パスワードの再設定 | ClientWork Manager')

@section('content')
    <div class="auth-card">
        <div class="auth-card__header">
            <div class="auth-logo">
                <span class="auth-logo__mark">C</span>
                <span class="auth-logo__text">ClientWork Manager</span>
            </div>

            <h1 class="auth-card__title">パスワードの再設定</h1>
            <p class="auth-card__lead">登録したメールアドレスへ、再設定用のリンクを送ります。</p>
        </div>

        @if (session('status'))
            <p class="auth-status" role="status">{{ session('status') }}</p>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="auth-form">
            @csrf

            <div class="form-field">
                <label for="email" class="form-label">メールアドレス</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input @error('email') is-error @enderror"
                    autocomplete="email" autofocus required>
                @error('email')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="auth-button">再設定メールを送る</button>
        </form>

        <p class="auth-switch">
            <a href="{{ route('login') }}">ログイン画面へ戻る</a>
        </p>
    </div>
@endsection
