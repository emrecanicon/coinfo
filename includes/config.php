<?php
/**
 * includes/config.php — Merkezi yapılandırma (tek kaynak)
 *
 * Backend (FastAPI) adresi ve istemci zaman aşımları YALNIZCA burada tanımlanır.
 * Adresi değiştirmek için ya aşağıdaki varsayılanı düzenle ya da Apache/XAMPP ortam değişkeni tanımla:
 *     SetEnv COINFO_API_URL "http://localhost:8000/api"
 * Değerler header.php içinde JS tarafına `COINFO_CONFIG` olarak aktarılır (bkz. coinfo_js_config()).
 */

if (!defined('COINFO_API_URL')) {
    $envUrl = getenv('COINFO_API_URL');
    define('COINFO_API_URL', rtrim(($envUrl !== false && $envUrl !== '') ? $envUrl : 'http://localhost:8000/api', '/'));
}

/** İstemci tarafı (tarayıcı) ayarları. Süreler milisaniyedir. */
function coinfo_client_config()
{
    return array(
        'baseUrl'         => COINFO_API_URL,   // FastAPI kök adresi (/api dahil)
        'analyzeTimeout'  => 8000,             // tek metin analizi
        'batchTimeout'    => 20000,            // toplu analiz
        'healthTimeout'   => 2500,             // sağlık kontrolü
        'healthInterval'  => 10000,            // sunucu AÇIKKEN sağlık kontrolü aralığı
        'offlineInterval' => 15000,            // sunucu KAPALIYKEN yeniden deneme aralığı
        'refreshInterval' => 30000,            // canlı duygu skorlarının yenilenme aralığı
        'marketInterval'  => 10000,            // canlı fiyat / ticker yenilenme aralığı
        'socialInterval'  => 15000,            // canlı sosyal akış (Reddit/X) yenilenme aralığı
        'signalInterval'  => 30000,            // algoritmik sinyallerin yenilenme aralığı
        'staleAfter'      => 90000,            // canlı fiyat bu süreden uzun yenilenemezse mock'a dönülür
        'batchChunk'      => 30,               // toplu istekte parça boyutu (backend sınırı: COINFO_BATCH_LIMIT=64)
    );
}

/** JS'e aktarılacak sabit tanımı: const COINFO_CONFIG = {...}; */
function coinfo_js_config()
{
    $json = json_encode(coinfo_client_config(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    return '  const COINFO_CONFIG = ' . $json . ";\n";
}
