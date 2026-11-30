<?php

/**
 * Downloads a product photo for every product and fills field_images.
 * Usage: ddev drush php:script add_product_images.php
 * Products that already have a photo are skipped. Per product 2 URLs: the second is a fallback.
 */

use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;

$images = [
  'Garmin Forerunner 265' => ['https://www.garmin.com.sg/m/sg/g/products/Forerunner265-white-pd-02-lg.jpg', 'https://www.garmin.co.id/m/id/g/products/Forerunner265-white-pd-02-lg.jpg'],
  'Garmin Forerunner 970' => ['https://www.garmin.com.sg/m/sg/g/products/forerunner-970-whitestone-cf-lg.jpg', 'https://www.garmin.co.id/m/id/g/products/forerunner-970-gray-cf-xl.jpg'],
  'Garmin Forerunner 570' => ['https://www.garmin.co.id/m/id/g/products/forerunner-570-42white-cf-xl.jpg', 'https://www.garmin.com.tw/m/tw/g/products/forerunner-570-47-black-cf-lg.jpg'],
  'Garmin Fenix 9' => ['https://www.uhrenschmuck24.ch/media/catalog/product/img/1/image/650x650/g/a/garmin-fenix-9-pro-inreach-51mm-titan-graphit-753759370312-178766464339.jpg', 'https://m.media-amazon.com/images/I/71xutZ-wSnL._AC_.jpg'],
  'Garmin Venu 4' => ['https://www.garmin.com.sg/m/sg/g/products/venu-4-41-bone-cf-lg.jpg', 'https://www.uhrenschmuck24.ch/media/catalog/product/img/1/image/1080x1080/g/a/garmin-venu-4-41mm-beige-lunargold-0753759342845-175827516553.jpg'],
  'Garmin Instinct 3 AMOLED' => ['https://www.garmin.com.my/m/my/g/products/instinct-3-amoled-50-black-cf-lg.jpg', 'https://www.garmin.com.my/m/my/g/products/instinct-3-amoled-45-blue-cf-lg.jpg'],
  'Polar Vantage V3' => ['https://store-co.polar.com/cdn/shop/files/polar_vantage_v3_frontright_sunrise_apricot_analog_watch_widgets_1200x1200.png?v=1709151740', 'https://s13emagst.akamaized.net/products/64670/64669889/images/res_67455e610de6f6759acd0b37695d4edb.png'],
  'Polar Grit X2 Pro' => ['https://store-co.polar.com/cdn/shop/files/polar_grit-x2-pro_stone-gray_front_compass-bearing-locked.png?v=1711488989', 'https://shop.zweirad-stadler.de/out/pictures/master/product/1/polar-grit-x2-pro-outdoor-multisport-smartwatch-grau-2024-316303-a.jpg'],
  'Polar Pacer Pro' => ['https://cdn.idealo.com/folder/Product/201919/4/201919442/s1_produktbild_max/polar-pacer-pro-snow-white.jpg', 'https://www.keskisenkello.fi/media/catalog/product/cache/06635160dcd4e24b1116a1d89485a986/p/o/polar-pacer-pro_backleft-snow-white.jpg'],
  'Amazfit Balance 3' => ['https://www.androidauthority.com/wp-content/uploads/2026/06/amazfit-balance-3-render.jpeg', 'https://wifihifi.com/wp-content/uploads/2026/06/amazfit-Balance-3-_-Global-_-Standard-Rendering-_R45-%C2%B0-_Stainless-Steel-1600x1627.jpg'],
  'Amazfit T-Rex 3 Pro' => ['https://amazfit.hk/cdn/shop/files/A2444BlackGold-4.png?v=1757496876&width=1800', 'https://m.media-amazon.com/images/I/71udm2yMPRL._AC_SL1500_.jpg'],
  'Amazfit Active 3 Premium' => ['https://amazfit.com.sg/cdn/shop/files/Active_3_Premium_97d66e0c-6a86-45f3-898d-efcd6da8cd73.png?v=1776136324', 'https://amazfit.hk/cdn/shop/files/A2559Silver-3.png?v=1772181025&width=1400'],
  'Google Pixel Watch 5' => ['https://pisces.bbystatic.com/image2/BestBuy_US/images/products/efd8f950-1544-4f21-96fc-c51415384909.jpg', 'https://m-cdn.phonearena.com/images/phones/85923-940/Google-Pixel-Watch-5-41mm.jpg'],
  'Apple Watch Series 12' => ['https://www.dagimarket.com/2009429-large_default/apple-watch-series-11-gps-46mm-jet-black-aluminium-case-with-black-sport-band-s-m.jpg', 'https://cdn.idealo.com/folder/Product/207672/0/207672078/s1_produktbild_max/apple-watch-series-11-gps-46mm-aluminium-jet-black-sport-band-black-m-l.jpg'],
  'Apple Watch Ultra 4' => ['https://cdn.hstatic.net/products/200000348419/apple-wacth-ultra-3-natural-day-ocean-band-gia-re-tai-vender_f69cbc219b1644baba7d221acc18ce85_master.png', 'https://cellmart.pk/wp-content/uploads/2025/09/apple-watch-ultra-3-natural-milanese-cellmart.png'],
  'Apple Watch SE 3' => ['https://lmt-web.mstatic.lv/eshop/35647/1-apple-watch-se-3-gps-44mm-midnight-aluminium-case-with-midnight-sport-band.png', 'https://m.media-amazon.com/images/I/71YdE55GwjL._AC_SL1500_.jpg'],
  'Garmin HRM 600' => ['https://www.garmin.com.my/m/my/g/products/hrm-600-pd-01-lg.jpg', 'https://ph.garmin.com/m/ph/g/products/hrm-600-cf-lg.jpg'],
  'Polar H10' => ['https://s13emagst.akamaized.net/products/18979/18978218/images/res_123dd00f171ea228112800bc29a69627.jpg', 'https://cdn.compareproducts.nl/products/resizes/product/463965_1569370227.2267.png'],
  'Garmin QuickFit 22 Silicone Band' => ['https://www.uhrenschmuck24.ch/media/catalog/product/img/1/image/1080x1080/g/a/garmin-quickfit-silikonarmband-hellgrau-22mm-0753759283513-172500295822.jpg', 'https://cdn.idealo.com/folder/Product/202044/6/202044606/s1_produktbild_gross/garmin-quickfit-22-watch-strap-silicone-white-010-13111-02.jpg'],
  'Apple Sport Band (46 mm)' => ['https://greenprice.kz/image/catalog/Tovary/20098556/MXM83ref_AV1.jpg', 'https://media.ldlc.com/r1600/ld/products/00/06/06/71/LD0006067179_0006067182.jpg'],
];

$dir = 'public://products';
\Drupal::service('file_system')->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY);
$storage = \Drupal::entityTypeManager()->getStorage('commerce_product');

foreach ($images as $title => $urls) {
  $product = current($storage->loadByProperties(['title' => $title]));
  if (!$product) { echo "Niet gevonden: $title\n"; continue; }
  if (!$product->get('field_images')->isEmpty()) { echo "Heeft al een foto: $title\n"; continue; }
  foreach ($urls as $url) {
    try {
      $data = (string) \Drupal::httpClient()->get($url, ['headers' => ['User-Agent' => 'Mozilla/5.0'], 'timeout' => 20])->getBody();
    }
    catch (\Exception $e) { echo "  download mislukt, volgende: $url\n"; continue; }
    $ext = preg_match('/\.(png|jpe?g|webp)/i', $url, $m) ? strtolower($m[1]) : 'jpg';
    $name = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');
    $file = \Drupal::service('file.repository')->writeData($data, "$dir/$name.$ext", FileExists::Replace);
    $product->set('field_images', ['target_id' => $file->id(), 'alt' => $title]);
    $product->save();
    echo "OK: $title\n";
    continue 2;
  }
  echo "GEEN FOTO: $title\n";
}
