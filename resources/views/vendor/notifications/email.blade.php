<x-mail::message>
@if (! empty($greeting))
# {{ $greeting }}
@else
# Halo,
@endif

@foreach ($introLines as $line)
{{ $line }}

@endforeach

@isset($actionText)
<?php
    $color = match ($level) {
        'success', 'error' => $level,
        default => 'primary',
    };
?>
<x-mail::button :url="$actionUrl" :color="$color">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

@if (! empty($salutation))
{{ $salutation }}
@else
Salam hangat,<br>
{{ config('app.name') }}
@endif

@isset($actionText)
<x-slot:subcopy>
Bila tombol "{{ $actionText }}" tidak berfungsi, salin dan tempel tautan berikut ke browser Anda: <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
