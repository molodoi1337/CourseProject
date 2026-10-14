@props(['color' => 'neutral'])
<span {{ $attributes->merge(['class' => "badge badge-{$color}"]) }}>{{ $slot }}</span>
