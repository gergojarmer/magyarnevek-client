<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * A tesztek nem hívják az igazi API-t: a Http::fake() előre megadott válaszokat ad.
 * Futtatás: php artisan test
 */
class MagyarNevekTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.magyarnevek.base_url' => 'https://magyarnevek.hu/api/v1',
            'services.magyarnevek.client_id' => 'teszt-kliens',
            'services.magyarnevek.api_key' => 'teszt-kulcs',
            'services.magyarnevek.origin' => null,
        ]);

        // Ha egy kéréshez nincs hamis válasz, a teszt hibát dob (nem megy ki a netre).
        Http::preventStrayRequests();
    }

    public function test_name_list_shows_names_from_the_api(): void
    {
        Http::fake([
            'magyarnevek.hu/api/v1/names*' => Http::response([
                'data' => [
                    ['name' => 'Anna', 'sex' => 2, 'description' => 'Héber eredetű név.', 'certificate' => true],
                    ['name' => 'Attila', 'sex' => 1, 'description' => 'Gót eredetű név.', 'certificate' => true],
                ],
                'nextPageToken' => 'kovetkezo-oldal',
            ]),
        ]);

        $response = $this->get('/nevek');

        $response->assertOk()
            ->assertSee('Anna')
            ->assertSee('Attila')
            ->assertSee('Héber eredetű név.')
            ->assertSee('Következő');

        // A kérésben benne vannak az azonosító fejlécek.
        Http::assertSent(fn (Request $request) => $request->hasHeader('x-client-id', 'teszt-kliens')
            && $request->hasHeader('x-api-key', 'teszt-kulcs')
            && str_starts_with($request->url(), 'https://magyarnevek.hu/api/v1/names?'));
    }

    public function test_filters_are_sent_to_the_api(): void
    {
        Http::fake([
            'magyarnevek.hu/api/v1/names*' => Http::response(['data' => [], 'nextPageToken' => null]),
        ]);

        $this->get('/nevek?search=Ann&sex=2&firstLetter=A&limit=10')
            ->assertOk()
            ->assertSee('Nincs találat');

        Http::assertSent(fn (Request $request) => $request['search'] === 'Ann'
            && $request['sex'] === '2'
            && $request['firstLetter'] === 'A'
            && $request['limit'] === '10');
    }

    public function test_next_and_previous_page_links_use_page_tokens(): void
    {
        Http::fake([
            'magyarnevek.hu/api/v1/names*' => Http::response([
                'data' => [['name' => 'Béla', 'sex' => 1]],
                'nextPageToken' => 'harmadik',
            ]),
        ]);

        // A 2. oldalon vagyunk: az 1. oldal tokenje üres ('').
        $response = $this->get('/nevek?pageToken=masodik&history[]=');

        $response->assertOk()->assertSee('2. oldal');

        Http::assertSent(fn (Request $request) => $request['pageToken'] === 'masodik');

        $this->assertStringContainsString('pageToken=harmadik', $response->viewData('nextUrl'));
        $this->assertStringNotContainsString('pageToken', $response->viewData('prevUrl'));
    }

    public function test_name_page_shows_description_namedays_and_statistics(): void
    {
        Http::fake([
            'magyarnevek.hu/api/v1/names/Anna*' => Http::response([
                'name' => 'Anna',
                'sex' => 2,
                'description' => 'Héber eredetű, jelentése: kegyelem.',
                'descriptionEnglish' => 'Of Hebrew origin.',
                'phonetic' => 'an-na',
                'certificate' => true,
            ]),
            'magyarnevek.hu/api/v1/namedays/Anna' => Http::response([
                'name' => 'Anna',
                'dates' => [
                    ['hu' => 'július 26.', 'en' => 'July 26', 'iso' => '07-26', 'main' => true],
                    ['hu' => 'február 1.', 'en' => 'February 1', 'iso' => '02-01', 'main' => false],
                ],
            ]),
            'magyarnevek.hu/api/v1/name-forms/Anna' => Http::response([
                'baseName' => 'Anna',
                'forms' => ['latin' => ['Anna'], 'cyrillic' => ['Анна'], 'greek' => []],
            ]),
            'magyarnevek.hu/api/v1/stats*' => Http::response([
                'data' => [
                    ['name' => 'Anna', 'year' => '2023', 'first' => 1234, 'middle' => 567, 'sex' => 2],
                    ['name' => 'Anna', 'year' => '2022', 'first' => 1100, 'middle' => 500, 'sex' => 2],
                ],
            ]),
        ]);

        $response = $this->get('/nevek/Anna');

        $response->assertOk()
            ->assertSee('Héber eredetű, jelentése: kegyelem.')
            ->assertSee('Of Hebrew origin.')
            ->assertSee('július 26.')
            ->assertSee('fő névnap')
            ->assertSee('Анна')
            ->assertSee('2023')
            ->assertSee('1 234')
            ->assertSeeInOrder(['február 1.', 'július 26.'])  // névnapok dátum szerint
            ->assertSeeInOrder(['2022', '2023']);             // statisztika év szerint
    }

    public function test_name_page_works_without_namedays_and_statistics(): void
    {
        Http::fake([
            // Az ékezetes név URL-kódolva megy ki: Zengő → Zeng%C5%91
            'magyarnevek.hu/api/v1/names/'.rawurlencode('Zengő').'*' => Http::response(['name' => 'Zengő', 'sex' => 1]),
            '*' => Http::response(['message' => 'Not found'], 404),
        ]);

        $this->get('/nevek/'.rawurlencode('Zengő'))
            ->assertOk()
            ->assertSee('Zengő')
            ->assertSee('Nincs névnap adat.')
            ->assertSee('nincs statisztikai adat');
    }

    public function test_origin_header_is_sent_when_configured(): void
    {
        config(['services.magyarnevek.origin' => 'http://localhost:8000']);

        Http::fake([
            'magyarnevek.hu/api/v1/names*' => Http::response(['data' => []]),
        ]);

        $this->get('/nevek')->assertOk();

        Http::assertSent(fn (Request $request) => $request->hasHeader('Origin', 'http://localhost:8000'));
    }

    public function test_unknown_name_redirects_to_the_list_with_search(): void
    {
        Http::fake([
            'magyarnevek.hu/api/v1/names/*' => Http::response(['message' => 'Not found'], 404),
        ]);

        $this->get('/nevek/Xyzabc')
            ->assertRedirect(route('names.index', ['search' => 'Xyzabc']))
            ->assertSessionHas('warning');
    }

    public function test_quick_search_normalizes_the_name(): void
    {
        $this->get('/kereses?nev='.urlencode('  ágnes '))
            ->assertRedirect(route('names.show', ['name' => 'Ágnes']));
    }

    public function test_api_errors_are_shown_as_friendly_messages(): void
    {
        Http::fake([
            'magyarnevek.hu/api/v1/names*' => Http::response(['message' => 'Too Many Requests'], 429),
        ]);

        $this->get('/nevek')
            ->assertOk()
            ->assertSee('Túl sok kérés');
    }

    public function test_forbidden_error_explains_what_to_check(): void
    {
        Http::fake([
            'magyarnevek.hu/api/v1/names*' => Http::response(['message' => 'Forbidden'], 403),
        ]);

        $this->get('/nevek')
            ->assertOk()
            ->assertSee('MAGYARNEVEK_API_KEY');
    }
}
