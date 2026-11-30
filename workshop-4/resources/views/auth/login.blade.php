<x-layouts.app title="Login">
    <h1>Login</h1>

    <form action="{{ route('login.post') }}" method="POST">
        @csrf

        <x-form-input name="email" label="Email" type="email" />
        <x-form-input name="password" label="Password" type="password" />

        <button type="submit" class="btn">Login</button>
        <a href="{{ route('register') }}">Create an account</a>
    </form>
</x-layouts.app>
