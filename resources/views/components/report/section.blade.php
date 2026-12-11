@props(['number', 'title', 'id' => null])

<section class="card card-outline card-light mb-3 rb-section" @if ($id) id="{{ $id }}" @endif>
    <div class="card-header">
        <h5 class="card-title mb-0"><span class="rb-number">{{ $number }}</span> {{ $title }}</h5>
    </div>
    <div class="card-body">
        {{ $slot }}
    </div>
</section>
