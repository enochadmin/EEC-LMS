@props(['as' => 'div'])

<{{ $as }} {{ $attributes->merge(['class' => 'rounded-2xl border border-gray-200 bg-white shadow-theme-xs']) }}>
    {{ $slot }}
</{{ $as }}>