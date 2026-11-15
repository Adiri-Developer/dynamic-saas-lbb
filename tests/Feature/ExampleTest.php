<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Root URL redirects unauthenticated users to the app login page.
     */
    public function test_the_application_root_redirects_to_app_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/app/login');
    }
}
