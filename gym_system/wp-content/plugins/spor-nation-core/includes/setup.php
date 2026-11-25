<?php
/**
 * One-click setup: pages, menu and demo content.
 *
 * Idempotent: running it twice never duplicates content.
 *
 * @package SPOR_NATION_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Import a bundled demo image into the Media Library once.
 *
 * @param string $filename File in uploads/sn-demo.
 * @param string $title    Attachment title / alt.
 * @return int Attachment ID or 0.
 */
function sn_import_demo_image( $filename, $title ) {
	static $cache = array();
	if ( isset( $cache[ $filename ] ) ) {
		return $cache[ $filename ];
	}

	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_sn_demo_image',
			'meta_value'     => $filename,
		)
	);
	if ( $existing ) {
		$cache[ $filename ] = (int) $existing[0];
		return $cache[ $filename ];
	}

	$upload = wp_upload_dir();
	$source = trailingslashit( $upload['basedir'] ) . 'sn-demo/' . $filename;
	if ( ! file_exists( $source ) ) {
		$cache[ $filename ] = 0;
		return 0;
	}

	$contents = file_get_contents( $source ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$bits     = wp_upload_bits( $filename, null, $contents );
	if ( ! empty( $bits['error'] ) ) {
		$cache[ $filename ] = 0;
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/jpeg',
			'post_title'     => $title,
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$bits['file']
	);
	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		$cache[ $filename ] = 0;
		return 0;
	}

	$metadata = wp_generate_attachment_metadata( $attachment_id, $bits['file'] );
	wp_update_attachment_metadata( $attachment_id, $metadata );
	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $title );
	update_post_meta( $attachment_id, '_sn_demo_image', $filename );

	$cache[ $filename ] = (int) $attachment_id;
	return $cache[ $filename ];
}

/**
 * Find an already seeded post by slug and exact post type.
 *
 * WordPress core's get_page_by_path() always includes attachments in its
 * lookup, so a media item that shares a slug (for example a gallery image
 * imported before the post itself) can shadow the real content. Querying by
 * post type here keeps the seeder idempotent and correct.
 *
 * @param string $slug Slug.
 * @param string $type Post type.
 * @return int Post ID or 0.
 */
