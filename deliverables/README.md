# SPOR NATION — teslim dosyaları

**Sürüm 1.1 · 25 Kasım 2026**
Önceki teslim (9 Kasım 2026) sonrası yapılan tüm site, yönetim ve bildirim
geliştirmeleriyle birlikte yeniden üretildi.

## Dosyalar

| Dosya | İçerik |
|---|---|
| `spor-nation-wordpress.zip` | Tam WordPress klasörü (`gym_system/…`): tema, `spor-nation-core`, `fluent-smtp`, medya ve yapılandırma. Geçici `wp-content/upgrade` hariç tutuldu. |
| `spor-nation-database.sql` | `spor_nationdb` veritabanının tam dökümü (`mysqldump --databases`). Yeni tabloları, sayfaları ve ayarları içerir. |
| `spor-nation-export-000.xml` | WordPress WXR içerik dışa aktarımı (Araçlar → Dışa Aktar eşdeğeri). |
| `SPOR-NATION-Kullanici-Kilavuzu.html` | Güncel kullanım kılavuzu (31 ekran görüntüsüyle). |
| `SPOR-NATION-Kullanici-Kilavuzu.pdf` | Kılavuzun yazdırmaya hazır PDF sürümü (Edge headless ile üretildi). |
| `screenshots/` | 31 güncel ekran görüntüsü: site, wp-admin, bildirim merkezi, iletişim formu ve Mailpit. |
| `print/` | A4 halter posterleri ve teknik çizimler (bu sürümde değişmedi). |

## Bu sürümde yenilenenler

- **Üyelik bildirimleri:** uygulama içi bildirim merkezi (zil + okunmamış rozeti),
  HTML e-posta, günlük 7/3/0 günlük bitiş hatırlatmaları ve yönetici ayar/günlük/manuel
  gönderim ekranı.
- **E-posta altyapısı:** FluentSMTP etkin; yerel ortamda Mailpit (`mailpit:1025`,
  arayüz `http://localhost:8025`) tüm postaları yakalar. Canlı ortamda SMTP bilgileri
  `Fluent SMTP → Connections` ekranından girilir.
- **İletişim formu:** doğrulama, nonce, veritabanı kaydı, e-posta ve yönetici mesaj listesi.
- **Üyelik:** kendinden hizmet paket başlatma, giriş sonrası seçilen paketin korunması,
  yönetici tarafından durum/tarih/kredi düzenleme.
- **Rezervasyon:** saat seçimi hatası düzeltildi, mükerrer rezervasyon engeli, geçmiş
  randevu iptali engeli, doğru sıralama ve salon bağlantısı düzeltildi.
- **Yetki/API:** administrator için açık yetki atamaları, tüm CPT’lerde `show_ui`,
  `show_in_menu`, `show_in_rest`, `map_meta_cap`, güvenli alanların REST’te görünürlüğü.
- **Arayüz:** hero 3B kaldırılıp tipografik düzene geçildi, başlık/şerit kontrastı
  düzeltildi, Üyelik Koşulları ve KVKK sayfaları eklendi.

## Yeniden üretim

```powershell
# Veritabanı
docker exec dev-db sh -c "mysqldump -uroot -prootpass --databases spor_nationdb --add-drop-database --skip-lock-tables > /tmp/spor-nation-database.sql"
docker cp dev-db:/tmp/spor-nation-database.sql .\spor-nation-database.sql

# WordPress WXR (wp-load + wp-admin/includes/export.php + export_wp())

# Zip
tar.exe --exclude="gym_system/wp-content/upgrade" -a -cf spor-nation-wordpress.zip gym_system

# PDF
msedge --headless=new --disable-gpu --print-to-pdf="SPOR-NATION-Kullanici-Kilavuzu.pdf" `
  "file:///C:/xampp/htdocs/spor_nation/deliverables/SPOR-NATION-Kullanici-Kilavuzu.html"
```

## Demo hesaplar

| Rol | Kullanıcı | Şifre |
|---|---|---|
| Yönetici | `admin` / `admin@spornation.local` | `SporNation!2026` |
| Üye | `uye@spornation.local` | `Uye!2026` |
