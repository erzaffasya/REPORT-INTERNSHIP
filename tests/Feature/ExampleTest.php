<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Beranda hanya untuk pengguna login: tamu diarahkan ke halaman login.
     */
    public function test_guest_is_redirected_from_home_to_login()
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
