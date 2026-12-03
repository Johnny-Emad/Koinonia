<?php

namespace Tests\Feature\Localization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ArabicInterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_and_authentication_pages_render_in_arabic_rtl(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSeeText('كل تفاصيل الخدمة، واضحة وفي مكان واحد.');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSeeText('تسجيل الدخول')
            ->assertSeeText('البريد الإلكتروني')
            ->assertDontSeeText('Log in');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSeeText('طلب إنشاء حساب خادم')
            ->assertSeeText('تأكيد كلمة المرور');
    }

    public function test_login_validation_messages_are_localized_in_arabic(): void
    {
        $this->post(route('login'), [
            'email' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors([
            'email' => 'بيانات تسجيل الدخول غير صحيحة أو أن الحساب غير مفعّل.',
        ]);
    }

    public function test_required_login_fields_have_arabic_validation_messages(): void
    {
        $this->post(route('login'), [])
            ->assertSessionHasErrors([
                'email' => 'من فضلك أدخل البريد الإلكتروني.',
                'password' => 'من فضلك أدخل كلمة المرور.',
            ]);
    }

    public function test_admin_dashboard_uses_arabic_rtl_layout_and_labels(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create([
            'name' => 'Admin',
            'guard_name' => 'web',
        ]));

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSeeText('إجمالي المخدومين')
            ->assertSeeText('إدارة الخدام')
            ->assertDontSeeText('Manage users');
    }

    public function test_not_found_page_renders_in_arabic(): void
    {
        $this->get('/not-a-real-page')
            ->assertNotFound()
            ->assertSeeText('مش لاقيين الصفحة دي');
    }
}
