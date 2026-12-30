<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Modules\Pica\Http\Controllers\Api\PicaApiController;

class PicaDepartmentScopeTest extends TestCase
{
    private function callCanUserViewAllPica($controller, $user, array $roles, bool $isSuper): bool
    {
        $ref = new \ReflectionClass($controller);
        $method = $ref->getMethod('canUserViewAllPica');
        return $method->invoke($controller, $user, $roles, $isSuper);
    }

    public function test_global_roles_can_view_all_pica(): void
    {
        $controller = new PicaApiController();
        $dummyUser = (object) ['id' => 1, 'role' => 'user'];

        // crs_ohs_reviewer can view all
        $this->assertTrue(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['crs_ohs_reviewer'], false)
        );

        // system_admin can view all
        $this->assertTrue(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['system_admin'], false)
        );

        // mi_reviewer can view all
        $this->assertTrue(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['mi_reviewer'], false)
        );

        // env_reviewer can view all
        $this->assertTrue(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['env_reviewer'], false)
        );

        // pica_crs_reviewer can view all
        $this->assertTrue(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['pica_crs_reviewer'], false)
        );

        // super_admin can view all
        $this->assertTrue(
            $this->callCanUserViewAllPica($controller, $dummyUser, [], true)
        );

        // pica_admin can view all
        $this->assertTrue(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['pica_admin'], false)
        );

        // user with multiple roles including one global reviewer can view all
        $this->assertTrue(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['pica_pengawas', 'crs_ohs_reviewer'], false)
        );
    }

    public function test_department_scoped_roles_cannot_view_all_pica(): void
    {
        $controller = new PicaApiController();
        $dummyUser = (object) ['id' => 2, 'role' => 'user'];

        // pica_pengawas cannot view all (scoped to their department)
        $this->assertFalse(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['pica_pengawas'], false)
        );

        // pica_maker cannot view all
        $this->assertFalse(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['pica_maker'], false)
        );

        // pica_viewer cannot view all
        $this->assertFalse(
            $this->callCanUserViewAllPica($controller, $dummyUser, ['pica_viewer'], false)
        );

        // user without roles cannot view all
        $this->assertFalse(
            $this->callCanUserViewAllPica($controller, $dummyUser, [], false)
        );
    }
}
