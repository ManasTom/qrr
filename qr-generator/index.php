<?php
$basePath = __DIR__ . "/database/data.json";
$requestURI = trim($_SERVER["REQUEST_URI"], "/");
$id = basename($requestURI);

// Block direct access to core files
$blocked = ['index.php', 'login.php', 'auth.php', 'logout.php', 'panell.php', 'delete.php', 'database', 'database/data.json'];
if (in_array($id, $blocked)) {
  exit("Direct access not allowed.");
}

if (!file_exists($basePath)) {
  http_response_code(500);
  exit("Database not found.");
}

$data = json_decode(file_get_contents($basePath), true);

if (!isset($data[$id])) {
  http_response_code(404);
  exit("QR not found.");
}

// Log the scan
$data[$id]["scans"] = ($data[$id]["scans"] ?? 0) + 1;
$data[$id]["userAgentData"][] = [
  "ip" => $_SERVER["REMOTE_ADDR"],
  "agent" => $_SERVER["HTTP_USER_AGENT"],
  "timestamp" => date("c")
];

file_put_contents($basePath, json_encode($data, JSON_PRETTY_PRINT));

// Redirect to actual destination
header("Location: " . $data[$id]["url"]);
exit();
?>
