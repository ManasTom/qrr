<?php
// Simplified version of phpqrcode/qrlib.php
define('QR_ECLEVEL_L', 'L');

class QRcode {
    public static function png($text, $outfile = false, $level = 'L', $size = 3, $margin = 4) {
        $api = "https://api.qrserver.com/v1/create-qr-code/?size=" . (100 + $size * 20) . "x" . (100 + $size * 20) . "&data=" . urlencode($text);
        readfile($api);
    }
}
?>