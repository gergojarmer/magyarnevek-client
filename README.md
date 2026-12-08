# Magyar nevek – Laravel REST API kliens

Laravel alkalmazás a [Magyarnevek.hu – Magyar Keresztnevek Tára](https://magyarnevek.hu/api-dokumentacio) nyilvános API-jához.
Az alkalmazásnak nincs saját adatbázisa: minden adatot HTTP kéréssel kér le az API-tól.

## Funkciók

- **Listázás:** magyar keresztnevek táblázatban, lapozással (az API `nextPageToken` alapú lapozásával, előre és vissza).
- **Szűrés:** kezdőbetű, nem (férfi / női / uniszex), oldalankénti darabszám.
- **Keresés:** névrészletre a listában (kérésre a leírásokban is), illetve pontos névre a fejléc keresőjével.
- **Adatlap:** a név leírása (magyarul és angolul), névnapjai (fő névnap kiemelve), születési statisztikája évenként
  (1. és 2. utónévként), valamint latin, cirill és görög írásváltozatai.
- **Hibakezelés:** érthető magyar üzenet hibás kulcs (403), túl sok kérés (429) vagy kapcsolódási hiba esetén.
- **Gyorsítótár:** a válaszokat 10 percig tárolja, mert az API percenként legfeljebb 60 kérést enged.

## Használt API végpontok

| Végpont | Hol használjuk |
| --- | --- |
| `GET /api/v1/names` | névlista, szűrés, keresés, lapozás |
| `GET /api/v1/names/{name}` | az adatlap alapadatai és leírása |
| `GET /api/v1/namedays/{name}` | névnapok |
| `GET /api/v1/name-forms/{name}` | írásváltozatok |
| `GET /api/v1/stats?name=...` | statisztika |

Minden kérés az `x-client-id` és `x-api-key` fejléccel megy ki.

## Telepítés

Követelmények: PHP 8.2+, Composer.

```bash
git clone https://github.com/FELHASZNALONEV/magyarnevek-client.git
cd magyarnevek-client
composer install
copy .env.example .env        # Linux/macOS: cp .env.example .env
php artisan key:generate
```

Ezután a `.env` fájlban add meg az API hozzáférést:

```env
MAGYARNEVEK_CLIENT_ID=<ügyfél-azonosító>
MAGYARNEVEK_API_KEY=<API-kulcs>
```

Ha az API 403-as hibát ad, állítsd be a kulcshoz regisztrált domaint is, például `MAGYARNEVEK_ORIGIN=http://localhost:8000`.

Indítás:

```bash
php artisan serve
```

Az alkalmazás a http://127.0.0.1:8000 címen érhető el.

## Tesztek

```bash
php artisan test
```

A tesztek a `Http::fake()` segítségével előre megadott válaszokkal futnak, így nem hívják az igazi API-t.

## Fontosabb fájlok

| Fájl | Szerepe |
| --- | --- |
| `config/services.php` | az API címe, azonosítója és kulcsa (a `.env`-ből) |
| `app/Providers/AppServiceProvider.php` | `Http::magyarnevek()` – előre beállított HTTP kliens |
| `app/Services/MagyarNevekService.php` | az összes API-hívás, hibakezelés, gyorsítótár |
| `app/Exceptions/MagyarNevekException.php` | magyar nyelvű hibaüzenetek |
| `app/Http/Controllers/NameController.php` | lista, gyors keresés, adatlap |
| `routes/web.php` | útvonalak: `/nevek`, `/nevek/{name}`, `/kereses` |
| `resources/views/` | Blade nézetek (Bootstrap 5) |
| `tests/Feature/MagyarNevekTest.php` | automata tesztek |
