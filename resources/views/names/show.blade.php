@extends('layouts.app')

@section('title', $details['name'])

@section('content')
    <a href="{{ route('names.index') }}" class="d-inline-block mb-3">&larr; Vissza a listához</a>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
        <h1 class="display-5 fw-semibold name-title mb-0">{{ $details['name'] }}</h1>
        @include('partials.sex-badge', ['sex' => $details['sex'] ?? null])
        @if (isset($details['certificate']))
            <span class="badge {{ $details['certificate'] ? 'text-bg-light border' : 'text-bg-warning' }}">
                {{ $details['certificate'] ? 'Anyakönyvezhető' : 'Nem anyakönyvezhető' }}
            </span>
        @endif
    </div>
    @if (! empty($details['phonetic']))
        <p class="text-secondary mb-4">Szótagolva: <strong>{{ $details['phonetic'] }}</strong></p>
    @else
        <div class="mb-4"></div>
    @endif

    @foreach ($partialErrors as $message)
        <div class="alert alert-warning py-2">{{ $message }}</div>
    @endforeach

    <div class="row g-4">

        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header fw-semibold">Leírás</div>
                <div class="card-body">
                    @if (! empty($details['description']))
                        <p class="mb-0">{!! nl2br(e($details['description'])) !!}</p>
                    @else
                        <p class="text-secondary mb-0">Ehhez a névhez nincs leírás.</p>
                    @endif

                    @if (! empty($details['descriptionEnglish']))
                        <hr>
                        <p class="small text-secondary mb-1">Angolul:</p>
                        <p class="mb-0 fst-italic">{!! nl2br(e($details['descriptionEnglish'])) !!}</p>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-semibold">Statisztika – születési anyakönyvi adatok</div>
                <div class="card-body">
                    @if (empty($stats))
                        <p class="text-secondary mb-0">Ehhez a névhez nincs statisztikai adat.</p>
                    @else
                        <p class="mb-3">
                            A listázott években összesen <strong>{{ number_format($statsTotal, 0, ',', ' ') }}</strong>
                            újszülött kapta első utónévként.
                        </p>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                <tr>
                                    <th>Év</th>
                                    <th>Nem</th>
                                    <th class="text-end">1. utónévként</th>
                                    <th class="text-end">2. utónévként</th>
                                    <th style="width: 35%"></th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach ($stats as $row)
                                    <tr>
                                        <td>{{ $row['year'] ?? '–' }}</td>
                                        <td>@include('partials.sex-badge', ['sex' => $row['sex'] ?? null])</td>
                                        <td class="text-end">{{ number_format((int) ($row['first'] ?? 0), 0, ',', ' ') }}</td>
                                        <td class="text-end">{{ number_format((int) ($row['middle'] ?? 0), 0, ',', ' ') }}</td>
                                        <td class="ps-3">
                                            <div class="stat-bar"
                                                 style="width: {{ round(((int) ($row['first'] ?? 0)) / $statsMax * 100) }}%"></div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>


        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header fw-semibold">Névnapok</div>
                @if (empty($namedays))
                    <div class="card-body text-secondary">Nincs névnap adat.</div>
                @else
                    <ul class="list-group list-group-flush">
                        @foreach ($namedays as $day)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="{{ ! empty($day['main']) ? 'fw-semibold' : '' }}">{{ $day['hu'] ?? $day['iso'] ?? '' }}</span>
                                @if (! empty($day['main']))
                                    <span class="badge text-bg-primary">fő névnap</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if (! empty($forms))
                <div class="card">
                    <div class="card-header fw-semibold">Írásváltozatok</div>
                    <div class="card-body">
                        @foreach (['latin' => 'Latin', 'cyrillic' => 'Cirill', 'greek' => 'Görög'] as $key => $label)
                            @if (! empty($forms[$key]))
                                <div class="mb-2">
                                    <div class="small text-secondary">{{ $label }}</div>
                                    @foreach ((array) $forms[$key] as $form)
                                        <span class="badge text-bg-light border fs-6 fw-normal">{{ $form }}</span>
                                    @endforeach
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
