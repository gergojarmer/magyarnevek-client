<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A főoldal átirányít a névlistára.
     */
    public function test_home_page_redirects_to_the_name_list(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/nevek');
    }
}