function sn_seeded_post_id( $slug, $type ) {
	$found = get_posts(
		array(
			'post_type'              => $type,
			'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'name'                   => $slug,
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	return $found ? (int) $found[0] : 0;
}

/**
 * Create a page if it does not exist.
 *
 * @param string $slug    Slug.
 * @param string $title   Title.
 * @param string $content Content.
 * @return int Page ID.
 */
function sn_ensure_page( $slug, $title, $content ) {
	$existing = sn_seeded_post_id( $slug, 'page' );
	if ( $existing ) {
		return $existing;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		)
	);
	return is_wp_error( $id ) ? 0 : (int) $id;
}

/**
 * Create demo content post once.
 *
 * @param string $type       Post type.
 * @param array  $data       Data.
 * @param array  $meta       Meta.
 * @param string $image      Image file.
 * @param int    $menu_order Order.
 * @return int
 */
function sn_seed_post( $type, $data, $meta, $image = '', $menu_order = 0 ) {
	$existing = sn_seeded_post_id( $data['slug'], $type );
	if ( $existing ) {
		return $existing;
	}

	$id = wp_insert_post(
		array(
			'post_type'    => $type,
			'post_status'  => 'publish',
			'post_title'   => $data['name'],
			'post_name'    => $data['slug'],
			'post_content' => isset( $data['content'] ) ? $data['content'] : '',
			'post_excerpt' => isset( $data['excerpt'] ) ? $data['excerpt'] : '',
			'menu_order'   => $menu_order,
		)
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	foreach ( $meta as $key => $value ) {
		sn_update_meta( $id, $key, $value );
	}

	if ( $image ) {
		$attachment = sn_import_demo_image( $image, $data['name'] );
		if ( $attachment ) {
			set_post_thumbnail( $id, $attachment );
		}
	}

	return (int) $id;
}

/**
 * Add an item to a menu once.
 *
 * @param int    $menu_id Menu ID.
 * @param string $type    page|custom.
 * @param mixed  $value   Page ID or URL.
 * @param string $label   Label.
 * @return int
 */
function sn_menu_item( $menu_id, $type, $value, $label ) {
	$items = wp_get_nav_menu_items( $menu_id );
	foreach ( (array) $items as $item ) {
		if ( 'page' === $type && 'page' === $item->object && (int) $item->object_id === (int) $value ) {
			return (int) $item->ID;
		}
		if ( 'custom' === $type && $item->url === $value ) {
			return (int) $item->ID;
		}
	}
	return (int) wp_update_nav_menu_item(
		$menu_id,
		0,
		array(
			'menu-item-title'     => $label,
			'menu-item-object'    => 'page' === $type ? 'page' : 'custom',
			'menu-item-object-id' => 'page' === $type ? (int) $value : 0,
			'menu-item-type'      => 'page' === $type ? 'post_type' : 'custom',
			'menu-item-url'       => 'custom' === $type ? $value : '',
			'menu-item-status'    => 'publish',
		)
	);
}

/**
 * Run the whole setup.
 *
 * @return string[] Log lines.
 */
function sn_run_setup() {
	$log = array();

	sn_install_default_options();
	update_option( 'blogname', 'SPOR NATION' );
	update_option( 'blogdescription', 'Gücünü Keşfet' );
	update_option( 'users_can_register', 1 );
	update_option( 'default_role', 'sn_member' );

	// Pages.
	$pages = array(
		'anasayfa' => array(
			'Ana Sayfa',
			'',
		),
		'uyelik' => array(
			'Üyelik',
			'<p class="sn-lead">SPOR NATION üyeliği tek çatı altında güç, kondisyon, mobilite ve performansı birleştirir. Paketini seç, ödemeni tesiste yap, antrenmanına odaklan.</p>' . "\n\n" . '[sn_packages]' . "\n\n" . '<h2>Nasıl işliyor?</h2><p>Paket satın alma işlemi tesiste resepsiyonda tamamlanır. Seans kredileriniz hesabınıza tanımlandığında PT randevusu oluşturabilirsiniz. Her onaylanan randevu bir seans düşer. İptal edilen onaylı randevularda kredi geri iade edilir.</p><p>Grup programlarında kontenjan sınırı vardır; talebiniz yönetim onayı ile kesinleşir.</p>',
		),
		'tesis' => array(
			'Tesis',
			'<p class="sn-lead">3.500 m² kapalı alan, profesyonel ekipman ve sporcu odaklı bir atmosfer. Tesisimizi keşfet.</p>' . "\n\n" . '[sn_facility_epic]' . "\n\n" . '<h2>Olanaklar</h2>' . '[sn_amenities]' . "\n\n" . '<h2>Ekipman Parkı</h2>' . '[sn_equipment_grid]' . "\n\n" . '[sn_cta]',
		),
		'hakkimizda' => array(
			'Hakkımızda',
			'<p class="sn-lead">SPOR NATION, her seviyeden sporcu için bilimsel antrenmanı erişilebilir kılmak için kuruldu. Amacımız sadece daha güçlü değil, daha bilinçli ve sürdürülebilir bir antrenman kültürü oluşturmak.</p><p>Uzman eğitmen kadromuz, kişiye özel programlar ve ölçülebilir gelişim takibiyle yanınızdayız. Tesisimizde kuvvet, kondisyon, pilates ve takım sporları için ayrılmış profesyonel alanlar bulunur.</p>' . "\n\n" . '[sn_stats]' . "\n\n" . '<h2>Değerlerimiz</h2>' . '[sn_amenities]',
		),
		'iletisim' => array(
			'İletişim',
			'<p class="sn-lead">Sorularınız için bize ulaşın. Randevu ve üyelik işlemleri için hafta içi 09:00–21:00 arasında resepsiyonu arayabilirsiniz.</p>' . "\n\n" . '[sn_contact]' . "\n\n" . '<h2>İletişim Formu</h2>' . "\n\n" . '[sn_contact_form]' . "\n\n" . '[sn_cta title="Ziyaret etmek ister misin?" text="Tesis turu için randevu oluşturun; ekibimiz sizi kapıda karşılasın."]',
		),
		'giris' => array(
			'Giriş',
			'[sn_login]',
		),
		'kayit' => array(
			'Üye Ol',
			'[sn_register]',
		),
		'hesabim' => array(
			'Hesabım',
			'[sn_account]',
		),
		'pt-randevu' => array(
			'PT Randevusu',
			'<p class="sn-lead">Birebir antrenman için eğitmenini ve saatini seç. Talebin onaylandığında e-posta ile bilgilendirileceksin.</p>' . "\n\n" . '[sn_pt_booking]',
		),
		'salon-rezervasyon' => array(
			'Salon Rezervasyonu',
			'<p class="sn-lead">Basketbol, voleybol, futsal veya fonksiyonel antrenman için salonunu saatlik olarak ayırt. Hakem hizmeti opsiyoneldir.</p>' . "\n\n" . '[sn_hall_booking]',
		),
		'uyelik-kosullari' => array(
			'Üyelik Koşulları',
			'<p class="sn-lead">SPOR NATION üyeliği ücretsizdir. Üyelik, tesisimizdeki randevu ve rezervasyon sistemlerini kullanmanızı sağlar.</p>' . "\n\n" . '<h2>Üyelik ve randevu</h2><ul><li>Üyelik ücretsizdir; ödeme internet sitesi üzerinden alınmaz.</li><li>PT randevusu ve salon rezervasyonu yalnızca üyelere açıktır.</li><li>Talepleriniz yönetim onayına düşer; onaylandığında e-posta ile bilgilendirilirsiniz.</li><li>Paket ve seans kredileri tesiste resepsiyondan tanımlanır.</li></ul>' . "\n\n" . '<h2>Ödeme ve iptal</h2><ul><li>Hizmet bedeli tesiste tahsil edilir.</li><li>Onaylanmış bir PT randevusu iptal edildiğinde kullanılan seans kredisi iade edilir.</li><li>Grup programlarında kontenjan sınırı vardır; kayıtlar yönetim onayı ile kesinleşir.</li></ul>' . "\n\n" . '<h2>Tesis kullanımı</h2><p>Üyeler tesis kurallarına, eğitmen yönergelerine ve diğer üyelerin güvenliğine saygı göstermeyi kabul eder. Sorularınız için <a href="mailto:info@spornation.com">info@spornation.com</a> adresine yazabilirsiniz.</p>',
		),
		'kvkk-aydinlatma-metni' => array(
			'KVKK Aydınlatma Metni',
			'<p class="sn-lead">Bu metin, 6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında SPOR NATION tarafından işlenen kişisel verileriniz hakkında bilgi verir.</p>' . "\n\n" . '<h2>İşlenen veriler</h2><p>Üyelik ve randevu işlemleri için ad, soyad, e-posta adresi, telefon numarası ve randevu kayıtlarınız işlenir.</p>' . "\n\n" . '<h2>Amaç ve hukuki sebep</h2><p>Verileriniz üyelik hesabınızı oluşturmak, randevu taleplerinizi yönetmek, sizinle iletişim kurmak ve tesis hizmetlerini sunmak amacıyla, açık rızanıza ve sözleşmenin kurulması ile yerine getirilmesine dayanılarak işlenir.</p>' . "\n\n" . '<h2>Saklama süresi</h2><p>Verileriniz üyeliğiniz süresince ve mevzuatın öngördüğü süreler boyunca saklanır.</p>' . "\n\n" . '<h2>Haklarınız</h2><p>KVKK kapsamında verilerinize erişme, düzeltilmesini isteme, silinmesini veya anonimleştirilmesini talep etme ve işlemlere itiraz etme hakkınız vardır. Taleplerinizi <a href="mailto:info@spornation.com">info@spornation.com</a> adresine iletebilir veya Bağdat Caddesi No: 120, Kadıköy / İstanbul adresine başvurabilirsiniz.</p>',
		),
		'erisilebilirlik' => array(
			'Erişilebilirlik',
			'<p class="sn-lead">SPOR NATION olarak tesisimizi ve dijital kanallarımızı herkes için erişilebilir kılmayı taahhüt ediyoruz.</p>' . "\n\n" . '<h2>Tesis Erişilebilirliği</h2><ul><li>Engelli otoparkı ve basamaksız giriş.</li><li>Asansör ile tüm katlara erişim.</li><li>Erişilebilir tuvalet ve duş alanları.</li><li>Eğitmen eşliğinde uyarlanmış antrenman programları.</li></ul>' . "\n\n" . '<h2>Dijital Erişilebilirlik</h2><p>Sitemiz klavye ile tamamen gezilebilir, anlamlı başlık hiyerarşisi ve alternatif metinler kullanır. Metin boyutunu artırabilir, yüksek kontrast modunu açabilir ve hareketi azaltabilirsiniz. Bu tercihler tarayıcınızda saklanır.</p><p>Bir erişilebilirlik sorunuyla karşılaşırsanız <a href="mailto:info@spornation.com">info@spornation.com</a> adresine yazın; en geç 5 iş günü içinde dönüş yaparız.</p>',
		),
	);

	$page_ids = array();
	foreach ( $pages as $slug => $row ) {
		$page_ids[ $slug ] = sn_ensure_page( $slug, $row[0], $row[1] );
	}
	$log[] = count( array_filter( $page_ids ) ) . ' sayfa hazır.';

	if ( ! empty( $page_ids['anasayfa'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page_ids['anasayfa'] );
	}

	// Trainers.
	$trainers = array(
		array(
			'slug'   => 'mert-kaya',
			'name'   => 'Mert Kaya',
			'role'   => 'Baş Antrenör',
			'years'  => '12 yıl',
			'exp'    => array( 'Kuvvet', 'Powerlifting', 'Kondisyon' ),
			'quote'  => 'Doğru teknik, doğru yük, doğru zamanlama.',
			'content' => '<p>12 yıldır kuvvet ve kondisyon alanında çalışıyorum. Powerlifting ve atletik performans odaklı sporcularla birebir çalışıyor, hareket kalitesini ve sürdürülebilir progresyonu merkeze alıyorum.</p><p>Antrenman planlamasında ölçüm, dinlenme ve beslenme dengesini birlikte ele alıyoruz. Hedefin ne olursa olsun ilk adım doğru tekniktir.</p>',
			'image'  => 'trainer-mert.jpg',
			'avail'  => array( array( 1, '09:00', '13:00' ), array( 1, '17:00', '21:00' ), array( 2, '09:00', '13:00' ), array( 3, '09:00', '13:00' ), array( 4, '09:00', '13:00' ), array( 5, '09:00', '13:00' ), array( 5, '17:00', '21:00' ), array( 6, '10:00', '14:00' ) ),
			'certs'  => array( array( 'name' => 'NSCA-CSCS Kuvvet ve Kondisyon', 'year' => '2018', 'file' => '' ), array( 'name' => 'IKFF Kettlebell Level 2', 'year' => '2020', 'file' => '' ) ),
		),
		array(
			'slug'   => 'elif-demir',
			'name'   => 'Elif Demir',
			'role'   => 'Pilates ve Mobilite Uzmanı',
			'years'  => '8 yıl',
			'exp'    => array( 'Pilates', 'Mobilite', 'Postür' ),
			'quote'  => 'Kontrollü hareket, kalıcı değişim getirir.',
			'content' => '<p>Reformer ve mat pilates eğitimlerinde postür, nefes ve core kontrolünü bir bütün olarak ele alıyorum. Masa başı çalışanlar ve rehabilitasyon sürecindeki danışanlarla yoğun çalışıyorum.</p><p>Her seans, kişinin günlük hareketine yansıyacak küçük ama kalıcı kazanımlar hedefler.</p>',
			'image'  => 'trainer-elif.jpg',
			'avail'  => array( array( 1, '10:00', '16:00' ), array( 3, '10:00', '16:00' ), array( 5, '10:00', '16:00' ), array( 6, '10:00', '14:00' ) ),
			'certs'  => array( array( 'name' => 'Basi Pilates Reformer', 'year' => '2019', 'file' => '' ), array( 'name' => 'FMS Level 2', 'year' => '2021', 'file' => '' ) ),
		),
		array(
			'slug'   => 'burak-sahin',
			'name'   => 'Burak Şahin',
			'role'   => 'Performans Antrenörü',
			'years'  => '10 yıl',
			'exp'    => array( 'HIIT', 'Atletik Performans', 'Sürat' ),
			'quote'  => 'Sınır, doğru planla taşınır.',
			'content' => '<p>Takım sporları ve fonksiyonel antrenman odaklı çalışıyorum. HIIT, sürat ve çeviklik protokollerini sporcunun seviyesine göre kurguluyorum.</p><p>Test–antrenman–yeniden test döngüsüyle gelişimi ölçülebilir hale getiriyoruz.</p>',
			'image'  => 'trainer-burak.jpg',
			'avail'  => array( array( 2, '08:00', '12:00' ), array( 2, '17:00', '21:00' ), array( 4, '08:00', '12:00' ), array( 4, '17:00', '21:00' ), array( 6, '09:00', '13:00' ) ),
			'certs'  => array( array( 'name' => 'NASM-PES Performans', 'year' => '2017', 'file' => '' ), array( 'name' => 'EXOS Performance Specialist', 'year' => '2022', 'file' => '' ) ),
		),
		array(
			'slug'   => 'zeynep-aydin',
			'name'   => 'Zeynep Aydın',
			'role'   => 'Beslenme ve Yaşam Koçu',
			'years'  => '6 yıl',
			'exp'    => array( 'Beslenme', 'Kilo Yönetimi', 'Alışkanlık' ),
			'quote'  => 'Sürdürülebilir olan, doğru olandır.',
			'content' => '<p>Antrenman performansını destekleyen bireysel beslenme planları hazırlıyorum. Katı diyetler yerine sürdürülebilir alışkanlıklar kurmayı hedefliyorum.</p><p>Ölçüm, takip ve düzenli görüşmelerle süreci birlikte yönetiyoruz.</p>',
			'image'  => 'trainer-zeynep.jpg',
			'avail'  => array( array( 1, '12:00', '18:00' ), array( 2, '12:00', '18:00' ), array( 3, '12:00', '18:00' ), array( 4, '12:00', '18:00' ), array( 5, '12:00', '18:00' ) ),
			'certs'  => array( array( 'name' => 'Sporcu Beslenmesi Sertifikası', 'year' => '2020', 'file' => '' ) ),
		),
	);

	$trainer_ids = array();
	foreach ( $trainers as $i => $t ) {
		$id = sn_seed_post(
			'sn_trainer',
			array(
				'slug'    => $t['slug'],
				'name'    => $t['name'],
				'content' => $t['content'],
				'excerpt' => $t['quote'],
			),
			array(
				'role'         => $t['role'],
				'experience'   => $t['years'],
				'expertise'    => implode( ', ', $t['exp'] ),
				'quote'        => $t['quote'],
				'email'        => $t['slug'] . '@spornation.com',
				'phone'        => '+90 212 555 34 34',
				'certificates' => $t['certs'],
			),
			$t['image'],
			$i + 1
		);
		$trainer_ids[ $t['slug'] ] = $id;
		if ( $id ) {
			$rows = array();
			foreach ( $t['avail'] as $row ) {
				$rows[] = array( 'day_of_week' => $row[0], 'start_time' => $row[1], 'end_time' => $row[2] );
			}
			if ( ! sn_trainer_availability( $id ) ) {
				sn_save_availability( $id, $rows );
			}
		}
	}
	$log[] = count( $trainer_ids ) . ' eğitmen hazır.';

	// Programs.
	$programs = array(
		array( 'slug' => 'kuvvet-temelleri', 'name' => 'Kuvvet Temelleri', 'type' => 'individual', 'level' => 'beginner', 'duration' => '60 dk', 'capacity' => 1, 'price' => 900, 'days' => 'Pazartesi, Çarşamba, Cuma', 'image' => 'program-kuvvet.jpg', 'excerpt' => 'Squat, deadlift ve bench press temellerinde teknik ve güven.', 'content' => '<p>Temel kuvvet hareketlerini doğru teknikle öğrenmek için tasarlandı. İlk seanslarda hareket analizi ve mobilite değerlendirmesi yapılır; ardından kademeli yüklenme planı oluşturulur.</p>', 'includes' => "Hareket analizi\nTeknik coaching\nKişisel yüklenme planı\nAylık ilerleme ölçümü" ),
		array( 'slug' => 'powerlifting', 'name' => 'Powerlifting', 'type' => 'individual', 'level' => 'advanced', 'duration' => '75 dk', 'capacity' => 1, 'price' => 1200, 'days' => 'Salı, Perşembe', 'image' => 'program-powerlifting.jpg', 'excerpt' => 'Squat, bench ve deadlift için yarışma odaklı programlama.', 'content' => '<p>Squat, bench press ve deadlift üçlüsünde performansı artırmaya yönelik dönemsel programlama. Yarışma hazırlığı, tepeleme ve toparlanma yönetimi birlikte planlanır.</p>', 'includes' => "Dönemsel program\nYarışma hazırlığı\nVideo teknik analizi\nToparlanma protokolü" ),
		array( 'slug' => 'fonksiyonel-hiit', 'name' => 'Fonksiyonel HIIT', 'type' => 'group', 'level' => 'all', 'duration' => '45 dk', 'capacity' => 12, 'price' => 250, 'days' => 'Pazartesi, Çarşamba, Cuma', 'image' => 'program-hiit.jpg', 'excerpt' => 'Kısa, yoğun ve yüksek enerjili grup antrenmanı.', 'content' => '<p>Kardiyo ve kuvvet bileşenlerini birleştiren yüksek yoğunluklu grup dersi. İstasyon çalışmasıyla tüm vücut kondisyonu hedeflenir; her seviyeye uyarlanabilir.</p>', 'includes' => "12 kişilik kontenjan\nİstasyon formatı\nNabız takibi\nEğlenceli takım enerjisi" ),
		array( 'slug' => 'pilates-reformer', 'name' => 'Pilates Reformer', 'type' => 'group', 'level' => 'all', 'duration' => '50 dk', 'capacity' => 8, 'price' => 300, 'days' => 'Pazartesi, Çarşamba, Cuma', 'image' => 'program-pilates.jpg', 'excerpt' => 'Reformer ekipmanıyla kontrollü, derinlemesine çalışma.', 'content' => '<p>Reformer yaylarıyla desteklenen kontrollü hareketler; core stabilizasyonu, postür ve esneklik üzerine çalışır. Sekiz kişilik sınıflarda bireysel takip korunur.</p>', 'includes' => "8 kişilik sınıf\nReformer ekipmanı\nPostür değerlendirmesi\nNefes çalışması" ),
		array( 'slug' => 'atletik-performans', 'name' => 'Atletik Performans', 'type' => 'individual', 'level' => 'intermediate', 'duration' => '60 dk', 'capacity' => 1, 'price' => 1000, 'days' => 'Salı, Perşembe, Cumartesi', 'image' => 'program-atletik.jpg', 'excerpt' => 'Sürat, çeviklik ve patlayıcı güç gelişimi.', 'content' => '<p>Sporcuya özel sürat, çeviklik, sıçrama ve patlayıcı güç gelişimi. Sezon takvimi ve branş gereksinimlerine göre testlerle yönlendirilir.</p>', 'includes' => "Performans testleri\nBranşa özel program\nSürat ve çeviklik\nSezon planlaması" ),
		array( 'slug' => 'kadinlara-ozel-kuvvet', 'name' => 'Kadınlara Özel Kuvvet', 'type' => 'group', 'level' => 'all', 'duration' => '50 dk', 'capacity' => 10, 'price' => 280, 'days' => 'Salı, Perşembe', 'image' => 'program-kadin.jpg', 'excerpt' => 'Destekleyici bir ortamda güvenli kuvvet antrenmanı.', 'content' => '<p>Kadınlara özel, destekleyici bir grup ortamında kuvvet antrenmanı. Temel hareketlerden başlayarak güvenli yüklenme ve özgüven gelişimi hedeflenir.</p>', 'includes' => "10 kişilik kontenjan\nKadın eğitmen\nTemelden ileriye\nDestekleyici topluluk" ),
	);
	$program_ids = array();
	foreach ( $programs as $i => $p ) {
		$id = sn_seed_post(
			'sn_program',
			array(
				'slug'    => $p['slug'],
				'name'    => $p['name'],
				'content' => $p['content'],
				'excerpt' => $p['excerpt'],
			),
			array(
				'type'     => $p['type'],
				'level'    => $p['level'],
				'duration' => $p['duration'],
				'capacity' => $p['capacity'],
				'price'    => $p['price'],
				'days'     => $p['days'],
				'includes' => $p['includes'],
			),
			$p['image'],
			$i + 1
		);
		$program_ids[ $p['slug'] ] = $id;
	}
	$log[] = count( $program_ids ) . ' program hazır.';

	// Trainer ↔ program relations. Stored as _sn_programs (array of program IDs).
	$trainer_programs = array(
		'mert-kaya'    => array( 'kuvvet-temelleri', 'powerlifting', 'atletik-performans' ),
		'elif-demir'   => array( 'pilates-reformer', 'kadinlara-ozel-kuvvet' ),
		'burak-sahin'  => array( 'fonksiyonel-hiit', 'atletik-performans' ),
		'zeynep-aydin' => array( 'kuvvet-temelleri', 'fonksiyonel-hiit', 'kadinlara-ozel-kuvvet' ),
	);
	foreach ( $trainer_programs as $trainer_slug => $program_slugs ) {
		if ( empty( $trainer_ids[ $trainer_slug ] ) ) {
			continue;
		}
		$trainer_id = (int) $trainer_ids[ $trainer_slug ];
		if ( sn_get_meta( $trainer_id, 'programs', array() ) ) {
			continue;
		}
		$ids = array();
		foreach ( $program_slugs as $program_slug ) {
			if ( ! empty( $program_ids[ $program_slug ] ) ) {
				$ids[] = (int) $program_ids[ $program_slug ];
			}
		}
		if ( $ids ) {
			sn_update_meta( $trainer_id, 'programs', $ids );
		}
	}
	$log[] = 'Eğitmen–program ilişkileri hazır.';

	// Packages.
	$packages = array(
		array( 'slug' => 'baslangic-paketi', 'name' => 'Başlangıç Paketi', 'program' => 'kuvvet-temelleri', 'sessions' => 4, 'price' => 3200, 'days' => 45, 'featured' => 0, 'image' => 'program-kuvvet.jpg', 'excerpt' => 'Kuvvete ilk adım için dört seanslık giriş paketi.', 'perks' => "4 birebir seans\nHareket analizi\nKişisel program\n45 gün geçerlilik" ),
		array( 'slug' => 'donusum-paketi', 'name' => 'Dönüşüm Paketi', 'program' => 'kuvvet-temelleri', 'sessions' => 8, 'price' => 5800, 'days' => 60, 'featured' => 1, 'image' => 'program-powerlifting.jpg', 'excerpt' => 'Sekiz seanslık yoğun dönüşüm programı.', 'perks' => "8 birebir seans\nAylık ölçüm\nBeslenme yönlendirmesi\n60 gün geçerlilik" ),
		array( 'slug' => 'performans-paketi', 'name' => 'Performans Paketi', 'program' => 'atletik-performans', 'sessions' => 12, 'price' => 7800, 'days' => 90, 'featured' => 0, 'image' => 'program-atletik.jpg', 'excerpt' => 'Atletik performans için on iki seans.', 'perks' => "12 birebir seans\nPerformans testleri\nSezon planlaması\n90 gün geçerlilik" ),
		array( 'slug' => 'pilates-10', 'name' => 'Pilates 10', 'program' => 'pilates-reformer', 'sessions' => 10, 'price' => 2600, 'days' => 90, 'featured' => 0, 'image' => 'program-pilates.jpg', 'excerpt' => 'Reformer pilates için on seanslık paket.', 'perks' => "10 grup seansı\nReformer ekipmanı\nPostür takibi\n90 gün geçerlilik" ),
		array( 'slug' => 'cift-seans', 'name' => 'Çift Seans', 'program' => 'kuvvet-temelleri', 'sessions' => 2, 'price' => 1700, 'days' => 30, 'featured' => 0, 'image' => 'program-kadin.jpg', 'excerpt' => 'İki seanslık deneme paketi.', 'perks' => "2 birebir seans\nEsnek planlama\n30 gün geçerlilik" ),
		array( 'slug' => 'sinirsiz-grup', 'name' => 'Sınırsız Grup', 'program' => 'fonksiyonel-hiit', 'sessions' => 100, 'price' => 8900, 'days' => 365, 'featured' => 0, 'image' => 'program-hiit.jpg', 'excerpt' => 'Bir yıl boyunca grup derslerinde yüksek kullanım.', 'perks' => "Yıl boyu grup dersleri\nÖncelikli rezervasyon\nVücut analizi\n365 gün geçerlilik" ),
	);
	$package_ids = array();
	foreach ( $packages as $i => $p ) {
		$id = sn_seed_post(
			'sn_package',
			array(
				'slug'    => $p['slug'],
				'name'    => $p['name'],
				'content' => '<p>' . $p['excerpt'] . '</p>',
				'excerpt' => $p['excerpt'],
			),
			array(
				'program_id'    => isset( $program_ids[ $p['program'] ] ) ? $program_ids[ $p['program'] ] : 0,
				'sessions'      => $p['sessions'],
				'price'         => $p['price'],
				'validity_days' => $p['days'],
				'featured'      => $p['featured'],
				'perks'         => $p['perks'],
			),
			$p['image'],
			$i + 1
		);
		$package_ids[ $p['slug'] ] = $id;
	}
	$log[] = count( $package_ids ) . ' paket hazır.';

	// Halls.
	$halls = array(
		array( 'slug' => 'merkez-basketbol-salonu', 'name' => 'Merkez Basketbol Salonu', 'sport' => 'Basketbol', 'court' => 'Kort 1', 'capacity' => 24, 'price' => 1200, 'size' => '28 × 15 m', 'referee' => 1, 'image' => 'hall-basket.jpg', 'excerpt' => 'Profesyonel parke zeminli, 24 kişilik basketbol salonu.', 'features' => "Profesyonel parke\nElektronik skorboard\nSoyunma odası\nHakem hizmeti" ),
		array( 'slug' => 'cok-amacli-salon-a', 'name' => 'Çok Amaçlı Salon A', 'sport' => 'Voleybol / Futsal', 'court' => 'Salon A', 'capacity' => 18, 'price' => 900, 'size' => '24 × 12 m', 'referee' => 1, 'image' => 'hall-multi.jpg', 'excerpt' => 'Voleybol ve futsal için dönüştürülebilir salon.', 'features' => "Dönüştürülebilir zemin\nFile ve direk seti\nSes sistemi\nHakem hizmeti" ),
		array( 'slug' => 'antrenman-studyosu', 'name' => 'Antrenman Stüdyosu', 'sport' => 'Fonksiyonel Antrenman', 'court' => 'Stüdyo', 'capacity' => 12, 'price' => 600, 'size' => '12 × 8 m', 'referee' => 0, 'image' => 'hall-studio.jpg', 'excerpt' => 'Fonksiyonel antrenman ve küçük grup dersleri için stüdyo.', 'features' => "Aynalı duvar\nFonksiyonel ekipman\nSes sistemi\nKlima" ),
		array( 'slug' => 'kuzey-basketbol-salonu', 'name' => 'Kuzey Basketbol Salonu', 'sport' => 'Basketbol', 'court' => 'Kort 2', 'capacity' => 20, 'price' => 1100, 'size' => '28 × 15 m', 'referee' => 1, 'image' => 'hall-basket.jpg', 'excerpt' => 'İkinci basketbol kortu; antrenman ve maç organizasyonlarına uygundur.', 'features' => "Profesyonel parke\nElektronik skorboard\nSoyunma odası\nHakem hizmeti" ),
	);
	$hall_ids = array();
	foreach ( $halls as $i => $h ) {
		$att = sn_import_demo_image( $h['image'], $h['name'] );
		$id  = sn_seed_post(
			'sn_hall',
			array(
				'slug'    => $h['slug'],
				'name'    => $h['name'],
				'content' => '<p>' . $h['excerpt'] . ' Salon, saatlik rezervasyona açıktır. Hakem hizmeti opsiyonel olarak eklenebilir.</p>',
				'excerpt' => $h['excerpt'],
			),
			array(
				'sport'        => $h['sport'],
				'court_no'     => $h['court'],
				'capacity'     => $h['capacity'],
				'hourly_price' => $h['price'],
				'size'         => $h['size'],
				'referee'      => $h['referee'],
				'features'     => $h['features'],
				'gallery'      => $att ? array( $att ) : array(),
			),
			$h['image'],
			$i + 1
		);
		$hall_ids[ $h['slug'] ] = $id;
	}
	$log[] = count( $hall_ids ) . ' salon hazır.';

	// Equipment.
	$equipment = array(
		array( 'slug' => 'olimpik-dambil-seti', 'name' => 'Olimpik Dambıl Seti', 'model' => 'dumbbell', 'brand' => 'SPOR NATION Pro', 'specs' => '1–50 kg · krom kaplı', 'image' => 'equip-dumbbell.jpg', 'excerpt' => 'Tek parça döküm gövde, kaymaz tutuş.' ),
		array( 'slug' => 'olimpik-halter-bari', 'name' => 'Olimpik Halter Barı', 'model' => 'barbell', 'brand' => 'SPOR NATION Pro', 'specs' => '20 kg bar · 300 kg kapasite', 'image' => 'equip-barbell.jpg', 'excerpt' => 'Yüksek dayanımlı çelik, hassas rulmanlar.' ),
		array( 'slug' => 'kettlebell-serisi', 'name' => 'Kettlebell Serisi', 'model' => 'kettlebell', 'brand' => 'SPOR NATION Pro', 'specs' => '4–48 kg · tek döküm', 'image' => 'equip-kettlebell.jpg', 'excerpt' => 'Fonksiyonel kuvvet için geniş ağırlık aralığı.' ),
		array( 'slug' => 'kosu-bandi', 'name' => 'Koşu Bandı', 'model' => 'treadmill', 'brand' => 'SPOR NATION Pro', 'specs' => '0–25 km/s · %15 eğim', 'image' => 'equip-treadmill.jpg', 'excerpt' => 'Şok emici zemin ve programlanabilir eğim.' ),
		array( 'slug' => 'slam-topu', 'name' => 'Slam Topu', 'model' => 'ball', 'brand' => 'SPOR NATION Pro', 'specs' => '5–30 kg · dayanıklı PVC', 'image' => 'equip-ball.jpg', 'excerpt' => 'Patlayıcı güç ve core çalışmaları için.' ),
		array( 'slug' => 'ayarlanabilir-bench', 'name' => 'Ayarlanabilir Bench', 'model' => 'bench', 'brand' => 'SPOR NATION Pro', 'specs' => '0–90° · 300 kg kapasite', 'image' => 'equip-bench.jpg', 'excerpt' => 'Çok açılı, sağlam ve kaymaz yüzey.' ),
	);
	$equipment_ids = array();
	foreach ( $equipment as $i => $e ) {
		$equipment_ids[ $e['slug'] ] = sn_seed_post(
			'sn_equipment',
			array(
				'slug'    => $e['slug'],
				'name'    => $e['name'],
				'content' => '<p>' . $e['excerpt'] . '</p>',
				'excerpt' => $e['excerpt'],
			),
			array(
				'model' => $e['model'],
				'brand' => $e['brand'],
				'specs' => $e['specs'],
			),
			$e['image'],
			$i + 1
		);
	}
	$log[] = count( $equipment_ids ) . ' ekipman hazır.';

	// Amenities.
	$amenities = array(
		array( 'slug' => 'soyunma-odalari', 'name' => 'Soyunma Odaları', 'icon' => 'user', 'short' => 'Geniş duş alanları ve kişisel dolaplarla konforlu hazırlık.', 'content' => '<p>Ferah soyunma odaları, sıcak su duşları ve günlük kullanım dolapları.</p>' ),
		array( 'slug' => 'sauna-buhar', 'name' => 'Sauna ve Buhar Odası', 'icon' => 'heart', 'short' => 'Antrenman sonrası kaslarını rahatlat, toparlanmayı hızlandır.', 'content' => '<p>Kuru sauna ve buhar odası, antrenman sonrası toparlanma için üyelerimize açıktır.</p>' ),
		array( 'slug' => 'kilitli-dolaplar', 'name' => 'Kilitli Dolaplar', 'icon' => 'lock', 'short' => 'Eşyalarını güvenle bırak, antrenmanına odaklan.', 'content' => '<p>Günlük ve aylık kiralanabilir kilitli dolaplar.</p>' ),
		array( 'slug' => 'erisilebilir-tesis', 'name' => 'Erişilebilir Tesis', 'icon' => 'accessibility', 'short' => 'Basamaksız giriş, asansör ve erişilebilir ıslak alanlar.', 'content' => '<p>Tesisimiz tekerlekli sandalye erişimine uygun olarak tasarlandı.</p>' ),
		array( 'slug' => 'otopark', 'name' => 'Ücretsiz Otopark', 'icon' => 'hall', 'short' => 'Üyeler için kapalı otoparkta 2 saat ücretsiz park.', 'content' => '<p>Kapalı otopark, güvenlik kamerası ve engelli park alanları.</p>' ),
		array( 'slug' => 'kafe-dinlenme', 'name' => 'Kafe ve Dinlenme', 'icon' => 'users', 'short' => 'Antrenman öncesi ve sonrası sağlıklı atıştırmalıklar.', 'content' => '<p>Protein ağırlıklı menü, kahve ve dinlenme alanı.</p>' ),
	);
	$amenity_ids = array();
	foreach ( $amenities as $i => $a ) {
		$amenity_ids[ $a['slug'] ] = sn_seed_post(
			'sn_amenity',
			array(
				'slug'    => $a['slug'],
				'name'    => $a['name'],
				'content' => $a['content'],
				'excerpt' => $a['short'],
			),
			array(
				'icon'  => $a['icon'],
				'short' => $a['short'],
			),
			'',
			$i + 1
		);
	}
	$log[] = count( $amenity_ids ) . ' olanak hazır.';

	// Menus.
	$menu_name = 'Ana Menü';
	$menu      = wp_get_nav_menu_object( $menu_name );
	$menu_id   = $menu ? (int) $menu->term_id : (int) wp_create_nav_menu( $menu_name );
	if ( $menu_id && ! is_wp_error( $menu_id ) ) {
		sn_menu_item( $menu_id, 'page', isset( $page_ids['anasayfa'] ) ? $page_ids['anasayfa'] : 0, 'Ana Sayfa' );
		sn_menu_item( $menu_id, 'custom', get_post_type_archive_link( 'sn_program' ), 'Programlar' );
		sn_menu_item( $menu_id, 'custom', get_post_type_archive_link( 'sn_trainer' ), 'Eğitmenler' );
		sn_menu_item( $menu_id, 'custom', get_post_type_archive_link( 'sn_hall' ), 'Salonlar' );
		sn_menu_item( $menu_id, 'page', isset( $page_ids['tesis'] ) ? $page_ids['tesis'] : 0, 'Tesis' );
		sn_menu_item( $menu_id, 'page', isset( $page_ids['uyelik'] ) ? $page_ids['uyelik'] : 0, 'Üyelik' );
		sn_menu_item( $menu_id, 'page', isset( $page_ids['iletisim'] ) ? $page_ids['iletisim'] : 0, 'İletişim' );

		$footer_name = 'Alt Menü';
		$footer      = wp_get_nav_menu_object( $footer_name );
		$footer_id   = $footer ? (int) $footer->term_id : (int) wp_create_nav_menu( $footer_name );
		if ( $footer_id && ! is_wp_error( $footer_id ) ) {
			sn_menu_item( $footer_id, 'page', isset( $page_ids['hesabim'] ) ? $page_ids['hesabim'] : 0, 'Hesabım' );
			sn_menu_item( $footer_id, 'page', isset( $page_ids['pt-randevu'] ) ? $page_ids['pt-randevu'] : 0, 'PT Randevusu' );
			sn_menu_item( $footer_id, 'page', isset( $page_ids['salon-rezervasyon'] ) ? $page_ids['salon-rezervasyon'] : 0, 'Salon Rezervasyonu' );
			sn_menu_item( $footer_id, 'page', isset( $page_ids['erisilebilirlik'] ) ? $page_ids['erisilebilirlik'] : 0, 'Erişilebilirlik' );
			sn_menu_item( $footer_id, 'page', isset( $page_ids['uyelik-kosullari'] ) ? $page_ids['uyelik-kosullari'] : 0, 'Üyelik Koşulları' );
			sn_menu_item( $footer_id, 'page', isset( $page_ids['kvkk-aydinlatma-metni'] ) ? $page_ids['kvkk-aydinlatma-metni'] : 0, 'KVKK' );
			sn_menu_item( $footer_id, 'page', isset( $page_ids['iletisim'] ) ? $page_ids['iletisim'] : 0, 'İletişim' );

			$locations = get_theme_mod( 'nav_menu_locations', array() );
			$locations['primary'] = $menu_id;
			$locations['footer']  = $footer_id;
			set_theme_mod( 'nav_menu_locations', $locations );
		}
	}
	$log[] = 'Menüler hazır.';

	// Demo member.
	$demo = get_user_by( 'email', 'uye@spornation.local' );
	if ( ! $demo ) {
		$user_id = wp_create_user( 'demo-uye', 'Uye!2026', 'uye@spornation.local' );
		if ( ! is_wp_error( $user_id ) ) {
			wp_update_user(
				array(
					'ID'           => $user_id,
					'first_name'   => 'Demo',
					'last_name'    => 'Üye',
					'display_name' => 'Demo Üye',
					'role'         => 'sn_member',
				)
			);
			update_user_meta( $user_id, 'sn_phone', '+90 555 000 00 00' );
			update_user_meta( $user_id, 'sn_member_since', current_time( 'Y-m-d' ) );
			$demo = get_user_by( 'id', $user_id );
			$log[] = 'Demo üye oluşturuldu (uye@spornation.local / Uye!2026).';
		}
	}

	if ( $demo && ! empty( $package_ids['donusum-paketi'] ) ) {
		$has_package = false;
		foreach ( sn_user_packages( $demo->ID ) as $row ) {
			if ( (int) $row['package_id'] === (int) $package_ids['donusum-paketi'] ) {
				$has_package = true;
			}
		}
		if ( ! $has_package ) {
			$assigned = sn_assign_package( $demo->ID, $package_ids['donusum-paketi'], 'Demo paketi.' );
			if ( ! is_wp_error( $assigned ) ) {
				$log[] = 'Demo üyeye Dönüşüm Paketi atandı.';
			}
		}

		$existing = sn_get_bookings( 'pt', array( 'user_id' => $demo->ID, 'limit' => 1 ) );
		if ( ! $existing && ! empty( $trainer_ids['mert-kaya'] ) ) {
			global $wpdb;
			$today  = current_time( 'Y-m-d' );
			$next   = new DateTime( $today, wp_timezone() );
			$next->modify( 'next monday' );
			$date   = $next->format( 'Y-m-d' );
			$row_id = 0;
			foreach ( sn_user_packages( $demo->ID ) as $row ) {
				if ( (int) $row['package_id'] === (int) $package_ids['donusum-paketi'] ) {
					$row_id = (int) $row['id'];
				}
			}
			$now = current_time( 'mysql' );
			$wpdb->insert(
				$wpdb->prefix . 'sn_pt_bookings',
				array(
					'user_id'           => $demo->ID,
					'trainer_id'        => $trainer_ids['mert-kaya'],
					'program_id'        => 0,
					'package_id'        => $package_ids['donusum-paketi'],
					'member_package_id' => $row_id,
					'booking_date'      => $date,
					'start_time'        => '10:00:00',
					'end_time'          => '11:00:00',
					'seats'             => 1,
					'status'            => 'pending',
					'credit_used'       => 0,
					'notes'             => 'Demo randevu — onaylayarak paket kredisinin düştüğünü test edebilirsiniz.',
					'created_at'        => $now,
					'updated_at'        => $now,
				),
				array( '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%d', '%s', '%d', '%s', '%s', '%s' )
			);
			$log[] = 'Demo PT randevusu oluşturuldu: ' . sn_format_date( $date ) . ' 10:00.';
		}
	}

	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'sn_core_db_version', SN_CORE_VERSION );
	flush_rewrite_rules();
	$log[] = 'Kalıcı bağlantılar yenilendi.';

	return $log;
}

/**
 * WP-CLI command: wp sn setup
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'sn setup',
		function () {
			$log = sn_run_setup();
			foreach ( $log as $line ) {
				WP_CLI::log( '✓ ' . $line );
			}
			WP_CLI::success( 'SPOR NATION kurulumu tamamlandı.' );
		}
	);
}
