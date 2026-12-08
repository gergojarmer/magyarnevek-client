<?php

namespace App\Http\Controllers;

use App\Exceptions\MagyarNevekException;
use App\Services\MagyarNevekService;
use Illuminate\Http\Request;

class NameController extends Controller
{
    private const LETTERS = [
        'A', 'Á', 'B', 'C', 'D', 'E', 'É', 'F', 'G', 'H', 'I', 'Í', 'J', 'K', 'L', 'M', 'N',
        'O', 'Ó', 'Ö', 'Ő', 'P', 'R', 'S', 'T', 'U', 'Ú', 'Ü', 'Ű', 'V', 'X', 'Z',
    ];

    public function __construct(private MagyarNevekService $api)
    {
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:50'],
            'searchIn' => ['nullable', 'in:name,all'],
            'firstLetter' => ['nullable', 'string', 'max:2'],
            'sex' => ['nullable', 'in:1,2,3'],
            'limit' => ['nullable', 'integer', 'in:10,20'],
            'pageToken' => ['nullable', 'string', 'max:1000'],
            'history' => ['nullable', 'array', 'max:200'],
            'history.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $filters = array_filter([
            'search' => $validated['search'] ?? null,
            'searchIn' => $validated['searchIn'] ?? null,
            'firstLetter' => $validated['firstLetter'] ?? null,
            'sex' => $validated['sex'] ?? null,
            'limit' => $validated['limit'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');

        $pageToken = $validated['pageToken'] ?? null;
        $history = array_map('strval', $validated['history'] ?? []);

        $names = [];
        $nextPageToken = null;
        $apiError = null;

        try {
            $result = $this->api->names($filters + ['pageToken' => $pageToken]);
            $names = $result['data'];
            $nextPageToken = $result['nextPageToken'];
        } catch (MagyarNevekException $e) {
            $apiError = $e->getMessage();
        }

        $nextUrl = $nextPageToken
            ? route('names.index', $filters + [
                'pageToken' => $nextPageToken,
                'history' => [...$history, $pageToken ?? ''],
            ])
            : null;

        $prevUrl = null;
        if ($history !== []) {
            $prevToken = end($history);
            $prevUrl = route('names.index', $filters + array_filter([
                'pageToken' => $prevToken !== '' ? $prevToken : null,
                'history' => array_slice($history, 0, -1),
            ]));
        }

        return view('names.index', [
            'names' => $names,
            'filters' => $filters,
            'letters' => self::LETTERS,
            'page' => count($history) + 1,
            'nextUrl' => $nextUrl,
            'prevUrl' => $prevUrl,
            'apiError' => $apiError,
        ]);
    }

    public function lookup(Request $request)
    {
        $validated = $request->validate([
            'nev' => ['required', 'string', 'max:50'],
        ]);

        $name = mb_convert_case(trim($validated['nev']), MB_CASE_TITLE, 'UTF-8');

        return redirect()->route('names.show', ['name' => $name]);
    }

    public function show(string $name)
    {
        try {
            $details = $this->api->name($name);
        } catch (MagyarNevekException $e) {
            return redirect()->route('names.index')->with('error', $e->getMessage());
        }

        if ($details === null) {
            return redirect()
                ->route('names.index', ['search' => $name])
                ->with('warning', "A(z) „{$name}” név nem található, ezért hasonló neveket keresünk.");
        }

        $realName = $details['name'] ?? $name;
        $errors = [];

        $namedays = $this->load(fn () => $this->api->namedays($realName), 'névnapok', $errors);
        $forms = $this->load(fn () => $this->api->nameForms($realName), 'írásváltozatok', $errors);
        $stats = $this->load(fn () => $this->api->stats($realName), 'statisztika', $errors);

        $firstCounts = array_map(fn ($row) => (int) ($row['first'] ?? 0), $stats);

        return view('names.show', [
            'details' => $details,
            'namedays' => $namedays,
            'forms' => $forms,
            'stats' => $stats,
            'statsMax' => max([1, ...$firstCounts]),
            'statsTotal' => array_sum($firstCounts),
            'partialErrors' => $errors,
        ]);
    }

    private function load(callable $loader, string $label, array &$errors): array
    {
        try {
            return $loader();
        } catch (MagyarNevekException $e) {
            $errors[] = "A(z) {$label} betöltése nem sikerült: ".$e->getMessage();

            return [];
        }
    }
}
