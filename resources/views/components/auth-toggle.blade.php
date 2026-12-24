@php
    $isRegister = request()->routeIs('register');
@endphp

<div class="auth-pill-toggle mb-4" role="tablist" aria-label="Navigasi autentikasi">
    <span class="auth-pill-indicator {{ $isRegister ? 'is-register' : 'is-login' }}" aria-hidden="true"></span>
    <a
        href="{{ route('login') }}"
        role="tab"
        aria-selected="{{ ! $isRegister ? 'true' : 'false' }}"
        class="auth-pill-item {{ ! $isRegister ? 'is-active' : '' }}"
    >
        Login
    </a>
    <a
        href="{{ route('register') }}"
        role="tab"
        aria-selected="{{ $isRegister ? 'true' : 'false' }}"
        class="auth-pill-item {{ $isRegister ? 'is-active' : '' }}"
    >
        Register
    </a>
</div>