<?php

namespace Tests\Feature;

use Tests\TestCase;

class GuestAccessTest extends TestCase
{
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}
