<?php

namespace Tests\Feature\Auth;

use App\Models\Booking;
use App\Models\BusOperator;
use App\Models\Role;
use App\Models\Trip;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhanQuyenAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /**
     * Tình huống 1: Khách hàng đăng ký thành công và tự động có role customer.
     */
    public function test_customer_can_register_and_automatically_receives_customer_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Nguyễn Văn Khách',
            'email' => 'khach123@gmail.com',
            'phone' => '0988776655',
            'password' => '123456',
            'password_confirmation' => '123456',
        ]);

        $this->assertAuthenticated();
        $user = User::where('email', 'khach123@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isCustomer());
        $this->assertFalse($user->isAdmin());
        $this->assertFalse($user->isBusCompany());
        $this->assertNull($user->employee_type);
        $this->assertNull($user->bus_company_id);
    }

    /**
     * Tình huống 2: Khách hàng không thể tự đăng ký role admin hoặc bus_company.
     */
    public function test_customer_cannot_register_as_admin_or_bus_company_via_form(): void
    {
        $adminRoleId = Role::getIdByName(Role::ADMIN);

        $response = $this->post('/register', [
            'name' => 'Kẻ Tấn Công',
            'email' => 'hacker@gmail.com',
            'phone' => '0988776655',
            'password' => '123456',
            'password_confirmation' => '123456',
            'role' => 'admin',
            'role_id' => $adminRoleId,
            'employee_type' => 'manager',
            'bus_company_id' => 1,
        ]);

        $user = User::where('email', 'hacker@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isCustomer());
        $this->assertNotEquals($adminRoleId, $user->role_id);
        $this->assertNull($user->employee_type);
        $this->assertNull($user->bus_company_id);
    }

    /**
     * Tình huống 3: Admin tạo được tài khoản quản lý nhà xe.
     */
    public function test_admin_can_create_bus_company_manager(): void
    {
        $admin = User::factory()->admin()->create();
        $company = BusOperator::create([
            'name' => 'Nhà xe Hòa Bình VIP',
            'slug' => 'hoa-binh-vip',
            'phone' => '0912000111',
        ]);

        $response = $this->actingAs($admin)->post('/admin/employees/manager', [
            'name' => 'Trần Quản Lý',
            'email' => 'quanly.hbvip@gmail.com',
            'phone' => '0912333444',
            'bus_company_id' => $company->id,
        ]);

        $response->assertRedirect(route('admin.employees', ['bus_company_id' => $company->id]));
        $manager = User::where('email', 'quanly.hbvip@gmail.com')->first();
        $this->assertNotNull($manager);
        $this->assertTrue($manager->isCompanyManager());
        $this->assertEquals($company->id, $manager->bus_company_id);
        $this->assertEquals($admin->id, $manager->created_by);
    }

    /**
     * Tình huống 4: Quản lý tạo được tài khoản nhân viên bán vé (tự gán bus_company_id).
     */
    public function test_manager_can_create_ticket_staff(): void
    {
        $company = BusOperator::create([
            'name' => 'Sơn Hà Limousine',
            'slug' => 'son-ha-limo-test',
            'phone' => '0988111222',
        ]);
        $manager = User::factory()->companyManager($company->id)->create();

        $response = $this->actingAs($manager)->post('/admin/employees/staff', [
            'name' => 'Lê Bán Vé',
            'email' => 'staff.sonha@gmail.com',
            'phone' => '0944555666',
        ]);

        $response->assertRedirect(route('admin.employees', ['bus_company_id' => $company->id]));
        $staff = User::where('email', 'staff.sonha@gmail.com')->first();
        $this->assertNotNull($staff);
        $this->assertTrue($staff->isTicketStaff());
        $this->assertEquals($company->id, $staff->bus_company_id);
        $this->assertEquals($manager->id, $staff->created_by);
    }

    /**
     * Tình huống 5: Nhân viên không thể tự tạo tài khoản quản lý hoặc nhân viên khác.
     */
    public function test_ticket_staff_cannot_create_manager_or_staff(): void
    {
        $company = BusOperator::create([
            'name' => 'Sơn Hà Limousine',
            'slug' => 'son-ha-staff-test',
            'phone' => '0988111222',
        ]);
        $staff = User::factory()->ticketStaff($company->id)->create();

        // Thử tạo manager -> Bị chặn 403
        $resManager = $this->actingAs($staff)->post('/admin/employees/manager', [
            'name' => 'Fake Manager',
            'email' => 'fakemanager@gmail.com',
            'phone' => '0911222333',
            'bus_company_id' => $company->id,
        ]);
        $resManager->assertForbidden();

        // Thử tạo staff -> Bị chặn 403
        $resStaff = $this->actingAs($staff)->post('/admin/employees/staff', [
            'name' => 'Fake Staff',
            'email' => 'fakestaff@gmail.com',
            'phone' => '0911222333',
        ]);
        $resStaff->assertForbidden();
    }

    /**
     * Tình huống 6: Nhân viên không thể truy cập chức năng sửa/xóa chuyến xe.
     */
    public function test_ticket_staff_cannot_modify_or_create_trips(): void
    {
        $company = BusOperator::create([
            'name' => 'Sơn Hà Limousine',
            'slug' => 'son-ha-trips-test',
            'phone' => '0988111222',
        ]);
        $staff = User::factory()->ticketStaff($company->id)->create();

        // Gửi POST tạo trip -> Bị chặn bởi middleware role:admin,bus_company:manager
        $response = $this->actingAs($staff)->post('/admin/trips', [
            'bus_operator_id' => $company->id,
        ]);
        $response->assertForbidden();
    }

    /**
     * Tình huống 7: Nhân viên không thể quản lý phương tiện và nhân viên.
     */
    public function test_ticket_staff_cannot_manage_operators_or_employees(): void
    {
        $company = BusOperator::create([
            'name' => 'Sơn Hà Limousine',
            'slug' => 'son-ha-ops-test',
            'phone' => '0988111222',
        ]);
        $staff = User::factory()->ticketStaff($company->id)->create();

        // Vào trang quản lý nhà xe -> 403
        $resOps = $this->actingAs($staff)->get('/admin/operators');
        $resOps->assertForbidden();

        // Vào trang quản lý nhân viên -> 403
        $resEmp = $this->actingAs($staff)->get('/admin/employees');
        $resEmp->assertForbidden();
    }

    /**
     * Tình huống 8: Quản lý nhà xe không thể khóa tài khoản hoặc can thiệp nhà xe khác.
     */
    public function test_manager_cannot_manage_other_company_staff(): void
    {
        $company1 = BusOperator::create(['name' => 'Cty 1', 'slug' => 'cty-1', 'phone' => '0901']);
        $company2 = BusOperator::create(['name' => 'Cty 2', 'slug' => 'cty-2', 'phone' => '0902']);

        $manager1 = User::factory()->companyManager($company1->id)->create();
        $staff2 = User::factory()->ticketStaff($company2->id)->create();

        // Manager 1 cố khóa staff 2 -> Bị chặn 403
        $response = $this->actingAs($manager1)->post("/admin/employees/{$staff2->id}/toggle-active");
        $response->assertForbidden();
    }

    /**
     * Tình huống 9: Khách hàng không thể xem đơn đặt vé của người khác.
     */
    public function test_customer_cannot_view_other_customer_booking(): void
    {
        $company = BusOperator::create(['name' => 'Cty Vé', 'slug' => 'cty-ve', 'phone' => '0901']);
        $route = \App\Models\BusRoute::create(['origin' => 'Hòa Bình', 'destination' => 'Hà Nội']);
        $bus = \App\Models\Bus::create(['bus_operator_id' => $company->id, 'license_plate' => '28A-99999', 'bus_type' => 'limousine_9', 'bus_type_name' => 'Limo 9', 'total_seats' => 9]);
        $trip = Trip::create([
            'bus_operator_id' => $company->id,
            'route_id' => $route->id,
            'bus_id' => $bus->id,
            'departure_time' => now()->addDay(),
            'arrival_time' => now()->addDay()->addHours(2),
            'price' => 150000,
            'available_seats' => 9,
            'pickup_station' => 'Bến xe HB',
            'dropoff_station' => 'Bến xe Mỹ Đình',
        ]);

        $customer1 = User::factory()->create();
        $customer2 = User::factory()->create();

        $booking2 = Booking::create([
            'booking_code' => 'HB-TEST-002',
            'user_id' => $customer2->id,
            'trip_id' => $trip->id,
            'customer_name' => 'Khách 2',
            'customer_phone' => '0988',
            'seats' => '01',
            'total_price' => 100000,
        ]);

        $this->assertTrue($customer2->can('view', $booking2));
        $this->assertFalse($customer1->can('view', $booking2));
    }

    /**
     * Tình huống 10: Tài khoản bị khóa không thể đăng nhập.
     */
    public function test_deactivated_account_cannot_login(): void
    {
        $lockedUser = User::factory()->create([
            'email' => 'locked@gmail.com',
            'password' => Hash::make('123456'),
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'locked@gmail.com',
            'password' => '123456',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Tình huống 11: Database Seeder chạy thành công và không tạo dữ liệu trùng lặp.
     */
    public function test_database_seeder_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $usersCountAfterFirst = User::count();
        $rolesCountAfterFirst = Role::count();

        // Chạy lại lần 2
        $this->seed(DatabaseSeeder::class);
        $usersCountAfterSecond = User::count();
        $rolesCountAfterSecond = Role::count();

        $this->assertEquals($usersCountAfterFirst, $usersCountAfterSecond);
        $this->assertEquals($rolesCountAfterFirst, $rolesCountAfterSecond);
        $this->assertEquals(3, $rolesCountAfterSecond); // Đúng 3 role
    }
}
