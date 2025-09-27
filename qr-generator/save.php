<?php
$data = json_decode(file_get_contents("php://input"), true);
$file = __DIR__ . "/database/data.json";

if (!isset($data["id"]) || !isset($data["url"])) {
  http_response_code(400);
  exit("Invalid input.");
}

$db = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
$db[$data["id"]] = [
  "url" => $data["url"],
  "scans" => 0,
  "created" => date("c"),
  "userAgentData" => []
];

file_put_contents($file, json_encode($db, JSON_PRETTY_PRINT));
echo "Saved";
?>
