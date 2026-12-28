# Hướng Dẫn Cài Đặt & Sử Dụng Hệ Thống Vé Xe Khách Bến Xe Hòa Bình

Tài liệu này hướng dẫn chi tiết cách cài đặt môi trường, khởi chạy dự án và sử dụng các chức năng dành cho **Khách hàng**, **Nhân viên bán vé (Staff)** và **Quản trị viên (Admin)**.

---

## 1. Yêu cầu môi trường

- **PHP**: `>= 8.2` (bật các extension: `pdo_mysql` hoặc `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`)
- **Composer**: phiên bản mới nhất (`2.x`)
- **Node.js & npm**: Node.js `>= 18` (khuyên dùng `20.x` LTS)
- **Cơ sở dữ liệu**: MySQL / MariaDB (hoặc SQLite cho môi trường thử nghiệm nhanh)

---

## 2. Hướng dẫn cài đặt & khởi chạy

### Bước 1: Cài đặt thư viện PHP và Frontend
Mở terminal tại thư mục gốc dự án (`hoa-binh-bus-ticket`) và chạy lần lượt:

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

Mở tệp `.env` và kiểm tra các thông số chính:

```env
APP_NAME="Bến Xe Khách Hòa Bình"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

# Cấu hình Database (MySQL / XAMPP / Laragon)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hoa_binh_bus
DB_USERNAME=root
DB_PASSWORD=

# Hoặc dùng SQLite mặc định nếu không cài MySQL:
# DB_CONNECTION=sqlite
```

*(Nếu dùng thanh toán VNPay Sandbox hoặc gửi email xác minh OTP thật qua SMTP, cấu hình thêm các biến `VNPAY_*` và `MAIL_*` trong `.env`.)*

### Bước 3: Tạo khóa ứng dụng, bảng dữ liệu và dữ liệu mẫu

```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed
```

> Lệnh `php artisan db:seed` sẽ khởi tạo sẵn tài khoản mẫu, tuyến xe, phương tiện và lịch trình chuyến xe để bạn dùng thử ngay.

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

Sau khi chạy xong, truy cập trình duyệt tại địa chỉ:
- **Trang chủ**: `http://127.0.0.1:8000`
- **Cổng đăng nhập Khách hàng**: `http://127.0.0.1:8000/login`
- **Cổng đăng nhập Quản trị / Nhân viên**: `http://127.0.0.1:8000/admin/login`

### Bước 5: Chạy kiểm thử tự động (tùy chọn)
```bash
php artisan test
```

---

## 3. Tài khoản mẫu mặc định (từ `UserSeeder`)

| Vai trò | Cổng đăng nhập | Tài khoản | Mật khẩu |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (`admin`)** | `/admin/login` | Tên đăng nhập: `admin` | `1234` |
| **Nhân viên bán vé (`staff`)** | `/admin/login` | Tên đăng nhập: `staff` | `1234` |
| **Khách hàng (`customer`)** | `/login` | Email: `khachhang@gmail.com` hoặc SĐT: `0912345678` | `1234` |

> [!IMPORTANT]
> Khi đưa lên môi trường thật, hãy đổi mật khẩu mặc định của các tài khoản `admin` và `staff` ngay trong mục **Trang cá nhân** hoặc **Quản lý tài khoản**.

---

## 4. Hướng dẫn sử dụng theo từng vai trò

### 4.1. Dành cho Khách hàng

1. **Tìm kiếm chuyến xe & xem lịch trình**
   - Truy cập Trang chủ (`/`), chọn **Bến đi**, **Bến đến**, **Ngày khởi hành** và bấm **Tìm chuyến xe** (hoặc chọn nhanh từ mục **Các chuyến xe sắp khởi hành**).
   - Có thể tra cứu và xem trước sơ đồ ghế mà chưa cần đăng nhập; khi bấm đặt vé hệ thống sẽ yêu cầu đăng nhập bằng tài khoản khách hàng (`/login`).

2. **Đặt vé & thanh toán**
   - Tại trang chi tiết chuyến xe (`/chuyen-xe/{id}`), chọn các vị trí ghế còn trống (xem rõ ghế thường, ghế VIP, tầng 1 / tầng 2 đối với xe giường nằm & cabin).
   - Nhập họ tên, số điện thoại liên hệ và chọn **Thanh toán trực tuyến (VNPay Sandbox)** hoặc **Giữ chỗ thanh toán tại quầy** (giữ chỗ tối đa 2 giờ).
   - Sau khi đặt xong, hệ thống cấp mã đơn (`HB-...`) và mã QR soát vé.

