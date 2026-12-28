# Hệ Thống Đặt Vé Xe Khách Bến Xe Hòa Bình

Tài liệu hướng dẫn cài đặt môi trường, khởi chạy dự án và sử dụng các chức năng dành cho **Khách hàng**, **Nhân viên bán vé (Staff)** và **Quản trị viên (Admin)**.

---

## 1. Công nghệ & Yêu cầu môi trường

- **Backend**: Laravel 12, PHP `>= 8.2` (bật các extension: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `curl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`)
- **Frontend**: Blade, Tailwind CSS, Alpine.js, Vite (`Node.js >= 18`)
- **Cơ sở dữ liệu**: PostgreSQL (`>= 16`, đã kiểm thử trên PostgreSQL 18)
- **Thanh toán**: VNPay Sandbox
- **Composer**: `2.x`

---

## 2. Hướng dẫn cài đặt & khởi chạy

### Bước 1: Cài đặt thư viện PHP và Frontend
Mở terminal tại thư mục gốc dự án (`hoa-binh-bus-ticket`) và chạy:

```bash
composer install
npm install
```

### Bước 2: Cấu hình tệp `.env`
Sao chép tệp cấu hình mẫu nếu chưa có `.env`:

```bash
copy .env.example .env
```
*(Trên Linux/macOS dùng `cp .env.example .env`)*

Mở tệp `.env` và cấu hình các thông số PostgreSQL, SMTP và VNPay Sandbox:

```env
APP_NAME="Bến Xe Khách Hòa Bình"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=hoa_binh_bus
DB_USERNAME=postgres
DB_PASSWORD=
```

*(Cấu hình thêm các biến `VNPAY_*` và `MAIL_*` trong `.env` để dùng thanh toán VNPay Sandbox và gửi mã OTP xác minh qua Email.)*

### Bước 3: Tạo khóa ứng dụng, bảng dữ liệu và dữ liệu mẫu

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed
```

### Bước 4: Biên dịch giao diện & khởi động hệ thống

- **Chạy chế độ sản xuất / demo ổn định**:
  ```bash
  npm run build
  php artisan serve
  ```
- **Hoặc chạy chế độ phát triển (tự động watch Vite + server)**:
  ```bash
  composer run dev
  ```

Truy cập trình duyệt tại:
- **Trang chủ**: `http://127.0.0.1:8000`
- **Cổng đăng nhập Khách hàng**: `http://127.0.0.1:8000/login`
- **Cổng đăng nhập Quản trị / Nhân viên**: `http://127.0.0.1:8000/admin/login`

### Bước 5: Chạy kiểm thử tự động
```bash
php artisan test tests/Feature/FeatureExpansionTest.php tests/Feature/SecurityAndBookingFlowTest.php tests/Feature/CriticalFlowsVerificationTest.php tests/Feature/AdminAndGovernanceFlowsTest.php tests/Feature/ExtendedEdgeCasesTest.php
```

---

## 3. Tài khoản mẫu mặc định

| Vai trò | Cổng đăng nhập | Tài khoản | Mật khẩu |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (`admin`)** | `/admin/login` | Tên đăng nhập: `admin` | `1234` |
| **Nhân viên bán vé (`staff`)** | `/admin/login` | Tên đăng nhập: `staff` | `1234` |
| **Khách hàng (`customer`)** | `/login` | Email: `khachhang@gmail.com` | `1234` |

> [!IMPORTANT]
> Khi đưa lên môi trường thật, hãy đổi mật khẩu mặc định của các tài khoản `admin` và `staff` ngay trong mục **Đổi mật khẩu** hoặc **Quản lý tài khoản nội bộ**.

---

## 4. Hướng dẫn sử dụng theo từng vai trò

### 4.1. Dành cho Khách hàng (`customer`)
1. **Tìm kiếm chuyến xe & xem lịch trình**: Tra cứu theo tuyến đường và ngày đi, xem trước sơ đồ ghế và bản đồ lộ trình; đăng nhập bằng Email và xác minh OTP (hiệu lực 3 phút) để đặt vé.
2. **Đặt vé & thanh toán**: Chọn ghế trực quan trên 5 mẫu xe (16, 29, 45 chỗ, Limousine 9 chỗ, Giường nằm 40 chỗ hiển thị 2 tầng song song), thanh toán qua **VNPay Sandbox** (giữ chỗ 15 phút) hoặc **Thanh toán tại quầy** (giữ chỗ 2 giờ).
3. **Quản lý vé cá nhân (`/ve-cua-toi`)**: Xem vé điện tử, bản đồ lộ trình, sửa thông tin hành khách trước giờ đi, tự hủy vé trước giờ xuất bến ít nhất 10 phút, hoặc gửi **Yêu cầu hủy đơn & hoàn tiền** khi sát giờ/sau khi xuất bến.
4. **Thông báo & Theo dõi hành trình (`/thong-bao`)**: Nhận thông báo nhắc giờ khởi hành, trạng thái chuyến xe và kết quả duyệt hoàn vé.

### 4.2. Dành cho Nhân viên bán vé (`staff`)
1. Đăng nhập qua `/admin/login` bằng `username` và mật khẩu.
2. **Bán vé tại quầy (`/admin/ban-ve-quay`)**: Chọn tuyến, ngày, ghế trống, nhập thông tin khách, chọn Tiền mặt / Chuyển khoản và xuất vé ngay.
3. **Quản lý vé (`/admin/tickets`) & In vé**: Tra cứu đơn/vé, cập nhật trạng thái (`pending`, `paid`, `used`, `completed`, `cancelled`), sửa thông tin hành khách cho đơn đặt tại quầy, in vé và theo dõi lịch sử in vé (người in, thời gian in, số lần in).
4. **Xem lịch trình, xe & tuyến đường**: Tra cứu danh sách chuyến xe, sơ đồ ghế và tuyến đường (chế độ chỉ xem).

### 4.3. Dành cho Quản trị viên (`admin`)
Admin có toàn bộ quyền của Nhân viên cùng các chức năng điều hành:
1. **Thống kê doanh thu (`/admin/dashboard`)**: Lọc theo Ngày / Tháng / Năm / Tùy chọn và theo tuyến đường; xem **Tổng doanh thu**, **Số vé đã thanh toán**, biểu đồ và bảng chi tiết.
2. **Quản lý tuyến đường (`/admin/routes`)**: Thêm, sửa, xóa tuyến đường kèm tự động lưu tọa độ lộ trình thực tế (`path_coordinates`) trên bản đồ.
3. **Quản lý chuyến xe (`/admin/trips`)**: Tạo chuyến đơn lẻ hoặc lịch lặp theo khoảng ngày, kiểm tra trùng lịch và tính liên tục bến đi/đến của phương tiện, ngừng chạy hàng loạt.
4. **Quản lý xe & ghế (`/admin/operators`)**: Quản lý phương tiện, SĐT lơ xe và đồng bộ sơ đồ ghế mẫu.
5. **Yêu cầu hủy đơn (`/admin/cancellation-requests`)**: Xét duyệt hoàn tiền (tại quầy / chuyển khoản) hoặc từ chối yêu cầu hủy của khách hàng.
6. **Quản lý tài khoản nội bộ (`/admin/employees`)**: Tạo mới, chỉnh sửa, phân quyền (`admin` / `staff`), khóa/mở khóa và đặt lại mật khẩu tài khoản nội bộ.
