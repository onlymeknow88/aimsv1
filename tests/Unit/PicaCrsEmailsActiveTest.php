<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Pica\Http\Controllers\Api\PicaApiController;
use Tests\TestCase;

class PicaCrsEmailsActiveTest extends TestCase
{
    public function test_get_pica_crs_emails_only_returns_active_non_deleted_users(): void
    {
        Schema::create('users', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->string('email')->nullable();
            $t->integer('is_active')->default(1);
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('aims_modules', function ($t) {
            $t->increments('id');
            $t->string('slug');
        });
        Schema::create('aims_roles', function ($t) {
            $t->increments('id');
            $t->integer('module_id');
            $t->string('slug');
        });
        Schema::create('aims_user_roles', function ($t) {
            $t->string('user_id');
            $t->integer('role_id');
        });

        $modId  = DB::table('aims_modules')->insertGetId(['slug' => 'pica']);
        $roleId = DB::table('aims_roles')->insertGetId(['module_id' => $modId, 'slug' => 'crs_ohs_reviewer']);

        DB::table('users')->insert([
            ['id' => 'u-active', 'name' => 'Active', 'email' => 'demo.user62@example.com', 'is_active' => 1, 'deleted_at' => null],
            ['id' => 'u-inactive', 'name' => 'Inactive', 'email' => 'demo.user58@example.com', 'is_active' => 0, 'deleted_at' => null],
            ['id' => 'u-deleted', 'name' => 'Deleted', 'email' => 'demo.user63@example.com', 'is_active' => 1, 'deleted_at' => now()],
        ]);
        DB::table('aims_user_roles')->insert([
            ['user_id' => 'u-active', 'role_id' => $roleId],
            ['user_id' => 'u-inactive', 'role_id' => $roleId],
            ['user_id' => 'u-deleted', 'role_id' => $roleId],
        ]);

        $controller = new PicaApiController();
        $emails = $controller->getPicaCrsEmails();

        $this->assertEquals(['demo.user62@example.com'], $emails);
    }
}
