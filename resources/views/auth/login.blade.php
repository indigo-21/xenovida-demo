<x-public-layout title="My Account" description="Sign in to your account." :promo="false">
    <section class="bg-soft py-5">
        <div class="container py-lg-4" style="max-width:480px">
            <div class="text-center mb-4">
                <p class="eyebrow mb-1" style="color:var(--pk-aqua)">My Account</p>
                <h1 class="section-title mb-1">Login</h1>
                <p class="text-muted mb-0">Sign in to manage your account.</p>
            </div>

            <div class="card border-0 shadow-sm p-4">
                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email address</label>
                        <input type="email" id="email" name="email"
                            class="form-control form-control-lg @error('email') is-invalid @enderror"
                            value="{{ old('email') }}" placeholder="you@example.com"
                            required autofocus autocomplete="username">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <label for="password" class="form-label fw-semibold">Password</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="small">Forgot your password?</a>
                            @endif
                        </div>
                        <input type="password" id="password" name="password"
                            class="form-control form-control-lg @error('password') is-invalid @enderror"
                            placeholder="Password" required autocomplete="current-password">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember"
                            {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>

                    <button type="submit" class="btn btn-brand btn-lg w-100">Login</button>
                </form>

                @if (Route::has('register'))
                    <hr class="my-4">
                    <p class="text-center mb-0">
                        New here? <a href="{{ route('register') }}" class="fw-semibold">Create an account</a>
                    </p>
                @endif
            </div>

            <p class="text-center small mt-4 mb-0">
                <a href="{{ route('home') }}"><i class="bi bi-arrow-left"></i> Back to website</a>
            </p>
        </div>
    </section>
</x-public-layout>
