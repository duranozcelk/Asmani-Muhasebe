# 💼 Asmani Muhasebe

Modern, tam özellikli kişisel muhasebe uygulaması.

---

## 📦 Kurulum

### Gereksinimler
- PHP 7.4+ (veya 8.x)
- MySQL 5.7+ / MariaDB 10+
- Apache veya Nginx web sunucusu

---

### 1. Veritabanı Kurulumu

MySQL'e bağlanın ve SQL dosyasını çalıştırın:

```bash
mysql -u root -p < database.sql
```

Veya phpMyAdmin'de `database.sql` dosyasını import edin.

---

### 2. Veritabanı Bağlantısı

`api/config.php` dosyasını açın ve bilgilerinizi girin:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // MySQL kullanıcı adınız
define('DB_PASS', '');           // MySQL şifreniz
define('DB_NAME', 'muhasebe_db');
```

---

### 3. XAMPP / WAMP ile Kullanım

1. Klasörü `htdocs` (XAMPP) veya `www` (WAMP) içine kopyalayın
2. Tarayıcıda `http://localhost/muhasebe` adresini açın

---

### 4. Doğrudan PHP ile Kullanım

```bash
cd muhasebe
php -S localhost:8000
```

Sonra `http://localhost:8000` adresini açın.

---

## 🚀 Özellikler

| Özellik | Açıklama |
|---|---|
| 📊 Dashboard | Anlık gelir, gider, kasa ve alacak özeti |
| 📈 Trend Grafik | Son 6 ay gelir/gider karşılaştırması |
| 🥧 Kategori Pasta | Gider dağılımı grafiği |
| 💚 Gelirler | Gelir ekleme, düzenleme, silme |
| 🔴 Giderler | Gider ekleme, düzenleme, silme |
| 💳 Borçlar | Alacak/verecek takibi, vade hatırlatma |
| 🎯 Bütçe Hedefleri | Aylık kategori bazlı harcama limiti |
| 📋 Raporlar | Yıllık aylık detay ve grafikler |
| 🏷️ Kategoriler | Özelleştirilebilir gelir/gider kategorileri |
| 🌙 Dark/Light Tema | Koyu/aydınlık tema değiştirme |
| 💱 Çoklu Döviz | TRY, USD, EUR desteği |

---

## 📁 Dosya Yapısı

```
muhasebe/
├── index.html          ← Ana uygulama (frontend)
├── database.sql        ← Veritabanı şeması
├── api/
│   ├── config.php      ← Veritabanı bağlantısı
│   └── index.php       ← REST API (tüm işlemler)
└── README.md
```

---

## 🔧 API Endpoint'leri

| Endpoint | Method | Açıklama |
|---|---|---|
| `?action=dashboard` | GET | Dashboard verileri |
| `?action=gelirler` | GET/POST/PUT/DELETE | Gelir CRUD |
| `?action=giderler` | GET/POST/PUT/DELETE | Gider CRUD |
| `?action=borclar` | GET/POST/PUT/DELETE | Borç CRUD |
| `?action=kategoriler` | GET/POST/DELETE | Kategori CRUD |
| `?action=butce` | GET/POST/DELETE | Bütçe hedefi CRUD |
| `?action=rapor` | GET | Yıllık rapor |

---

## 🎨 Teknolojiler

- **Frontend:** HTML5, Tailwind CSS (CDN), Vanilla JS
- **Grafikler:** Chart.js 4
- **İkonlar:** Lucide Icons
- **Backend:** PHP 8 (PDO)
- **Veritabanı:** MySQL / MariaDB
- **Fontlar:** Syne (display) + DM Sans (body)
