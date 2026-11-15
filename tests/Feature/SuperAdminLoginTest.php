<?php

namespace Tests\Feature;

use App\Mail\AdminLoginOtpMail;
use App\Models\OtpVerification;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuperAdminLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    protected function createSuperAdmin(array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'name' => 'Super Admin',
            'email' => 'adminexample.test@gmail.com',
            'password' => Hash::make('adminpassword'),
            'status' => User::STATUS_ACTIVE,
        ], $attributes));

        $superAdminRole = Role::where('slug', 'super-admin')->firstOrFail();
        $adminRole = Role::where('slug', 'admin')->firstOrFail();

        $user->roles()->attach([$superAdminRole->id, $adminRole->id]);

        return $user;
    }

    public function test_super_admin_can_initiate_login_with_adminexample_test_gmail_com(): void
    {
        Mail::fake();

        $superAdmin = $this->createSuperAdmin();

        $response = $this->post('/login', [
            'email' => 'adminexample.test@gmail.com',
            'password' => 'adminpassword',
        ]);

        $response->assertRedirect(route('admin.login.otp'));
        $this->assertGuest();
        $this->assertEquals($superAdmin->id, session('admin_2fa.user_id'));

        Mail::assertSent(AdminLoginOtpMail::class, function ($mail) {
            return $mail->hasTo('adminexample.test@gmail.com') && strlen($mail->code) === 6;
        });
    }

    public function test_super_admin_can_complete_login_with_valid_otp_and_access_super_admin_dashboard(): void
    {
        Mail::fake();

        $superAdmin = $this->createSuperAdmin();

        $this->post('/login', [
            'email' => 'adminexample.test@gmail.com',
            'password' => 'adminpassword',
        ]);

        $otp = OtpVerification::where('email', 'adminexample.test@gmail.com')
            ->where('purpose', 'admin_login')
            ->where('is_verified', false)
            ->firstOrFail();

        $response = $this->post('/admin/login/verify-otp', [
            'otp_code' => $otp->otp_code,
        ]);

        $response->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($superAdmin);
        $this->assertNull(session('admin_2fa'));

        // Verify access to main Admin Overview dashboard
        $this->get('/admin')->assertOk();

        // Verify access to Super Admin exclusive routes
        $this->get('/admin/system/admins')->assertOk();
        $this->get('/admin/system/audit-log')->assertOk();
    }

    public function test_old_admin_example_test_email_fails_login(): void
    {
        Mail::fake();

        $this->createSuperAdmin();

        $response = $this->post('/login', [
            'email' => 'admin@example.test',
            'password' => 'adminpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull(session('admin_2fa'));
        Mail::assertNothingSent();
    }

    public function test_super_admin_login_rejects_wrong_password(): void
    {
        Mail::fake();

        $this->createSuperAdmin();

        $response = $this->post('/login', [
            'email' => 'adminexample.test@gmail.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNull(session('admin_2fa'));
        Mail::assertNothingSent();
    }

    public function test_database_seeder_creates_adminexample_test_gmail_com_with_super_admin_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'adminexample.test@gmail.com',
        ]);

        $user = User::where('email', 'adminexample.test@gmail.com')->firstOrFail();
        $this->assertTrue($user->hasRole('super-admin'));
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue(Hash::check('adminpassword', $user->password));

        $this->assertDatabaseMissing('users', [
            'email' => 'admin@example.test',
        ]);
    }
}

