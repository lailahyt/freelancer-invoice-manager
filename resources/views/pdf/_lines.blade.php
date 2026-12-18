{{-- Text with line breaks, printed with {{ }} only. Needs $text. --}}
@foreach (preg_split('/\R/', trim((string) $text)) as $line)
    {{ $line }}@if (!$loop->last)
        <br>
    @endif
@endforeach