3. **Quản lý vé cá nhân (`/ve-cua-toi`)**
   - Xem chi tiết vé, SĐT lơ xe, biển số xe, sửa thông tin hành khách (trước khi vé được sử dụng), hoặc bấm **Lộ trình** để xem bản đồ tuyến đường A ➔ B.
   - **Hủy vé trực tiếp**: Thực hiện được khi chuyến xe chưa xuất bến; ghế được giải phóng ngay.
   - **Yêu cầu hủy đơn (khi chuyến đã xuất bến / đã hoàn thành)**: Bấm **Yêu cầu hủy đơn**, chọn lý do có sẵn (hoặc nhập lý do khác) và chọn hình thức nhận hoàn tiền (**Tại quầy** hoặc **Chuyển khoản** kèm thông tin ngân hàng) để Admin xét duyệt.

4. **Thông báo & Theo dõi hành trình (`/thong-bao`)**
   - Biểu tượng **Chuông thông báo** trên góc phải hiển thị số lượng thông báo chưa đọc và danh sách thông báo có **chấm đỏ** phân biệt chưa đọc / đã đọc.
   - Bấm vào từng thông báo để đánh dấu đã đọc, xem nội dung chi tiết và bản đồ lộ trình trực quan (tự động ước tính tiến độ & vị trí xe theo thời gian thực khi chuyến đang chạy).

---

### 4.2. Dành cho Nhân viên bán vé (`staff`)

1. Đăng nhập qua đường dẫn riêng `/admin/login` bằng `username` và mật khẩu.
2. **Bán vé tại quầy (`/admin/ban-ve-quay`)**:
   - Lọc chuyến xe theo **Tuyến đường** và **Ngày đi**.
   - Chọn chuyến xe ở danh sách hàng trên cùng, sau đó thao tác song song trên 3 khung ngang hàng: **Chọn vị trí ghế ngồi**, **Thông tin khách hàng** (nhập họ tên, SĐT, chọn Tiền mặt / Chuyển khoản) và **Mini Map Lộ trình** bên phải.
   - Bấm **Kiểm tra thông tin** ➔ **Xác nhận bán vé** để xuất vé ngay.
3. **Quản lý vé (`/admin/tickets`) & In vé**: Tra cứu mã đơn/mã vé, cập nhật trạng thái vé và in phiếu vé cho khách.
4. **Quản lý chuyến xe (`/admin/trips`)**: Theo dõi lịch chạy theo từng nhóm chuyến và từng ngày, xem bản đồ lộ trình ở cột Mini Map bên phải.

---

### 4.3. Dành cho Quản trị viên (`admin`)

Admin có toàn bộ quyền của Nhân viên cùng các chức năng điều hành sau:

1. **Thống kê doanh thu (`/admin/dashboard`)**: Xem tổng doanh thu, số lượng vé, biểu đồ và tình hình vận hành.
2. **Quản lý tuyến đường (`/admin/routes`)**:
   - Thêm, sửa, xóa tuyến đường (chỉ gồm Điểm đầu A và Điểm cuối B).
   - Khi tạo hoặc đổi điểm đi/đến, hệ thống tự động lưu tọa độ lộ trình thực tế (`path_coordinates`) vào cơ sở dữ liệu và hiển thị trực tiếp trên **Mini Map Lộ trình** bên phải khi bấm chọn từng tuyến.
3. **Quản lý chuyến xe (`/admin/trips`)**: Tạo chuyến đơn lẻ hoặc tạo lịch lặp theo khoảng ngày, kiểm tra trùng xe tự động, ngừng chạy/hủy hàng loạt chuyến trống, xem Mini Map theo từng nhóm hoặc từng ngày chạy.
4. **Quản lý xe & ghế (`/admin/operators`)**: Quản lý biển số xe, loại xe (16, 29, 45 chỗ, Limousine, Giường nằm 40 chỗ, Cabin VIP), sơ đồ ghế và **SĐT lơ xe**.
5. **Xử lý Yêu cầu hủy đơn (`/admin/cancellation-requests`)**: Nhận thông báo khi có yêu cầu hủy từ khách hàng; xem lý do, thông tin hoàn tiền khách chọn để bấm **Chấp nhận hoàn tiền** (tại quầy hoặc chuyển khoản) hoặc **Từ chối**.
6. **Quản lý tài khoản (`/admin/employees`)**: Tạo mới, phân quyền (`admin` / `staff` / `customer`), khóa hoặc mở khóa tài khoản.
7. **Chuyển đổi không gian làm việc**:
   - Trong thanh menu bên trái có mục **Chuyển đổi** cho phép Admin chuyển nhanh giữa **Trang quản trị**, **Trang khách hàng** (sử dụng đầy đủ chức năng tìm chuyến, đặt vé, xem vé như khách hàng) và **Về trang chủ**.
