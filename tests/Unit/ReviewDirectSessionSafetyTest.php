<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Modules\FieldLeadership\Http\Controllers\FieldLeadershipWebController;
use Modules\Pica\Http\Controllers\PicaController;
use Tests\TestCase;

class ReviewDirectSessionSafetyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['session.driver' => 'array']);

        Schema::create('users', function ($t) {
            $t->string('id')->primary();
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('username')->nullable();
            $t->string('role')->nullable();
            $t->timestamp('deleted_at')->nullable();
        });
        Schema::create('field_leaderships', function ($t) {
            $t->string('id')->primary();
            $t->string('status')->nullable();
            $t->timestamps();
        });
        Schema::create('pica_documents', function ($t) {
            $t->string('id')->primary();
            $t->string('status')->nullable();
            $t->timestamps();
        });

        DB::table('users')->insert([
            ['id' => 'u-fadjri', 'name' => 'Fadjri', 'email' => 'demo.user2@example.com'],
            ['id' => 'u-mahyu', 'name' => 'Mahyudinor', 'email' => 'demo.user76@example.com'],
        ]);
        DB::table('field_leaderships')->insert([
            'id'     => 'fl-1',
            'status' => 'On Review PJA',
        ]);
        DB::table('pica_documents')->insert([
            'id'     => 'pica-1',
            'status' => 'On Review PJA',
        ]);
    }

    public function test_direct_review_action_routes_are_registered_without_auth_middleware(): void
    {
        $this->assertTrue(Route::has('fls.review-direct.pja'));
        $this->assertTrue(Route::has('fls.review-direct.crs'));
        $this->assertTrue(Route::has('pica.review-direct.approval'));

        $flPjaMiddleware = Route::getRoutes()->getByName('fls.review-direct.pja')->gatherMiddleware();
        $picaMiddleware  = Route::getRoutes()->getByName('pica.review-direct.approval')->gatherMiddleware();

        $this->assertNotContains('auth', $flPjaMiddleware);
        $this->assertNotContains('auth', $picaMiddleware);
    }

    public function test_fl_review_direct_never_persists_login_in_session_and_preserves_active_user(): void
    {
        $this->actingAs(User::find('u-fadjri'));

        $url = URL::temporarySignedRoute('fls.review-direct', now()->addHour(), [
            'id'    => 'fl-1',
            'email' => 'demo.user76@example.com',
        ]);

        $controller = new FieldLeadershipWebController();
        $controller->reviewDirect(Request::create($url), 'fl-1');

        $this->assertEquals('u-fadjri', Auth::id());

        Auth::logout();
        session()->flush();
        $controller->reviewDirect(Request::create($url), 'fl-1');

        $loginKeys = array_filter(array_keys(session()->all()), fn ($k) => str_starts_with($k, 'login_'));
        $this->assertEmpty($loginKeys, 'Guest review-direct tidak boleh menulis session login.');
    }

    public function test_pica_review_direct_never_persists_login_in_session_and_preserves_active_user(): void
    {
        $this->actingAs(User::find('u-fadjri'));

        $url = URL::temporarySignedRoute('pica.review-direct', now()->addHour(), [
            'id'    => 'pica-1',
            'email' => 'demo.user76@example.com',
        ]);

        $controller = new PicaController();
        $controller->reviewDirect(Request::create($url), 'pica-1');

        $this->assertEquals('u-fadjri', Auth::id());

        Auth::logout();
        session()->flush();
        $controller->reviewDirect(Request::create($url), 'pica-1');

        $loginKeys = array_filter(array_keys(session()->all()), fn ($k) => str_starts_with($k, 'login_'));
        $this->assertEmpty($loginKeys, 'Guest review-direct PICA tidak boleh menulis session login.');
    }
}
