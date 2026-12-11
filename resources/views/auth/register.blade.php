<x-guest-layout>
    <header class="auth-heading">
        <small>ENVIRONMENTAL MONITORING</small>
        <h1>Real-Time Carbon Dioxide Monitoring System</h1>
        <p>Create your account to get started.</p>
    </header>
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <div class="auth-field">
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Enter your full name" required autofocus autocomplete="name">
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div class="auth-field">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Enter your email" required autocomplete="username">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div class="auth-field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" placeholder="Enter your password" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div class="auth-field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Confirm your password" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>
        <button type="submit" class="auth-primary">Create Account</button>
    </form>
    <div class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign In</a></div>
</x-guest-layout>
