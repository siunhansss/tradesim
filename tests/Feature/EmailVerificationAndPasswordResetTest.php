<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Seeders\MarketSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Xác minh email, quên và đặt lại mật khẩu (UC03). */
class EmailVerificationAndPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MarketSettingSeeder::class);
    }

    public function test_registration_sends_verification_email(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Nguyễn Văn A', 'email' => 'a@example.com', 'password' => 'matkhau123', 'password_confirmation' => 'matkhau123',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'a@example.com')->sole();
        Notification::assertSentTo($user, VerifyEmailNotification::class);
        $this->assertFalse($user->hasVerifiedEmail());
    }

    public function test_signed_link_verifies_email(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.email_verified', 'user_id' => $user->id]);

        // Chữ ký sai bị từ chối.
        $other = User::factory()->unverified()->create();
        $this->actingAs($other)->get("/verify-email/{$other->id}/".sha1($other->email))->assertForbidden();
    }

    public function test_verification_is_enforced_only_when_enabled(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();

        config(['tradesim.require_email_verification' => true]);
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->get('/verify-email')->assertOk()->assertSee('Gửi lại email xác minh');
        // Hồ sơ vẫn mở để sửa email sai.
        $this->actingAs($user)->get('/profile')->assertOk();

        Notification::fake();
        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHas('success');
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }

    public function test_forgot_and_reset_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'b@example.com']);

        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => 'B@example.com'])->assertSessionHas('success');
        // Email không tồn tại nhận cùng thông báo, không lộ thông tin.
        $this->post('/forgot-password', ['email' => 'khong-co@example.com'])->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get("/reset-password/{$token}?email=b@example.com")->assertOk()->assertSee('Đặt lại mật khẩu');
        $this->post('/reset-password', [
            'token' => $token, 'email' => 'b@example.com', 'password' => 'matkhaumoi1', 'password_confirmation' => 'matkhaumoi1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('matkhaumoi1', $user->fresh()->password));

        $this->post('/reset-password', [
            'token' => 'sai', 'email' => 'b@example.com', 'password' => 'matkhaumoi2', 'password_confirmation' => 'matkhaumoi2',
        ])->assertSessionHasErrors('email');
    }

    public function test_changing_email_requires_new_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'moi@example.com'])->assertSessionHas('success');

        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmailNotification::class);
    }
}
