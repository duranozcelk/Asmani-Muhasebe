-- =============================================
-- Muhasebe Uygulaması - Veritabanı Kurulum
-- =============================================

CREATE DATABASE IF NOT EXISTS muhasebe_db CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE muhasebe_db;

-- Kategoriler
CREATE TABLE IF NOT EXISTS kategoriler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(100) NOT NULL,
    tur ENUM('gelir','gider') NOT NULL,
    renk VARCHAR(7) DEFAULT '#6366f1',
    ikon VARCHAR(50) DEFAULT 'tag',
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Gelirler
CREATE TABLE IF NOT EXISTS gelirler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    baslik VARCHAR(255) NOT NULL,
    tutar DECIMAL(15,2) NOT NULL,
    kategori_id INT,
    aciklama TEXT,
    tarih DATE NOT NULL,
    doviz ENUM('TRY','USD','EUR') DEFAULT 'TRY',
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategoriler(id) ON DELETE SET NULL
);

-- Giderler
CREATE TABLE IF NOT EXISTS giderler (
    id INT AUTO_INCREMENT PRIMARY KEY,
    baslik VARCHAR(255) NOT NULL,
    tutar DECIMAL(15,2) NOT NULL,
    kategori_id INT,
    aciklama TEXT,
    tarih DATE NOT NULL,
    doviz ENUM('TRY','USD','EUR') DEFAULT 'TRY',
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategoriler(id) ON DELETE SET NULL
);

-- Borçlar (Alacak / Verecek)
CREATE TABLE IF NOT EXISTS borclar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    baslik VARCHAR(255) NOT NULL,
    tur ENUM('alacak','verecek') NOT NULL,
    tutar DECIMAL(15,2) NOT NULL,
    kisi_adi VARCHAR(150),
    aciklama TEXT,
    vade_tarihi DATE,
    odendi TINYINT(1) DEFAULT 0,
    odeme_tarihi DATE,
    doviz ENUM('TRY','USD','EUR') DEFAULT 'TRY',
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bütçe Hedefleri
CREATE TABLE IF NOT EXISTS butce_hedefleri (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategori_id INT,
    ay INT NOT NULL,
    yil INT NOT NULL,
    hedef_tutar DECIMAL(15,2) NOT NULL,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategoriler(id) ON DELETE CASCADE,
    UNIQUE KEY unique_butce (kategori_id, ay, yil)
);

-- 3D Baskı - Filament Profilleri
CREATE TABLE IF NOT EXISTS filament_profilleri (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ad VARCHAR(120) NOT NULL,
    kg_fiyat DECIMAL(15,2) NOT NULL,
    varsayilan TINYINT(1) DEFAULT 0,
    olusturma_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_filament_ad (ad)
);

-- 3D Baskı - Kaydedilmiş Ayarlar (tek kayıt)
CREATE TABLE IF NOT EXISTS baski3d_ayarlar (
    id TINYINT PRIMARY KEY,
    filament_profil_id INT NULL,
    gram DECIMAL(10,2) DEFAULT 0,
    saat DECIMAL(10,2) DEFAULT 0,
    makine_saat DECIMAL(10,2) DEFAULT 0,
    iscilik_saat DECIMAL(10,2) DEFAULT 0,
    genel_pct DECIMAL(10,2) DEFAULT 0,
    kar_pct DECIMAL(10,2) DEFAULT 0,
    guncelleme_tarihi TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (filament_profil_id) REFERENCES filament_profilleri(id) ON DELETE SET NULL
);

-- Örnek Kategoriler
INSERT INTO kategoriler (ad, tur, renk, ikon) VALUES
('Maaş', 'gelir', '#10b981', 'briefcase'),
('Freelance', 'gelir', '#3b82f6', 'laptop'),
('Yatırım', 'gelir', '#8b5cf6', 'trending-up'),
('Diğer Gelir', 'gelir', '#f59e0b', 'plus-circle'),
('Kira', 'gider', '#ef4444', 'home'),
('Market', 'gider', '#f97316', 'shopping-cart'),
('Faturalar', 'gider', '#eab308', 'zap'),
('Ulaşım', 'gider', '#06b6d4', 'car'),
('Sağlık', 'gider', '#ec4899', 'heart'),
('Eğlence', 'gider', '#a855f7', 'music'),
('Yemek', 'gider', '#84cc16', 'utensils'),
('Diğer Gider', 'gider', '#6b7280', 'more-horizontal');

-- Örnek Filament Profili
INSERT INTO filament_profilleri (ad, kg_fiyat, varsayilan) VALUES
('Standart Filament', 600.00, 1)
ON DUPLICATE KEY UPDATE kg_fiyat=VALUES(kg_fiyat), varsayilan=VALUES(varsayilan);

-- Varsayılan 3D ayar kaydı
INSERT IGNORE INTO baski3d_ayarlar (id, filament_profil_id, gram, saat, makine_saat, iscilik_saat, genel_pct, kar_pct)
VALUES (1, (SELECT id FROM filament_profilleri WHERE varsayilan=1 ORDER BY id ASC LIMIT 1), 150, 5, 10, 15, 0, 100);
