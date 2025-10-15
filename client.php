<?php

// Example path to local file (about 100MB)
$filePath = __DIR__ . '/hello.csv';

$apiKey = 'secret123';

// Validate API key
if (!isset($_GET['api_key']) || $_GET['api_key'] !== $apiKey) {
    http_response_code(401);
    echo "Unauthorized";
    exit;
}

// Validate file
if (!file_exists($filePath)) {
    http_response_code(404);
    echo "File not found";
    exit;
}
$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
if ($extension !== 'txt') {
    http_response_code(403);
    echo "Only .txt files are allowed";
    exit;
}

// ✅ Serve the actual file content
header('Content-Type: text/plain');
header('Content-Length: ' . filesize($filePath));
header('X-Filename: ' . basename($filePath)); // 👈 add filename hint
readfile($filePath);
exit;
