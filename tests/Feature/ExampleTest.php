<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_customer_home_requires_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_uses_the_customer_layout(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Masuk ke DanaCeria')
            ->assertSee('assets/customer.css')
            ->assertSee('autocomplete="current-password"', false);
    }
}
