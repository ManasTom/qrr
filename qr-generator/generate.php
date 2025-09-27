<?php
include 'phpqrcode/qrlib.php';

$data = $_GET['data'] ?? '';
$data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');

if (!empty($data)) {
    header('Content-Type: image/png');
    QRcode::png($data, false, QR_ECLEVEL_L, 6, 2);
    exit;
}
?>