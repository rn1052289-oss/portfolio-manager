@extends('layouts.auth')

@section('title', '新しいパスワードの設定 | ClientWork Manager')

@section('content')
    <div class="auth-card">
        <div class="auth-card__header">
            <div class="auth-logo">
                <span class="auth-logo__mark">C</span>
                <span class="auth-logo__text">ClientWork Manager</span>
            </div>

            <h1 class="auth-card__title">新しいパスワードの設定</h1>
            <p class="auth-card__lead">8文字以上で設定してください。</p>
        </div>

        <form action="{{ route('password.update') }}" method="POST" class="auth-form">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div class="form-field">
                <label for="email" class="form-label">メールアドレス</label>
                <input id="email" type="email" name="email" value="{{ old('email', $request->query('email')) }}" class="form-input @error('email') is-error @enderror"
                    autocomplete="username" required>
                @error('email')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="password" class="form-label">新しいパスワード</label>
                <input id="password" type="password" name="password" class="form-input @error('password') is-error @enderror"
                    autocomplete="new-password" autofocus required>
                @error('password')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="form-field">
                <label for="password_confirmation" class="form-label">新しいパスワード（確認）</label>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-input @error('password_confirmation') is-error @enderror"
                    autocomplete="new-password" required>
                @error('password_confirmation')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="auth-button">パスワードを変更する</button>
        </form>

        <p class="auth-switch">
            <a href="{{ route('login') }}">ログイン画面へ戻る</a>
        </p>
    </div>
@endsection
