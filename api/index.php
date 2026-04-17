<?php
// =============================================
// Ana API - Tüm İşlemler
// =============================================

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$pdo    = getDB();

// Input
$input = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($action) {

    // ─── DASHBOARD ───────────────────────────────────────────────
    case 'dashboard':
        $ay  = (int)($_GET['ay']  ?? date('n'));
        $yil = (int)($_GET['yil'] ?? date('Y'));

        // Toplam gelir (ay)
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(tutar),0) as toplam FROM gelirler WHERE MONTH(tarih)=? AND YEAR(tarih)=?");
        $stmt->execute([$ay, $yil]);
        $toplam_gelir = $stmt->fetchColumn();

        // Toplam gider (ay)
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(tutar),0) as toplam FROM giderler WHERE MONTH(tarih)=? AND YEAR(tarih)=?");
        $stmt->execute([$ay, $yil]);
        $toplam_gider = $stmt->fetchColumn();

        // Bekleyen borçlar
        $stmt = $pdo->prepare("SELECT tur, COALESCE(SUM(tutar),0) as toplam FROM borclar WHERE odendi=0 GROUP BY tur");
        $stmt->execute();
        $borclar = $stmt->fetchAll();
        $bekleyen_alacak  = 0;
        $bekleyen_verecek = 0;
        foreach ($borclar as $b) {
            if ($b['tur'] === 'alacak')  $bekleyen_alacak  = $b['toplam'];
            if ($b['tur'] === 'verecek') $bekleyen_verecek = $b['toplam'];
        }

        // Son 6 ay trend
        $trend = [];
        for ($i = 5; $i >= 0; $i--) {
            $t_ay  = (int)date('n', strtotime("-$i month", mktime(0,0,0,$ay,1,$yil)));
            $t_yil = (int)date('Y', strtotime("-$i month", mktime(0,0,0,$ay,1,$yil)));
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(tutar),0) FROM gelirler WHERE MONTH(tarih)=? AND YEAR(tarih)=?");
            $stmt->execute([$t_ay, $t_yil]);
            $g = $stmt->fetchColumn();
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(tutar),0) FROM giderler WHERE MONTH(tarih)=? AND YEAR(tarih)=?");
            $stmt->execute([$t_ay, $t_yil]);
            $gi = $stmt->fetchColumn();
            $ay_adi = ['Oca','Şub','Mar','Nis','May','Haz','Tem','Ağu','Eyl','Eki','Kas','Ara'][$t_ay - 1];
            $trend[] = ['ay' => $ay_adi, 'gelir' => (float)$g, 'gider' => (float)$gi];
        }

        // Kategori dağılımı (gider)
        $stmt = $pdo->prepare("
            SELECT k.ad, k.renk, COALESCE(SUM(g.tutar),0) as toplam
            FROM kategoriler k
            LEFT JOIN giderler g ON g.kategori_id = k.id AND MONTH(g.tarih)=? AND YEAR(g.tarih)=?
            WHERE k.tur='gider'
            GROUP BY k.id ORDER BY toplam DESC LIMIT 6
        ");
        $stmt->execute([$ay, $yil]);
        $kategori_dagilim = $stmt->fetchAll();

        // Son işlemler
        $stmt = $pdo->prepare("
            (SELECT 'gelir' as tur, baslik, tutar, tarih, aciklama FROM gelirler ORDER BY tarih DESC LIMIT 5)
            UNION ALL
            (SELECT 'gider' as tur, baslik, tutar, tarih, aciklama FROM giderler ORDER BY tarih DESC LIMIT 5)
            ORDER BY tarih DESC LIMIT 8
        ");
        $stmt->execute();
        $son_islemler = $stmt->fetchAll();

        // Yaklaşan vadeler (7 gün)
        $stmt = $pdo->prepare("
            SELECT * FROM borclar
            WHERE odendi=0 AND vade_tarihi IS NOT NULL AND vade_tarihi <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            ORDER BY vade_tarihi ASC LIMIT 5
        ");
        $stmt->execute();
        $yaklasan_vadeler = $stmt->fetchAll();

        jsonResponse([
            'toplam_gelir'      => (float)$toplam_gelir,
            'toplam_gider'      => (float)$toplam_gider,
            'net_kar'           => (float)($toplam_gelir - $toplam_gider),
            'kasa'              => (float)$toplam_gelir - (float)$toplam_gider,
            'bekleyen_alacak'   => (float)$bekleyen_alacak,
            'bekleyen_verecek'  => (float)$bekleyen_verecek,
            'trend'             => $trend,
            'kategori_dagilim'  => $kategori_dagilim,
            'son_islemler'      => $son_islemler,
            'yaklasan_vadeler'  => $yaklasan_vadeler,
        ]);
        break;

    // ─── GELİRLER ───────────────────────────────────────────────
    case 'gelirler':
        if ($method === 'GET') {
            $ay  = $_GET['ay']  ?? null;
            $yil = $_GET['yil'] ?? null;
            $where = '1=1';
            $params = [];
            if ($ay  && $yil) { $where .= ' AND MONTH(g.tarih)=? AND YEAR(g.tarih)=?'; $params[] = $ay; $params[] = $yil; }
            $stmt = $pdo->prepare("
                SELECT g.*, k.ad as kategori_ad, k.renk as kategori_renk
                FROM gelirler g LEFT JOIN kategoriler k ON g.kategori_id=k.id
                WHERE $where ORDER BY g.tarih DESC
            ");
            $stmt->execute($params);
            jsonResponse($stmt->fetchAll());
        }
        if ($method === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO gelirler (baslik,tutar,kategori_id,aciklama,tarih,doviz) VALUES (?,?,?,?,?,?)");
            $stmt->execute([
                sanitize($input['baslik']),
                (float)$input['tutar'],
                $input['kategori_id'] ?: null,
                sanitize($input['aciklama'] ?? ''),
                $input['tarih'],
                $input['doviz'] ?? 'TRY'
            ]);
            jsonResponse(['id' => $pdo->lastInsertId(), 'mesaj' => 'Gelir eklendi']);
        }
        if ($method === 'DELETE') {
            $id = (int)($_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM gelirler WHERE id=?")->execute([$id]);
            jsonResponse(['mesaj' => 'Silindi']);
        }
        if ($method === 'PUT') {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE gelirler SET baslik=?,tutar=?,kategori_id=?,aciklama=?,tarih=?,doviz=? WHERE id=?");
            $stmt->execute([
                sanitize($input['baslik']),
                (float)$input['tutar'],
                $input['kategori_id'] ?: null,
                sanitize($input['aciklama'] ?? ''),
                $input['tarih'],
                $input['doviz'] ?? 'TRY',
                $id
            ]);
            jsonResponse(['mesaj' => 'Güncellendi']);
        }
        break;

    // ─── GİDERLER ───────────────────────────────────────────────
    case 'giderler':
        if ($method === 'GET') {
            $ay  = $_GET['ay']  ?? null;
            $yil = $_GET['yil'] ?? null;
            $where = '1=1';
            $params = [];
            if ($ay && $yil) { $where .= ' AND MONTH(g.tarih)=? AND YEAR(g.tarih)=?'; $params[] = $ay; $params[] = $yil; }
            $stmt = $pdo->prepare("
                SELECT g.*, k.ad as kategori_ad, k.renk as kategori_renk
                FROM giderler g LEFT JOIN kategoriler k ON g.kategori_id=k.id
                WHERE $where ORDER BY g.tarih DESC
            ");
            $stmt->execute($params);
            jsonResponse($stmt->fetchAll());
        }
        if ($method === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO giderler (baslik,tutar,kategori_id,aciklama,tarih,doviz) VALUES (?,?,?,?,?,?)");
            $stmt->execute([
                sanitize($input['baslik']),
                (float)$input['tutar'],
                $input['kategori_id'] ?: null,
                sanitize($input['aciklama'] ?? ''),
                $input['tarih'],
                $input['doviz'] ?? 'TRY'
            ]);
            jsonResponse(['id' => $pdo->lastInsertId(), 'mesaj' => 'Gider eklendi']);
        }
        if ($method === 'DELETE') {
            $id = (int)($_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM giderler WHERE id=?")->execute([$id]);
            jsonResponse(['mesaj' => 'Silindi']);
        }
        if ($method === 'PUT') {
            $id = (int)($_GET['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE giderler SET baslik=?,tutar=?,kategori_id=?,aciklama=?,tarih=?,doviz=? WHERE id=?");
            $stmt->execute([
                sanitize($input['baslik']),
                (float)$input['tutar'],
                $input['kategori_id'] ?: null,
                sanitize($input['aciklama'] ?? ''),
                $input['tarih'],
                $input['doviz'] ?? 'TRY',
                $id
            ]);
            jsonResponse(['mesaj' => 'Güncellendi']);
        }
        break;

    // ─── BORÇLAR ────────────────────────────────────────────────
    case 'borclar':
        if ($method === 'GET') {
            $filtre = $_GET['filtre'] ?? 'hepsi';
            $where = '1=1';
            if ($filtre === 'bekleyen') $where .= ' AND odendi=0';
            if ($filtre === 'odendi')   $where .= ' AND odendi=1';
            if ($filtre === 'alacak')   $where .= " AND tur='alacak'";
            if ($filtre === 'verecek')  $where .= " AND tur='verecek'";
            $stmt = $pdo->prepare("SELECT * FROM borclar WHERE $where ORDER BY vade_tarihi ASC, olusturma_tarihi DESC");
            $stmt->execute();
            jsonResponse($stmt->fetchAll());
        }
        if ($method === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO borclar (baslik,tur,tutar,kisi_adi,aciklama,vade_tarihi,doviz) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([
                sanitize($input['baslik']),
                $input['tur'],
                (float)$input['tutar'],
                sanitize($input['kisi_adi'] ?? ''),
                sanitize($input['aciklama'] ?? ''),
                $input['vade_tarihi'] ?: null,
                $input['doviz'] ?? 'TRY'
            ]);
            jsonResponse(['id' => $pdo->lastInsertId(), 'mesaj' => 'Borç eklendi']);
        }
        if ($method === 'PUT') {
            $id = (int)($_GET['id'] ?? 0);
            $sub = $_GET['sub'] ?? 'edit';
            if ($sub === 'ode') {
                $pdo->prepare("UPDATE borclar SET odendi=1, odeme_tarihi=CURDATE() WHERE id=?")->execute([$id]);
                jsonResponse(['mesaj' => 'Ödendi olarak işaretlendi']);
            }
            $stmt = $pdo->prepare("UPDATE borclar SET baslik=?,tur=?,tutar=?,kisi_adi=?,aciklama=?,vade_tarihi=?,doviz=? WHERE id=?");
            $stmt->execute([
                sanitize($input['baslik']),
                $input['tur'],
                (float)$input['tutar'],
                sanitize($input['kisi_adi'] ?? ''),
                sanitize($input['aciklama'] ?? ''),
                $input['vade_tarihi'] ?: null,
                $input['doviz'] ?? 'TRY',
                $id
            ]);
            jsonResponse(['mesaj' => 'Güncellendi']);
        }
        if ($method === 'DELETE') {
            $id = (int)($_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM borclar WHERE id=?")->execute([$id]);
            jsonResponse(['mesaj' => 'Silindi']);
        }
        break;

    // ─── KATEGORİLER ────────────────────────────────────────────
    case 'kategoriler':
        if ($method === 'GET') {
            $tur = $_GET['tur'] ?? null;
            $where = $tur ? "WHERE tur=?" : "WHERE 1=1";
            $params = $tur ? [$tur] : [];
            $stmt = $pdo->prepare("SELECT * FROM kategoriler $where ORDER BY tur, ad");
            $stmt->execute($params);
            jsonResponse($stmt->fetchAll());
        }
        if ($method === 'POST') {
            $stmt = $pdo->prepare("INSERT INTO kategoriler (ad,tur,renk,ikon) VALUES (?,?,?,?)");
            $stmt->execute([sanitize($input['ad']), $input['tur'], $input['renk'] ?? '#6366f1', $input['ikon'] ?? 'tag']);
            jsonResponse(['id' => $pdo->lastInsertId(), 'mesaj' => 'Kategori eklendi']);
        }
        if ($method === 'DELETE') {
            $id = (int)($_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM kategoriler WHERE id=?")->execute([$id]);
            jsonResponse(['mesaj' => 'Silindi']);
        }
        break;

    // ─── BÜTÇE HEDEFLERİ ────────────────────────────────────────
    case 'butce':
        if ($method === 'GET') {
            $ay  = (int)($_GET['ay']  ?? date('n'));
            $yil = (int)($_GET['yil'] ?? date('Y'));
            $stmt = $pdo->prepare("
                SELECT bh.*, k.ad as kategori_ad, k.renk, k.ikon,
                    COALESCE((SELECT SUM(tutar) FROM giderler WHERE kategori_id=bh.kategori_id AND MONTH(tarih)=? AND YEAR(tarih)=?),0) as harcanan
                FROM butce_hedefleri bh
                JOIN kategoriler k ON bh.kategori_id=k.id
                WHERE bh.ay=? AND bh.yil=?
            ");
            $stmt->execute([$ay, $yil, $ay, $yil]);
            jsonResponse($stmt->fetchAll());
        }
        if ($method === 'POST') {
            $stmt = $pdo->prepare("
                INSERT INTO butce_hedefleri (kategori_id,ay,yil,hedef_tutar)
                VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE hedef_tutar=VALUES(hedef_tutar)
            ");
            $stmt->execute([(int)$input['kategori_id'], (int)$input['ay'], (int)$input['yil'], (float)$input['hedef_tutar']]);
            jsonResponse(['mesaj' => 'Bütçe hedefi kaydedildi']);
        }
        if ($method === 'DELETE') {
            $id = (int)($_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM butce_hedefleri WHERE id=?")->execute([$id]);
            jsonResponse(['mesaj' => 'Silindi']);
        }
        break;

    // ─── RAPORLAR ───────────────────────────────────────────────
    case 'rapor':
        $yil = (int)($_GET['yil'] ?? date('Y'));

        // Yıllık özet
        $aylik = [];
        $ay_adlari = ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
        for ($i = 1; $i <= 12; $i++) {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(tutar),0) FROM gelirler WHERE MONTH(tarih)=? AND YEAR(tarih)=?");
            $stmt->execute([$i, $yil]);
            $g = (float)$stmt->fetchColumn();
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(tutar),0) FROM giderler WHERE MONTH(tarih)=? AND YEAR(tarih)=?");
            $stmt->execute([$i, $yil]);
            $gi = (float)$stmt->fetchColumn();
            $aylik[] = ['ay' => $ay_adlari[$i-1], 'ay_no' => $i, 'gelir' => $g, 'gider' => $gi, 'net' => $g - $gi];
        }

        // Yıl toplam
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(tutar),0) FROM gelirler WHERE YEAR(tarih)=?");
        $stmt->execute([$yil]); $yil_gelir = (float)$stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(tutar),0) FROM giderler WHERE YEAR(tarih)=?");
        $stmt->execute([$yil]); $yil_gider = (float)$stmt->fetchColumn();

        // Kategori toplamları
        $stmt = $pdo->prepare("
            SELECT k.ad, k.renk, COALESCE(SUM(g.tutar),0) as toplam
            FROM kategoriler k LEFT JOIN giderler g ON g.kategori_id=k.id AND YEAR(g.tarih)=?
            WHERE k.tur='gider' GROUP BY k.id ORDER BY toplam DESC
        ");
        $stmt->execute([$yil]);
        $kategori_gider = $stmt->fetchAll();

        jsonResponse([
            'aylik'         => $aylik,
            'yil_gelir'     => $yil_gelir,
            'yil_gider'     => $yil_gider,
            'yil_net'       => $yil_gelir - $yil_gider,
            'kategori_gider'=> $kategori_gider,
        ]);
        break;

    // ─── 3D BASKI - FİLAMENT PROFİLLERİ ─────────────────────────
    case 'filament_profiles':
        if ($method === 'GET') {
            $stmt = $pdo->query("SELECT id, ad, kg_fiyat, varsayilan FROM filament_profilleri ORDER BY varsayilan DESC, ad ASC");
            jsonResponse($stmt->fetchAll());
        }
        if ($method === 'POST') {
            $ad = sanitize($input['ad'] ?? '');
            $kg = (float)($input['kg_fiyat'] ?? 0);
            $vars = !empty($input['varsayilan']) ? 1 : 0;
            if ($ad === '' || $kg <= 0) jsonResponse(['error' => 'Geçersiz profil'], 400);

            if ($vars) { $pdo->exec("UPDATE filament_profilleri SET varsayilan=0"); }
            $stmt = $pdo->prepare("INSERT INTO filament_profilleri (ad, kg_fiyat, varsayilan) VALUES (?,?,?)");
            $stmt->execute([$ad, $kg, $vars]);
            jsonResponse(['id' => $pdo->lastInsertId(), 'mesaj' => 'Profil eklendi']);
        }
        if ($method === 'PUT') {
            $id = (int)($_GET['id'] ?? 0);
            $ad = sanitize($input['ad'] ?? '');
            $kg = (float)($input['kg_fiyat'] ?? 0);
            $vars = !empty($input['varsayilan']) ? 1 : 0;
            if ($id <= 0 || $ad === '' || $kg <= 0) jsonResponse(['error' => 'Geçersiz profil'], 400);

            if ($vars) { $pdo->exec("UPDATE filament_profilleri SET varsayilan=0"); }
            $stmt = $pdo->prepare("UPDATE filament_profilleri SET ad=?, kg_fiyat=?, varsayilan=? WHERE id=?");
            $stmt->execute([$ad, $kg, $vars, $id]);
            jsonResponse(['mesaj' => 'Profil güncellendi']);
        }
        if ($method === 'DELETE') {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) jsonResponse(['error' => 'Geçersiz id'], 400);
            $pdo->prepare("DELETE FROM filament_profilleri WHERE id=?")->execute([$id]);
            jsonResponse(['mesaj' => 'Silindi']);
        }
        break;

    // ─── 3D BASKI - AYARLAR ────────────────────────────────────
    case 'baski3d_ayarlar':
        if ($method === 'GET') {
            $stmt = $pdo->prepare("SELECT * FROM baski3d_ayarlar WHERE id=1");
            $stmt->execute();
            $row = $stmt->fetch();
            if (!$row) {
                $pdo->exec("INSERT INTO baski3d_ayarlar (id) VALUES (1)");
                $stmt = $pdo->prepare("SELECT * FROM baski3d_ayarlar WHERE id=1");
                $stmt->execute();
                $row = $stmt->fetch();
            }
            jsonResponse($row);
        }
        if ($method === 'PUT') {
            $filamentId  = isset($input['filament_profil_id']) ? (int)$input['filament_profil_id'] : null;
            $gram        = (float)($input['gram'] ?? 0);
            $saat        = (float)($input['saat'] ?? 0);
            $makineSaat  = (float)($input['makine_saat'] ?? 0);
            $iscilikSaat = (float)($input['iscilik_saat'] ?? 0);
            $genelPct    = (float)($input['genel_pct'] ?? 0);
            $karPct      = (float)($input['kar_pct'] ?? 0);

            $stmt = $pdo->prepare("
                INSERT INTO baski3d_ayarlar (id, filament_profil_id, gram, saat, makine_saat, iscilik_saat, genel_pct, kar_pct)
                VALUES (1, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                  filament_profil_id=VALUES(filament_profil_id),
                  gram=VALUES(gram),
                  saat=VALUES(saat),
                  makine_saat=VALUES(makine_saat),
                  iscilik_saat=VALUES(iscilik_saat),
                  genel_pct=VALUES(genel_pct),
                  kar_pct=VALUES(kar_pct)
            ");
            $stmt->execute([
                $filamentId ?: null,
                $gram, $saat, $makineSaat, $iscilikSaat, $genelPct, $karPct
            ]);
            jsonResponse(['mesaj' => 'Kaydedildi']);
        }
        break;

    default:
        jsonResponse(['error' => 'Geçersiz istek'], 400);
}
