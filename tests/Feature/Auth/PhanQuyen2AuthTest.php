<?php

namespace Tests\Feature\Auth;

use App\Models\BusOperator;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhanQuyen2AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /**
     * 1. Trang đăng nhập Admin hiển thị thành công.
     */
    public function test_admin_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/admin/login');
        $response->assertStatus(200);
        $response->assertSee('BẾN XE HÒA BÌNH');
        $response->assertSee('Tên đăng nhập');
    }

    /**
     * 2. Admin đăng nhập thành công bằng username và mật khẩu -> vào admin.dashboard.
     */
    public function test_admin_can_authenticate_via_admin_portal_using_username(): void
    {
        $admin = User::factory()->admin('admin_master')->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/admin/login', [
            'username' => 'admin_master',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($admin);
        $response->assertRedirect(route('admin.dashboard'));
    }

    /**
     * 3. Tài khoản không phải Admin (Khách hàng) không được phép đăng nhập cổng Admin.
     */
    public function test_customer_cannot_authenticate_at_admin_portal(): void
    {
        $customer = User::factory()->create([
            'username' => 'customer_guest',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/admin/login', [
            'username' => 'customer_guest',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('username');
    }

    /**
     * 4. Trang đăng nhập Đối tác Nhà xe hiển thị thành công.
     */
    public function test_company_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/nhaxe/login');
        $response->assertStatus(200);
        $response->assertSee('CỔNG ĐỐI TÁC NHÀ XE');
        $response->assertSee('Tên đăng nhập nội bộ');
    }

    /**
     * 5. Quản lý nhà xe đăng nhập bằng username -> chuyển tới admin.dashboard.
     */
    public function test_company_manager_can_authenticate_using_username_and_redirects_to_dashboard(): void
    {
        $company = BusOperator::create(['name' => 'Sơn Hà VIP', 'slug' => 'son-ha-vip', 'phone' => '0912']);
        $manager = User::factory()->companyManager($company->id, 'quanly_vip')->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/nhaxe/login', [
            'username' => 'quanly_vip',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($manager);
        $response->assertRedirect(route('admin.dashboard'));
    }

    /**
     * 6. Nhân viên bán vé đăng nhập bằng username -> chuyển tới admin.bookings.
     */
    public function test_ticket_staff_can_authenticate_using_username_and_redirects_to_bookings(): void
    {
        $company = BusOperator::create(['name' => 'Sơn Hà VIP', 'slug' => 'son-ha-vip-2', 'phone' => '0912']);
        $staff = User::factory()->ticketStaff($company->id, 'banve_vip')->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/nhaxe/login', [
            'username' => 'banve_vip',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($staff);
        $response->assertRedirect(route('admin.bookings'));
    }

    /**
     * 7. Khách hàng không được phép đăng nhập cổng Nhà xe.
     */
    public function test_customer_cannot_authenticate_at_company_portal(): void
    {
        $customer = User::factory()->create([
            'username' => 'cust_trying_company',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/nhaxe/login', [
            'username' => 'cust_trying_company',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('username');
    }

    /**
     * 8. Khách hàng đăng nhập bằng Email và Mật khẩu tại cổng /login.
     */
    public function test_customer_can_authenticate_at_customer_portal_using_email(): void
    {
        $customer = User::factory()->create([
            'email' => 'hanhkhach@gmail.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'hanhkhach@gmail.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($customer);
        $response->assertRedirect(route('booking.my'));
    }

    /**
     * 9. Tài khoản nội bộ (Admin) không thể đăng nhập tại cổng Khách hàng.
     */
    public function test_admin_cannot_authenticate_at_customer_portal(): void
    {
        $admin = User::factory()->admin('admin_master_2')->create([
            'email' => 'admin_test@gmail.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin_test@gmail.com',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * 10. Admin tạo được Quản lý nhà xe kèm username tùy chỉnh.
     */
    public function test_admin_can_create_manager_with_custom_username(): void
    {
        $admin = User::factory()->admin('admin_root')->create();
        $company = BusOperator::create(['name' => 'Nhà xe Mai Châu', 'slug' => 'mai-chau', 'phone' => '0988']);

        $response = $this->actingAs($admin)->post('/admin/employees/manager', [
            'name' => 'Trần Văn Quản Lý',
            'username' => 'manager_maichau',
            'email' => 'ql.maichau@gmail.com',
            'phone' => '0988112233',
            'password' => '123456',
            'bus_company_id' => $company->id,
        ]);

        $response->assertRedirect(route('admin.employees', ['bus_company_id' => $company->id]));
        $manager = User::where('email', 'ql.maichau@gmail.com')->first();
        $this->assertNotNull($manager);
        $this->assertEquals('manager_maichau', $manager->username);
        $this->assertTrue($manager->isCompanyManager());
    }

    /**
     * 11. Quản lý tạo được Nhân viên bán vé kèm username tùy chỉnh.
     */
    public function test_manager_can_create_ticket_staff_with_custom_username(): void
    {
        $company = BusOperator::create(['name' => 'Nhà xe Hải An', 'slug' => 'hai-an', 'phone' => '0977']);
        $manager = User::factory()->companyManager($company->id, 'ql_haian')->create();

        $response = $this->actingAs($manager)->post('/admin/employees/staff', [
            'name' => 'Nguyễn Bán Vé',
            'username' => 'staff_haian_01',
            'email' => 'nv.haian@gmail.com',
            'phone' => '0977445566',
            'password' => '123456',
        ]);

        $response->assertRedirect(route('admin.employees', ['bus_company_id' => $company->id]));
        $staff = User::where('email', 'nv.haian@gmail.com')->first();
        $this->assertNotNull($staff);
        $this->assertEquals('staff_haian_01', $staff->username);
        $this->assertTrue($staff->isTicketStaff());
    }

    /**
     * 12. Đăng xuất chuyển hướng về đúng cổng đăng nhập ban đầu.
     */
    public function test_logout_redirects_to_appropriate_portal(): void
    {
        // Admin logout -> /admin/login
        $admin = User::factory()->admin('admin_logout_test')->create();
        $resAdmin = $this->actingAs($admin)->post('/logout');
        $resAdmin->assertRedirect(route('admin.login'));

        // Staff logout -> /nhaxe/login
        $company = BusOperator::create(['name' => 'Test Op', 'slug' => 'test-op', 'phone' => '0911']);
        $staff = User::factory()->ticketStaff($company->id, 'staff_logout_test')->create();
        $resStaff = $this->actingAs($staff)->post('/logout');
        $resStaff->assertRedirect(route('nhaxe.login'));

        // Customer logout -> /login
        $customer = User::factory()->create();
        $resCustomer = $this->actingAs($customer)->post('/logout');
        $resCustomer->assertRedirect(route('login'));
    }
}

