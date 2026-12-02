<?php
/**
 * Tiga produk DUMMY: sederhana, variabel (ukuran x warna), stok terbatas.
 * Idempoten berdasarkan SKU. Hapus sebelum go-live.
 */

$category = function (string $name): int {
    $term = term_exists($name, 'product_cat') ?: wp_insert_term($name, 'product_cat');

    return (int) $term['term_id'];
};

// Foto placeholder dibuat lokal (tidak mengambil gambar orang lain).
$image = function (string $slug, array $rgb): int {
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $upload = wp_upload_dir();
    $path = $upload['path'] . "/dummy-$slug.jpg";
    $gd = imagecreatetruecolor(900, 1200);
    imagefill($gd, 0, 0, imagecolorallocate($gd, ...$rgb));
    imagestring($gd, 5, 400, 590, 'DUMMY', imagecolorallocate($gd, 40, 36, 34));
    imagejpeg($gd, $path, 82);
    $id = wp_insert_attachment(['post_mime_type' => 'image/jpeg', 'post_title' => "DUMMY $slug", 'post_status' => 'inherit'], $path);
    wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $path));

    return $id;
};

$base = function (WC_Product $p, string $name, string $sku, string $cat, array $rgb) use ($category, $image) {
    $p->set_name("[DUMMY] $name");
    $p->set_sku($sku);
    $p->set_status('publish');
    $p->set_description("Deskripsi DUMMY untuk $name. Akan diganti data asli klien.");
    $p->set_short_description('Produk contoh (DUMMY).');
    $p->set_category_ids([$category($cat)]);
    $p->set_image_id($image(strtolower($sku), $rgb));
    $p->set_weight('0.4');
    $p->set_length('30');
    $p->set_width('25');
    $p->set_height('4');
    $p->update_meta_data('_name_en', "[DUMMY] $name (EN)");
    $p->update_meta_data('_description_en', "DUMMY description for $name. To be replaced with real client data.");
};

if (! wc_get_product_id_by_sku('DUMMY-SCARF')) {
    $p = new WC_Product_Simple();
    $base($p, 'Pashmina Polos', 'DUMMY-SCARF', 'Hijab', [214, 199, 190]);
    $p->set_regular_price('89000');
    $p->set_manage_stock(true);
    $p->set_stock_quantity(50);
    $p->save();
}

if (! wc_get_product_id_by_sku('DUMMY-DRESS')) {
    $attributes = [];
    foreach (['Ukuran' => ['S', 'M', 'L'], 'Warna' => ['Hitam', 'Mocca']] as $name => $values) {
        $a = new WC_Product_Attribute();
        $a->set_name($name);
        $a->set_options($values);
        $a->set_visible(true);
        $a->set_variation(true);
        $attributes[] = $a;
    }
    $p = new WC_Product_Variable();
    $base($p, 'Gamis Siluet', 'DUMMY-DRESS', 'Gamis', [188, 170, 160]);
    $p->set_attributes($attributes);
    $p->save();
    foreach (['S', 'M', 'L'] as $size) {
        foreach (['Hitam', 'Mocca'] as $color) {
            $v = new WC_Product_Variation();
            $v->set_parent_id($p->get_id());
            $v->set_attributes(['ukuran' => $size, 'warna' => $color]);
            $v->set_sku("DUMMY-DRESS-$size-" . strtoupper($color));
            $v->set_regular_price('289000');
            $v->set_manage_stock(true);
            $v->set_stock_quantity($size === 'L' && $color === 'Mocca' ? 0 : 10);
            $v->save();
        }
    }
    WC_Product_Variable::sync($p->get_id());
}

if (! wc_get_product_id_by_sku('DUMMY-OUTER')) {
    $p = new WC_Product_Simple();
    $base($p, 'Outer Edisi Terbatas', 'DUMMY-OUTER', 'Outer', [160, 150, 145]);
    $p->set_regular_price('349000');
    $p->set_manage_stock(true);
    $p->set_stock_quantity(2);
    $p->save();
}

echo "Produk DUMMY siap.\n";
