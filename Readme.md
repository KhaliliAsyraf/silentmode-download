# PHP Client–Server File Download System

A lightweight demonstration of how a **cloud-hosted server** can **request and download files from on-premise clients** (e.g., restaurant terminals) using **pure PHP and cURL** — no frameworks required.

This example ensures:
- The **server** initiates the download.
- The **client** automatically serves a `.txt` file from its directory.
- Only `.txt` files are allowed (for security).
- The downloaded file is stored under `/downloads` on the server.

---

## 🧩 Project Structure

```
project/
├── client.php # Client endpoint serving the file
├── hello.txt # Sample text file on the client
├── server.php # Server that requests and downloads the file
└── downloads/ # Folder where server saves downloaded files
```


---

## ⚙️ Requirements

- PHP 8.0+  
- cURL enabled in PHP (`php -m | grep curl`)
- Both **server** and **client** must be network-accessible to each other

---

## 🚀 How It Works

1. Each client hosts a PHP script (`client.php`) that exposes an HTTP endpoint.  
   When accessed, it **serves a `.txt` file** from the same directory.

2. The cloud server runs `server.php`, which:
   - Sends a **GET request** to the client’s endpoint using cURL.
   - Receives the raw file content.
   - Verifies it’s a valid `.txt` file.
   - Saves it under `downloads/` with a safe filename.

---

## 🖥️ Setup Instructions

### 1️⃣ Client Setup

On the on-premise machine:

1. Place these files:

- client.php
- hello.txt

in the same directory.

2. Start the local PHP server:
```bash
php -S 0.0.0.0:8001 client.php
```

3. Test it on your browser. You should see the contents of hello.txt.


### 2️⃣ Server Setup

On the cloud server:

1. Run the script:
```bash
- php server.php client_1
("client_1" stand for client ID argument)
```


Expected output:
```
✅ File downloaded successfully
Original filename (client): hello.txt
Saved as: 20251015_client_1.txt
Path: /project/downloads/20251015_client_1.txt
Size: 42 bytes
```

## 🔐 Security Features

 - Only .txt files are served by the client.

- MIME type validation (text/plain) on the server before saving.

- Sanitized filenames — no arbitrary paths accepted.

- Files saved under downloads/ directory only.

