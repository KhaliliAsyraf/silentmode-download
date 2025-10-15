<?php

// assuming clients url already fetched from a secure source like database
$clients = [
    'client_1' => 'http://0.0.0.0:8001/client.php',
];

$apiKey = trim('secret123');
$downloadDir = __DIR__ . '/downloads';

// Create directory if not exists
if (!is_dir($downloadDir)) {
    mkdir($downloadDir, 0777, true);
}

// Get client_id from CLI or query
$clientId = $argv[1] ?? ($_GET['client_id'] ?? null);
if (!$clientId) {
    die("Usage: php server.php <client_id>\n");
}

if (!isset($clients[$clientId])) {
    die("Client not found: $clientId\n");
}

$url = $clients[$clientId] . '?api_key=' . $apiKey;
echo $url . PHP_EOL;
$savePath = $downloadDir . '/' . $clientId . '_file.bin';

echo "Downloading file from $clientId...\n";

// Create temp file for body
$tmpFile = tempnam(sys_get_temp_dir(), 'dl_');
if ($tmpFile === false) {
    die("Failed to create temp file\n");
}
$fp = fopen($tmpFile, 'w+');
if ($fp === false) {
    unlink($tmpFile);
    die("Failed to open temp file for writing\n");
}

$headers = []; // will be populated by header callback

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_FILE, $fp);            // write body to file pointer
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_FAILONERROR, true);    // treat HTTP >=400 as errors
curl_setopt($ch, CURLOPT_TIMEOUT, 0);           // no timeout (or set appropriate)
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // for local testing; enable in prod
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

// capture header lines (executed per header line)
curl_setopt($ch, CURLOPT_HEADERFUNCTION,
    function ($curl, $headerLine) use (&$headers) {
        // headerLine contains trailing \r\n
        $len = strlen($headerLine);
        $parts = explode(':', $headerLine, 2);
        if (count($parts) == 2) {
            $name = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            // store the header (last wins)
            $headers[$name] = $value;
        }
        return $len;
    }
);

// Execute
$execResult = curl_exec($ch);
$curlErrno = curl_errno($ch);
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
fclose($fp);

// Handle errors from cURL or HTTP
if ($execResult === false || $curlErrno !== 0) {
    unlink($tmpFile);
    die("cURL error ($curlErrno): $curlError\n");
}
if ($httpCode >= 400) {
    unlink($tmpFile);
    die("HTTP error from client: HTTP $httpCode\n");
}

// Validate file content
$fileSize = filesize($tmpFile);
if ($fileSize === 0 || $fileSize === false) {
    unlink($tmpFile);
    die("Downloaded file is empty or missing\n");
}

// Validate MIME type (real content)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $tmpFile);
finfo_close($finfo);

if ($mimeType !== 'text/plain') {
    unlink($tmpFile);
    die("Security error: Expected text/plain, got: {$mimeType}\n");
}

// Determine final filename
$origFilename = null;
if (!empty($headers['x-filename'])) {
    // trust X-Filename header value but sanitize
    $origFilename = basename($headers['x-filename']);
    // ensure .txt extension
    if (strtolower(pathinfo($origFilename, PATHINFO_EXTENSION)) !== 'txt') {
        // reject if client lied about extension
        unlink($tmpFile);
        die("Security error: client-provided filename extension is not .txt\n");
    }
} else {
    // fallback: timestamped name
    $origFilename = 'unknown_' . date('Ymd_His') . '.txt';
}

$finalName = date('Ymd_') . $clientId . '.txt';
$finalPath = rtrim($downloadDir, '/\\') . '/' . $finalName;

// ensure we don't overwrite existing file accidentally (optional)
$counter = 0;
$baseFinalPath = $finalPath;
while (file_exists($finalPath)) {
    $counter++;
    $finalPath = preg_replace('/(\.[^.]+)$/', "_{$counter}$1", $baseFinalPath);
}

// move temp file to final destination
if (!rename($tmpFile, $finalPath)) {
    unlink($tmpFile);
    die("Failed to move downloaded file to final destination\n");
}

echo "✅ File downloaded successfully\n";
echo "Original filename (client): {$origFilename}\n";
echo "Saved as: {$finalName}\n";
echo "Path: {$finalPath}\n";
echo "Size: {$fileSize} bytes\n";