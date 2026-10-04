<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The home page sends visitors to the public journals list.
     */
    public function test_the_home_page_redirects_to_the_public_journals(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('public.journals.index'));
    }
}
