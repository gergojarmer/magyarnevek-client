<?php

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

class MagyarNevekException extends RuntimeException
{
    public static function fromResponse(Response $response): self
    {
        $status = $response->status();

        $message = match ($status) {
            401, 403 => 'Az API megtagadta a hozzáférést (HTTP '.$status.'). Ellenőrizd a .env fájlban '
                .'a MAGYARNEVEK_CLIENT_ID, MAGYARNEVEK_API_KEY és MAGYARNEVEK_ORIGIN értékét!',
            404 => 'A keresett adat nem található (HTTP 404).',
            429 => 'Túl sok kérés: az API percenként legfeljebb 60 kérést enged. Várj egy kicsit, és próbáld újra!',
            default => 'Hiba történt az API hívása közben (HTTP '.$status.').',
        };

        $apiMessage = $response->json('message') ?? $response->json('error');

        if (is_string($apiMessage) && $apiMessage !== '') {
            $message .= ' Az API üzenete: '.$apiMessage;
        }

        return new self($message, $status);
    }

    public static function connectionFailed(\Throwable $previous): self
    {
        return new self(
            'Nem sikerült kapcsolódni a Magyarnevek.hu API-hoz. Ellenőrizd az internetkapcsolatot, majd próbáld újra!',
            0,
            $previous
        );
    }
}
