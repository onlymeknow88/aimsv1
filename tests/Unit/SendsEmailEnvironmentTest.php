<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Traits\SendsEmail;

class SendsEmailEnvironmentTest extends TestCase
{
    /**
     * Test 1: Di lingkungan non-production (local/testing), sendSimpleEmail melewati pengiriman nyata.
     */
    public function test_send_simple_email_skips_in_non_production(): void
    {
        $dummy = new class {
            use SendsEmail {
                sendSimpleEmail as public;
            }
        };

        // Pastikan bukan production dan flag dev email false
        $this->assertFalse(app()->environment('production'));

        $result = $dummy->sendSimpleEmail(
            'demo.user49@example.com',
            'Test Subject',
            '<p>Test Body</p>'
        );

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('skipped in non-production environment', $result['message']);
    }

    /**
     * Test 2: Jika penerima kosong, mengembalikan error validasi penerima.
     */
    public function test_send_simple_email_returns_error_for_empty_recipients(): void
    {
        $dummy = new class {
            use SendsEmail {
                sendSimpleEmail as public;
            }
        };

        $result = $dummy->sendSimpleEmail(
            [],
            'Test Subject',
            '<p>Test Body</p>'
        );

        $this->assertFalse($result['success']);
        $this->assertEquals('No valid recipients provided', $result['message']);
    }
}
