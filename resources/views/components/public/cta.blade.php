@props(['title', 'text' => null, 'label', 'href'])

<section class="cta text-center text-white py-5">
    <div class="container py-3">
        <h2 class="display-6 fw-bold">{{ $title }}</h2>
        @if ($text)
            <p class="lead">{{ $text }}</p>
        @endif
        <a href="{{ $href }}" class="btn btn-brand btn-lg">{{ $label }}</a>
    </div>
</section>
