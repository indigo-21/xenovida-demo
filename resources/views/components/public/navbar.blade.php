@props(['cart' => false])

@php
    $links = [
        ['label' => 'Menu', 'href' => route('home').'#menu', 'active' => request()->routeIs('home')],
        ['label' => 'Athletes', 'href' => route('athletes'), 'active' => request()->routeIs('athletes')],
        ['label' => 'Meal Plans', 'href' => route('home').'#plans', 'active' => false],
        ['label' => 'How it works', 'href' => route('home').'#how', 'active' => false],
        ['label' => 'Reviews', 'href' => route('home').'#reviews', 'active' => false],
        ['label' => 'FAQ', 'href' => route('home').'#faq', 'active' => false],
        // "My Account" sends visitors to the application's login page.
        ['label' => 'My Account', 'href' => route('login'), 'active' => request()->routeIs('login')],
    ];
@endphp

<header class="sticky-top">
    <nav class="navbar navbar-expand-lg site-nav" aria-label="Main">
        <div class="container">
            <x-public.brand class="navbar-brand" />

            <div class="d-flex align-items-center gap-2 order-lg-3">
                @if ($cart)
                    <button class="btn btn-cart position-relative" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#cartPanel" aria-label="Open basket">
                        <i class="bi bi-basket3"></i>
                        <span id="cartCount" class="badge rounded-pill cart-badge">0</span>
                    </button>
                @endif
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse order-lg-2" id="mainNav">
                <ul class="navbar-nav mx-lg-auto">
                    @foreach ($links as $link)
                        <li class="nav-item">
                            <a class="nav-link {{ $link['active'] ? 'active' : '' }}"
                                @if ($link['active']) aria-current="page" @endif
                                href="{{ $link['href'] }}">{{ $link['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('home') }}#menu" class="btn btn-brand d-lg-none mt-2">Build your box</a>
            </div>

            <a href="{{ route('home') }}#menu" class="btn btn-brand d-none d-lg-inline-block order-lg-4 ms-3">Build your box</a>
        </div>
    </nav>
</header>
