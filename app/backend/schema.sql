CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY,
    nama TEXT NOT NULL,
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL CHECK (role IN ('pembeli', 'pemilik_toko', 'admin')),
    no_telepon TEXT NOT NULL DEFAULT '',
    alamat TEXT NOT NULL DEFAULT '',
    status TEXT NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif', 'nonaktif')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY,
    slug TEXT NOT NULL UNIQUE,
    nama TEXT NOT NULL,
    teks TEXT NOT NULL DEFAULT '',
    icon TEXT NOT NULL DEFAULT 'grid',
    status TEXT NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif', 'nonaktif'))
);
CREATE TABLE IF NOT EXISTS stores (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) UNIQUE,
    nama_toko TEXT NOT NULL,
    category_id INTEGER REFERENCES categories(id),
    area_layanan TEXT NOT NULL DEFAULT '',
    alamat TEXT NOT NULL DEFAULT '',
    no_telepon TEXT NOT NULL DEFAULT '',
    deskripsi TEXT NOT NULL DEFAULT '',
    foto_toko TEXT,
    status TEXT NOT NULL DEFAULT 'menunggu' CHECK (status IN ('aktif', 'nonaktif', 'menunggu', 'ditolak'))
);
CREATE TABLE IF NOT EXISTS services (
    id INTEGER PRIMARY KEY,
    store_id INTEGER NOT NULL REFERENCES stores(id),
    category_id INTEGER NOT NULL REFERENCES categories(id),
    nama_jasa TEXT NOT NULL,
    deskripsi TEXT NOT NULL,
    harga INTEGER NOT NULL CHECK (harga >= 0),
    satuan_harga TEXT NOT NULL,
    durasi_menit INTEGER NOT NULL CHECK (durasi_menit BETWEEN 15 AND 720),
    area_layanan TEXT NOT NULL,
    gambar TEXT,
    status TEXT NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif', 'nonaktif'))
);
CREATE TABLE IF NOT EXISTS schedules (
    store_id INTEGER NOT NULL REFERENCES stores(id),
    hari INTEGER NOT NULL CHECK (hari BETWEEN 1 AND 7),
    status INTEGER NOT NULL CHECK (status IN (0, 1)),
    jam_mulai TEXT NOT NULL,
    jam_selesai TEXT NOT NULL,
    PRIMARY KEY (store_id, hari),
    CHECK (jam_mulai < jam_selesai)
);
CREATE TABLE IF NOT EXISTS store_closures (
    store_id INTEGER NOT NULL REFERENCES stores(id),
    tanggal TEXT NOT NULL,
    keterangan TEXT NOT NULL,
    PRIMARY KEY (store_id, tanggal)
);
CREATE TABLE IF NOT EXISTS bookings (
    id INTEGER PRIMARY KEY,
    kode_booking TEXT NOT NULL UNIQUE,
    user_id INTEGER NOT NULL REFERENCES users(id),
    store_id INTEGER NOT NULL REFERENCES stores(id),
    service_id INTEGER NOT NULL REFERENCES services(id),
    nama_jasa TEXT NOT NULL,
    nama_toko TEXT NOT NULL,
    tanggal_booking TEXT NOT NULL,
    jam_mulai TEXT NOT NULL,
    jam_selesai TEXT NOT NULL,
    nama_pemesan TEXT NOT NULL,
    no_telepon TEXT NOT NULL,
    alamat_layanan TEXT NOT NULL,
    catatan TEXT NOT NULL DEFAULT '',
    harga_booking INTEGER NOT NULL CHECK (harga_booking >= 0),
    status TEXT NOT NULL CHECK (status IN ('menunggu_konfirmasi','dikonfirmasi','ditolak','sedang_dikerjakan','selesai','dibatalkan')),
    request_key TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (jam_mulai < jam_selesai),
    UNIQUE (user_id, request_key)
);
CREATE INDEX IF NOT EXISTS idx_bookings_store_date ON bookings (store_id, tanggal_booking, status);
CREATE INDEX IF NOT EXISTS idx_bookings_user ON bookings (user_id, id);
CREATE TABLE IF NOT EXISTS booking_events (
    id INTEGER PRIMARY KEY,
    booking_id INTEGER NOT NULL REFERENCES bookings(id),
    status TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_booking_events ON booking_events (booking_id, id);
CREATE TABLE IF NOT EXISTS reviews (
    id INTEGER PRIMARY KEY,
    booking_id INTEGER NOT NULL REFERENCES bookings(id) UNIQUE,
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    komentar TEXT NOT NULL DEFAULT '',
    status TEXT NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif','nonaktif')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS login_attempts (
    fingerprint TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL,
    expires_at INTEGER NOT NULL
);
INSERT OR IGNORE INTO categories (id, slug, nama, teks, icon) VALUES
    (1, 'kebersihan', 'Kebersihan', 'Bersih rumah, dapur, dan halaman.', 'clean'),
    (2, 'perbaikan', 'Perbaikan', 'Servis AC dan perbaikan rumah.', 'tool'),
    (3, 'suruh', 'Suruh & titip', 'Belanja dan pengantaran setempat.', 'bag'),
    (4, 'desain', 'Desain', 'Desain logo dan kebutuhan usaha.', 'pen'),
    (5, 'pendidikan', 'Pendidikan', 'Pendampingan belajar dan les privat.', 'book'),
    (6, 'otomotif', 'Otomotif', 'Perawatan kendaraan.', 'car');
