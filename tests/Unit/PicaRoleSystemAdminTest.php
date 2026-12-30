<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Modules\Pica\Http\Controllers\Api\PicaApiController;
use Modules\Pica\Entities\PicaDocument;

class PicaRoleSystemAdminTest extends TestCase
{
    private function invokeMethod($object, string $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);
        return $method->invokeArgs($object, $parameters);
    }

    public function test_system_admin_is_recognized_as_super_admin_with_full_access(): void
    {
        $controller = new PicaApiController();
        // User with regular role 'user' in users table, but has role 'system_admin' in aims_user_roles
        $dummyUser = (object) ['id' => 'user-1', 'role' => 'user'];
        $userRoles = ['system_admin'];

        $isSuper = $this->invokeMethod($controller, 'isUserSuperAdmin', [$dummyUser, $userRoles]);
        $this->assertTrue($isSuper, 'system_admin in userRoles must be recognized as isUserSuperAdmin');

        // system_admin with isSuper=true must have all permissions true (Full Access)
        $this->assertTrue($this->invokeMethod($controller, 'userHasPermission', [$dummyUser, 'can_view', $isSuper]));
        $this->assertTrue($this->invokeMethod($controller, 'userHasPermission', [$dummyUser, 'can_create', $isSuper]));
        $this->assertTrue($this->invokeMethod($controller, 'userHasPermission', [$dummyUser, 'can_edit', $isSuper]));
        $this->assertTrue($this->invokeMethod($controller, 'userHasPermission', [$dummyUser, 'can_delete', $isSuper]));
        $this->assertTrue($this->invokeMethod($controller, 'userHasPermission', [$dummyUser, 'can_approval', $isSuper]));

        $isCrs = $this->invokeMethod($controller, 'isUserCrsReviewer', [$dummyUser, $userRoles, $isSuper]);
        $this->assertTrue($isCrs, 'system_admin in userRoles must be recognized as isUserCrsReviewer');

        $canViewAll = $this->invokeMethod($controller, 'canUserViewAllPica', [$dummyUser, $userRoles, $isSuper]);
        $this->assertTrue($canViewAll, 'system_admin must be able to view all PICA documents');
    }

    public function test_pica_admin_distinction_and_permission_check(): void
    {
        $controller = new PicaApiController();
        $dummyPicaAdmin = (object) ['id' => 'user-pica-admin', 'role' => 'user'];
        $userRoles = ['pica_admin'];

        // pica_admin must NOT be super admin (not unrestricted full access)
        $isSuper = $this->invokeMethod($controller, 'isUserSuperAdmin', [$dummyPicaAdmin, $userRoles]);
        $this->assertFalse($isSuper, 'pica_admin must not be treated as super_admin/system_admin');

        // pica_admin IS module admin
        $isModuleAdmin = $this->invokeMethod($controller, 'isUserModuleAdmin', [$dummyPicaAdmin, $userRoles]);
        $this->assertTrue($isModuleAdmin, 'pica_admin must be recognized as isUserModuleAdmin');
    }

    public function test_system_admin_can_edit_document(): void
    {
        $controller = new PicaApiController();
        $dummyUser = (object) ['id' => 'user-1', 'role' => 'user'];
        $userRoles = ['system_admin'];
        $isSuper = true;
        $isModuleAdmin = false;
        $isCrs = true;

        $docOpen = new PicaDocument();
        $docOpen->status = 'Open';
        $docOpen->created_by = 'someone-else';

        $canEdit = $this->invokeMethod($controller, 'canUserEditDocument', [
            $docOpen, $dummyUser, $userRoles, $isSuper, $isModuleAdmin, $isCrs
        ]);
        $this->assertTrue($canEdit, 'system_admin must be able to edit Open document even if not the creator');

        $docReviewCrs = new PicaDocument();
        $docReviewCrs->status = 'On Review CRS';
        $canEditCrs = $this->invokeMethod($controller, 'canUserEditDocument', [
            $docReviewCrs, $dummyUser, $userRoles, $isSuper, $isModuleAdmin, $isCrs
        ]);
        $this->assertTrue($canEditCrs, 'system_admin must be able to edit On Review CRS document');
    }

    public function test_system_admin_permissions_in_append_permissions_to_doc(): void
    {
        $controller = new PicaApiController();
        $dummyUser = (object) ['id' => 'user-admin', 'role' => 'user'];
        $userRoles = ['system_admin'];
        $isSuper = true;
        $hasApprovalPerm = true;
        $userAmIds = ['am-1']; // User is also registered in area_managers

        // 1. Dokumen On Review PJA
        $docPja = new PicaDocument();
        $docPja->status = 'On Review PJA';
        $docPja->pja_id = 'different-pja';
        $docPja->created_by = 'someone-else';
        $docPja->setRelation('pja', null);
        $docPja->setRelation('createdBy', null);

        $resPja = $this->invokeMethod($controller, 'appendPermissionsToDoc', [
            $docPja, $dummyUser, $userRoles, $isSuper, $userAmIds, $hasApprovalPerm
        ]);
        $this->assertTrue($resPja->can_review_pja, 'system_admin must be able to review PJA');

        // 2. Dokumen On Review CRS
        $docCrs = new PicaDocument();
        $docCrs->status = 'On Review CRS';
        $docCrs->pja_id = 'different-pja';
        $docCrs->created_by = 'someone-else';
        $docCrs->setRelation('pja', null);
        $docCrs->setRelation('createdBy', null);

        $resCrs = $this->invokeMethod($controller, 'appendPermissionsToDoc', [
            $docCrs, $dummyUser, $userRoles, $isSuper, $userAmIds, $hasApprovalPerm
        ]);
        $this->assertTrue($resCrs->can_review_crs, 'system_admin must be able to review CRS');
        $this->assertTrue($resCrs->can_close, 'system_admin must be able to close On Review CRS document');

        // 3. Dokumen Open (Active PICA)
        $docOpen = new PicaDocument();
        $docOpen->status = 'Open';
        $docOpen->requested = 'Approved';
        $docOpen->pja_id = 'different-pja';
        $docOpen->created_by = 'someone-else';
        $docOpen->setRelation('pja', null);
        $docOpen->setRelation('createdBy', null);

        $resOpen = $this->invokeMethod($controller, 'appendPermissionsToDoc', [
            $docOpen, $dummyUser, $userRoles, $isSuper, $userAmIds, $hasApprovalPerm
        ]);
        $this->assertTrue($resOpen->can_close, 'system_admin must be able to close Open document');
        $this->assertTrue($resOpen->can_submit_corrective, 'system_admin must be able to submit corrective action');
    }

    public function test_pica_admin_permissions_in_append_permissions_to_doc(): void
    {
        $controller = new PicaApiController();
        $dummyUser = (object) ['id' => 'user-pica-admin', 'role' => 'user'];
        $userRoles = ['pica_admin'];
        $isSuper = false; // pica_admin is not super admin
        $userAmIds = [];

        $doc = new PicaDocument();
        $doc->status = 'On Review PJA';
        $doc->pja_id = 'different-pja';
        $doc->created_by = 'someone-else';
        $doc->setRelation('pja', null);
        $doc->setRelation('createdBy', null);

        // When pica_admin has NO approval permission:
        $resNoPerm = $this->invokeMethod($controller, 'appendPermissionsToDoc', [
            $doc, $dummyUser, $userRoles, $isSuper, $userAmIds, false
        ]);
        $this->assertFalse($resNoPerm->can_review_pja, 'pica_admin without approval permission cannot review PJA');

        // When pica_admin HAS approval permission:
        $resWithPerm = $this->invokeMethod($controller, 'appendPermissionsToDoc', [
            $doc, $dummyUser, $userRoles, $isSuper, $userAmIds, true
        ]);
        $this->assertTrue($resWithPerm->can_review_pja, 'pica_admin with approval permission can review PJA');
    }

    public function test_pica_admin_can_edit_document_respects_can_edit_permission(): void
    {
        $controller = new PicaApiController();
        $userRoles = ['pica_admin'];
        $isSuper = false;
        $isModuleAdmin = true;
        $isCrs = false;

        $docOpen = new PicaDocument();
        $docOpen->status = 'Open';
        $docOpen->created_by = 'someone-else';

        // User without can_edit permission
        $userNoEdit = (object) ['id' => 'admin-no-edit', 'role' => 'user', 'permissions' => ['can_edit' => false]];
        $canEditNo = $this->invokeMethod($controller, 'canUserEditDocument', [
            $docOpen, $userNoEdit, $userRoles, $isSuper, $isModuleAdmin, $isCrs
        ]);
        $this->assertFalse($canEditNo, 'pica_admin without can_edit permission cannot edit document');

        // User with can_edit permission
        $userWithEdit = (object) ['id' => 'admin-with-edit', 'role' => 'user', 'permissions' => ['can_edit' => true]];
        $canEditYes = $this->invokeMethod($controller, 'canUserEditDocument', [
            $docOpen, $userWithEdit, $userRoles, $isSuper, $isModuleAdmin, $isCrs
        ]);
        $this->assertTrue($canEditYes, 'pica_admin with can_edit permission can edit document');
    }
}
