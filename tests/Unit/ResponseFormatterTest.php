<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Helpers\ResponseFormatter;

class ResponseFormatterTest extends TestCase
{
    public function test_error_with_standard_arguments(): void
    {
        $response = ResponseFormatter::error('Pesan error valid', 422, ['field' => ['Wajib diisi']]);

        $this->assertEquals(422, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertEquals(422, $data['meta']['code']);
        $this->assertEquals('error', $data['meta']['status']);
        $this->assertEquals('Pesan error valid', $data['meta']['message']);
        $this->assertEquals(['field' => ['Wajib diisi']], $data['errors']);
    }

    public function test_error_with_swapped_arguments(): void
    {
        // When caller passes ($data, $message, $code)
        $resultData = ['success' => false, 'created' => 0];
        $response = ResponseFormatter::error($resultData, 'Pesan error dari result', 422);

        $this->assertEquals(422, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertEquals(422, $data['meta']['code']);
        $this->assertEquals('Pesan error dari result', $data['meta']['message']);
        $this->assertEquals($resultData, $data['errors']);
    }

    public function test_error_with_invalid_or_zero_status_code_falls_back_to_400(): void
    {
        // Prevents: The HTTP status code "0" is not valid
        $response = ResponseFormatter::error('Pesan error', 0);
        $this->assertEquals(400, $response->getStatusCode());

        $responseNegative = ResponseFormatter::error('Pesan error', -1);
        $this->assertEquals(400, $responseNegative->getStatusCode());

        $responseString = ResponseFormatter::error('Pesan error', 'invalid_code');
        $this->assertEquals(400, $responseString->getStatusCode());
    }
}
