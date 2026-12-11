@props([
    'label',
    'unit',
    'valueId',
    'half' => false
])

<div class="tile{{ $half ? ' half' : '' }}">
    <dt>{{ $label }}</dt>
    <dd>
        <span id="{{ $valueId }}">—</span>
        {{ $unit }}
    </dd>
</div>