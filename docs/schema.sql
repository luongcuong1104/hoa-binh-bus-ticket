-- 1. Bảng users (Người dùng)
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(15) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'staff', 'admin')),
    status SMALLINT NOT NULL DEFAULT 1 CHECK (status IN (0, 1))
);

-- 2. Bảng routes (Tuyến đường)
CREATE TABLE routes (
    id SERIAL PRIMARY KEY,
    origin VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    distance_km INTEGER NOT NULL CHECK (distance_km > 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    base_price NUMERIC(12, 2) NOT NULL CHECK (base_price >= 0),
    status SMALLINT NOT NULL DEFAULT 1 CHECK (status IN (0, 1))
);

-- 3. Bảng vehicles (Phương tiện xe khách)
CREATE TABLE vehicles (
    id SERIAL PRIMARY KEY,
    license_plate VARCHAR(20) UNIQUE NOT NULL,
    vehicle_type VARCHAR(50) NOT NULL,
    total_seats INTEGER NOT NULL CHECK (total_seats > 0),
    floors SMALLINT NOT NULL DEFAULT 1 CHECK (floors IN (1, 2)),
    status SMALLINT NOT NULL DEFAULT 1 CHECK (status IN (0, 1))
);

-- 4. Bảng seat_templates (Sơ đồ ghế mẫu theo xe)
CREATE TABLE seat_templates (
    id SERIAL PRIMARY KEY,
    vehicle_id INTEGER NOT NULL REFERENCES vehicles(id) ON DELETE CASCADE,
    seat_code VARCHAR(10) NOT NULL,
    floor SMALLINT NOT NULL DEFAULT 1 CHECK (floor IN (1, 2)),
    row_num SMALLINT NOT NULL,
    col_num SMALLINT NOT NULL,
    UNIQUE (vehicle_id, seat_code)
);

-- 5. Bảng trips (Lịch trình chuyến xe)
CREATE TABLE trips (
    id SERIAL PRIMARY KEY,
    route_id INTEGER NOT NULL REFERENCES routes(id),
    vehicle_id INTEGER NOT NULL REFERENCES vehicles(id),
    departure_time TIMESTAMP NOT NULL,
    arrival_time TIMESTAMP NOT NULL,
    ticket_price NUMERIC(12, 2) NOT NULL CHECK (ticket_price >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'departed', 'cancelled')),
    CHECK (arrival_time > departure_time)
);

-- 6. Bảng trip_seats (Trạng thái ghế theo từng chuyến xe)
CREATE TABLE trip_seats (
    id SERIAL PRIMARY KEY,
    trip_id INTEGER NOT NULL REFERENCES trips(id) ON DELETE CASCADE,
    seat_code VARCHAR(10) NOT NULL,
    floor SMALLINT NOT NULL DEFAULT 1 CHECK (floor IN (1, 2)),
    status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'locked', 'booked')),
    locked_until TIMESTAMP,
    UNIQUE (trip_id, seat_code)
);

-- 7. Bảng bookings (Đơn đặt vé)
CREATE TABLE bookings (
    id SERIAL PRIMARY KEY,
    booking_code VARCHAR(30) UNIQUE NOT NULL,
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    trip_id INTEGER NOT NULL REFERENCES trips(id),
    passenger_name VARCHAR(100) NOT NULL,
    passenger_phone VARCHAR(15) NOT NULL,
    total_amount NUMERIC(12, 2) NOT NULL CHECK (total_amount >= 0),
    payment_method VARCHAR(20) NOT NULL CHECK (payment_method IN ('online', 'counter')),
    payment_status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (payment_status IN ('pending', 'paid', 'cancelled', 'expired')),
    booked_by VARCHAR(20) NOT NULL DEFAULT 'customer' CHECK (booked_by IN ('customer', 'staff')),
    expired_at TIMESTAMP
);

-- 8. Bảng tickets (Chi tiết vé điện tử theo từng ghế)
CREATE TABLE tickets (
    id SERIAL PRIMARY KEY,
    ticket_code VARCHAR(30) UNIQUE NOT NULL,
    booking_id INTEGER NOT NULL REFERENCES bookings(id) ON DELETE CASCADE,
    trip_seat_id INTEGER NOT NULL REFERENCES trip_seats(id),
    price NUMERIC(12, 2) NOT NULL CHECK (price >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'paid', 'cancelled'))
);