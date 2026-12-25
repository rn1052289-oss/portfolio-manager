@extends('layouts.auth')

@section('title', 'パスワードの確認 | ClientWork Manager')

@section('content')
    <div class="auth-card">
        <div class="auth-card__header">
            <div class="auth-logo">
                <span class="auth-logo__mark">C</span>
                <span class="auth-logo__text">ClientWork Manager</span>
            </div>

            <h1 class="auth-card__title">パスワードの確認</h1>
            <p class="auth-card__lead">続けるには、現在のパスワードを入力してください。</p>
        </div>

        <form action="{{ route('password.confirm.store') }}" method="POST" class="auth-form">
            @csrf

            <div class="form-field">
                <label for="password" class="form-label">パスワード</label>
                <input id="password" type="password" name="password" class="form-input @error('password') is-error @enderror"
                    autocomplete="current-password" autofocus required>
                @error('password')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="auth-button">確認する</button>
        </form>
    </div>
@endsection
