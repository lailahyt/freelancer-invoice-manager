@props(['title' => null])

<section {{ $attributes->class(['card']) }}>
    <div class="card-body">
        @if ($title)
            <h2 class="card-heading h3">{{ $title }}</h2>
        @endif

        {{ $slot }}
    </div>
</section>
