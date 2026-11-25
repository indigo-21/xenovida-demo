<footer class="site-footer py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <x-public.brand />
                <p class="mt-3 small">Front-end demo recreation for development purposes. Not the official site.</p>
            </div>
            <div class="col-6 col-lg-2">
                <h4 class="h6">Shop</h4>
                <ul class="list-unstyled small">
                    <li><a href="{{ route('home') }}#menu">Menu</a></li>
                    <li><a href="{{ route('athletes') }}">Athletes</a></li>
                    <li><a href="{{ route('home') }}#plans">Meal plans</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h4 class="h6">Help</h4>
                <ul class="list-unstyled small">
                    <li><a href="{{ route('home') }}#faq">FAQ</a></li>
                    <li><a href="{{ route('home') }}#how">How it works</a></li>
                    <li><a href="{{ route('login') }}">My Account</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h4 class="h6">Get offers</h4>
                <form id="newsletter" class="input-group" novalidate>
                    <input type="email" class="form-control" placeholder="Email address" aria-label="Email address" required>
                    <button class="btn btn-brand" type="submit">Join</button>
                    <div class="invalid-feedback">Enter a valid email.</div>
                </form>
                <p id="newsMsg" class="small mt-2 mb-0"></p>
            </div>
        </div>
    </div>
</footer>
