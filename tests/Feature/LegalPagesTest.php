<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    public function test_public_privacy_policy_and_terms_pages_are_accessible_without_login(): void
    {
        $this->get(route('legal.privacy'))
            ->assertOk()
            ->assertSee('Kebijakan Privasi (Privacy Policy)')
            ->assertSee('https://www.googleapis.com/auth/drive.file');

        $this->get(route('legal.terms'))
            ->assertOk()
            ->assertSee('Ketentuan Layanan (Terms of Service)');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('legal.privacy'))
            ->assertSee(route('legal.terms'));
    }
}
