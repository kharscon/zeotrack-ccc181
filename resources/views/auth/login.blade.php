<x-guest-layout>
    <header class="auth-heading">
        <small>ENVIRONMENTAL MONITORING</small>
        <h1>Real-Time Carbon Dioxide Monitoring System</h1>
        <p>Welcome back. Sign in to your account.</p>
    </header>
    <x-auth-session-status class="mb-4" :status="session('status')" />
    <form method="POST" action="{{ route('login') }}">
        @csrf
        @if ($errors->any())
    <div role="alert" style="
        background-color: #fef2f2;
        border: 1px solid #fca5a5;
        border-left: 4px solid #dc2626;
        color: #b91c1c;
        padding: 14px 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.5;
    ">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
      @endif
        <div class="auth-field">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email" required autofocus autocomplete="username">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div class="auth-field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="auth-options">
            <label for="remember_me"><input id="remember_me" type="checkbox" name="remember"> Remember me</label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}">Forgot password?</a>
            @endif
        </div>
        <button type="submit" class="auth-primary">Sign In</button>
    </form>
    @if (Route::has('register'))
        <div class="auth-switch">Don't have an account? <a href="{{ route('register') }}">Create an Account</a></div>
    @endif
</x-guest-layout>
