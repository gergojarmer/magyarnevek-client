@extends('layouts.app')

@section('title', 'Nevek listája')

@section('content')
    <h1 class="h3 mb-3">Magyar keresztnevek</h1>

    <form method="GET" action="{{ route('names.index') }}" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="search" class="form-label">Keresés</label>
                <input type="search" id="search" name="search" class="form-control"
                       placeholder="pl. Ann" value="{{ $filters['search'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <label for="sex" class="form-label">Nem</label>
                <select id="sex" name="sex" class="form-select">
                    <option value="">Mind</option>
                    <option value="1" @selected(($filters['sex'] ?? '') == '1')>Férfi</option>
                    <option value="2" @selected(($filters['sex'] ?? '') == '2')>Női</option>
                    <option value="3" @selected(($filters['sex'] ?? '') == '3')>Uniszex</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="limit" class="form-label">Oldalanként</label>
                <select id="limit" name="limit" class="form-select">
                    <option value="20" @selected(($filters['limit'] ?? 20) == 20)>20</option>
                    <option value="10" @selected(($filters['limit'] ?? 20) == 10)>10</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Szűrés</button>
                <a href="{{ route('names.index') }}" class="btn btn-outline-secondary">Szűrők törlése</a>
            </div>
        </div>
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" id="searchIn" name="searchIn" value="all"
                   @checked(($filters['searchIn'] ?? '') === 'all')>
            <label class="form-check-label" for="searchIn">A leírásban is keressen</label>
        </div>
        @isset($filters['firstLetter'])
            <input type="hidden" name="firstLetter" value="{{ $filters['firstLetter'] }}">
        @endisset
    </form>

    <div class="letter-bar d-flex flex-wrap gap-1 mb-3">
        <a href="{{ route('names.index', \Illuminate\Support\Arr::except($filters, 'firstLetter')) }}"
           class="btn btn-sm {{ empty($filters['firstLetter']) ? 'btn-dark' : 'btn-outline-dark' }}">Mind</a>
        @foreach ($letters as $letter)
            <a href="{{ route('names.index', array_merge($filters, ['firstLetter' => $letter])) }}"
               class="btn btn-sm {{ ($filters['firstLetter'] ?? '') === $letter ? 'btn-dark' : 'btn-outline-dark' }}">{{ $letter }}</a>
        @endforeach
    </div>

    @if ($apiError)
        <div class="alert alert-danger">{{ $apiError }}</div>
    @elseif (empty($names))
        <div class="alert alert-info">Nincs találat a megadott feltételekkel.</div>
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Név</th>
                        <th>Nem</th>
                        <th>Leírás</th>
                        <th class="text-center">Anyakönyvezhető</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($names as $item)
                        <tr>
                            <td class="fw-semibold">
                                <a href="{{ route('names.show', ['name' => $item['name']]) }}">{{ $item['name'] }}</a>
                            </td>
                            <td>@include('partials.sex-badge', ['sex' => $item['sex'] ?? null])</td>
                            <td class="text-secondary small">{{ \Illuminate\Support\Str::limit($item['description'] ?? '', 140) }}</td>
                            <td class="text-center">
                                @if (isset($item['certificate']))
                                    {{ $item['certificate'] ? '✔' : '–' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <nav class="d-flex justify-content-between align-items-center mt-3" aria-label="Lapozás">
            @if ($prevUrl)
                <a href="{{ $prevUrl }}" class="btn btn-outline-primary">&larr; Előző</a>
            @else
                <span class="btn btn-outline-secondary disabled">&larr; Előző</span>
            @endif

            <span class="text-secondary">{{ $page }}. oldal</span>

            @if ($nextUrl)
                <a href="{{ $nextUrl }}" class="btn btn-outline-primary">Következő &rarr;</a>
            @else
                <span class="btn btn-outline-secondary disabled">Következő &rarr;</span>
            @endif
        </nav>
    @endif
@endsection
