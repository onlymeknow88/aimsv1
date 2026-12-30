<?php

namespace Tests\Unit;

use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapOspekApiController;
use Modules\FieldLeadership\Http\Controllers\Api\FieldLeadershipSapRealisasiApiController;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class FieldLeadershipSapOspekControllerCompatibilityTest extends TestCase
{
    /**
     * Pastikan class FieldLeadershipSapOspekApiController merupakan subclass dari FieldLeadershipSapRealisasiApiController.
     */
    public function test_ospek_controller_extends_realisasi_controller(): void
    {
        $this->assertTrue(
            is_subclass_of(FieldLeadershipSapOspekApiController::class, FieldLeadershipSapRealisasiApiController::class),
            'FieldLeadershipSapOspekApiController harus merupakan subclass dari FieldLeadershipSapRealisasiApiController'
        );
    }

    /**
     * Pastikan method matrix, update, dan bulkUpdate pada child controller kompatibel penuh dengan parent controller.
     */
    public function test_ospek_methods_are_fully_compatible_with_parent(): void
    {
        $childClass = new ReflectionClass(FieldLeadershipSapOspekApiController::class);
        $parentClass = new ReflectionClass(FieldLeadershipSapRealisasiApiController::class);

        $methodsToCheck = ['matrix', 'update', 'bulkUpdate'];

        foreach ($methodsToCheck as $methodName) {
            $this->assertTrue($childClass->hasMethod($methodName), "Child class harus memiliki method {$methodName}");
            $this->assertTrue($parentClass->hasMethod($methodName), "Parent class harus memiliki method {$methodName}");

            $childMethod = $childClass->getMethod($methodName);
            $parentMethod = $parentClass->getMethod($methodName);

            $childParams = $childMethod->getParameters();
            $parentParams = $parentMethod->getParameters();

            $this->assertCount(
                count($parentParams),
                $childParams,
                "Jumlah parameter method {$methodName} pada child harus sama dengan parent"
            );

            // Periksa parameter kedua ($program)
            $childProgramParam = $childParams[1];
            $parentProgramParam = $parentParams[1];

            $this->assertEquals(
                $parentProgramParam->allowsNull(),
                $childProgramParam->allowsNull(),
                "Parameter \$program pada {$methodName} harus memiliki kesesuaian nullability (nullable) dengan parent"
            );
        }
    }
}
