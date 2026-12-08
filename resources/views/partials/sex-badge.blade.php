
@php
    $labels = [
        1 => ['Férfi', 'text-bg-primary'],
        2 => ['Női', 'text-bg-danger'],
        3 => ['Uniszex', 'text-bg-success'],
    ];
    [$label, $class] = $labels[(int) ($sex ?? 0)] ?? ['Ismeretlen', 'text-bg-secondary'];
@endphp
<span class="badge {{ $class }}">{{ $label }}</span>
