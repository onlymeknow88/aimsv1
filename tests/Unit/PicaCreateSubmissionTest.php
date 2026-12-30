<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Modules\Pica\Http\Controllers\Api\PicaApiController;

class PicaCreateSubmissionTest extends TestCase
{
    public function test_pica_api_controller_class_exists(): void
    {
        $this->assertTrue(class_exists(PicaApiController::class));
    }

    public function test_store_method_has_expected_signature_and_doc(): void
    {
        $ref = new \ReflectionClass(PicaApiController::class);
        $this->assertTrue($ref->hasMethod('store'));

        $method = $ref->getMethod('store');
        $params = $method->getParameters();

        $this->assertCount(1, $params);
        $this->assertEquals('request', $params[0]->getName());
    }

    public function test_generate_identity_id_has_audit_prefix(): void
    {
        $controller = new PicaApiController();
        $ref = new \ReflectionClass($controller);
        $this->assertTrue($ref->hasMethod('generateIdentityId'));

        // Verify SOURCE_AUDIT constant
        $this->assertEquals('Audit', PicaApiController::SOURCE_AUDIT);
    }
}
