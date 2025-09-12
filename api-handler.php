<?php
// Data lokasi
$locations = [
    [
        "id" => "CL000003",
        "name" => "Pasar Beringharjo",
        "alias" => "Pasar Beringharjo",
        "api_url" => "http://10.253.64.28/",
        "api_token" => "4dsn32ioao"
    ],
    [
        "id" => "WCC-RW8SOROSUTAN",
        "name" => "Angkringan Bu Indah",
        "alias" => "Angkringan Bu Indah",
        "api_url" => "http://111.92.166.185:6362/admin/api/dashboard?query=1739408346177",
        "api_token" => "toov0v52ds"
    ],
    [
        "id" => "WIFI-COIN-RT001RW003JAGALAN",
        "name" => "Kedai Nan-nin",
        "alias" => "Kedai Nan-nin",
        "api_url" => "http://111.92.166.185:6364/admin/api/dashboard?query=1756700041008",
        "api_token" => "f5bv156zww"
    ],
    [
        "id" => "tanpaID-1",
        "name" => "Warmindo Pandawa 2",
        "alias" => "Warmindo Pandawa 2",
        "api_url" => "http://172.16.100.100:8254/admin/api/dashboard?query=1756111947876",
        "api_token" => "pg4bkri6dc",
    ],
    [
        "id" => "146145112051",
        "name" => "Breksi 1",
        "alias" => "Breksi 1",
        "api_url" => "http://111.92.166.185:6441/admin/api/dashboard?query=1739408870831",
        "api_token" => "kd9kt5r05c"
    ],
    [
        "id" => "146145112051-2",
        "name" => "Breksi 2",
        "alias" => "Breksi 2",
        "api_url" => "http://111.92.166.185:6442/admin/api/dashboard?query=1739408948754",
        "api_token" => "j40qpc3ajk"
    ],
    [
        "id" => "146145112051-3",
        "name" => "Breksi 3",
        "alias" => "Breksi 3",
        "api_url" => "http://111.92.166.185:6443/admin/api/dashboard?query=1739409689454",
        "api_token" => "0oix116eww",
    ],
    [
        "id" => "JP003296",
        "name" => "Lapangan Karang",
        "alias" => "Lapangan Karang",
        "api_url" => "http://111.92.166.185:6366/admin/api/dashboard?query=1739409515203",
        "api_token" => "79ib6sagwg",
    ],
    [
        "id" => "tanpaID-2",
        "name" => "Lapangan Jambidan",
        "alias" => "Lapangan Jambidan",
        "api_url" => "http://111.92.166.134:8254/admin/api/dashboard?query=1739409598065",
        "api_token" => "niulr1eosg",
    ],
    [
        "id" => "JP003544",
        "name" => "Kota gede",
        "alias" => "Pendopo Kajengan",
        "api_url" => "http://111.92.166.185:6367/admin/api/dashboard?query=1739409826165",
        "api_token" => "saxgku71xc",
    ],
    [
        "id" => "JSS-ALUN2-KIDUL",
        "name" => "Alkid",
        "alias" => "Alkid",
        "api_url" => "http://10.119.2.20:8254/admin/api/dashboard?query=1739410022743",
        "api_token" => "2css8c3ok0",
    ],
    [
        "id" => "LM003833",
        "name" => "Krapyak",
        "alias" => "Krapyak",
        "api_url" => "http://111.92.166.185:6369/admin/api/dashboard?query=1739410081218",
        "api_token" => "ed75wfbj6o",
    ],
    [
        "id" => "JP000879",
        "name" => "Lesehan Anugrah",
        "alias" => "Lesehan Anugrah",
        "api_url" => "http://111.92.166.185:6370/admin/api/dashboard?query=1739410211094",
        "api_token" => "xoiooidzcw",
    ],
    [
        "id" => "LM004094",
        "name" => "Angkringan Sobo",
        "alias" => "Angkringan Sobo",
        "api_url" => "http://111.92.166.185:6371/admin/api/dashboard?query=1739756118379",
        "api_token" => "cuidbuf2j4",
    ],
    [
        "id" => "LM004293",
        "name" => "Warmindo Pak Ndut",
        "alias" => "Warmindo Pak Ndut",
        "api_url" => "http://111.92.166.185:6372/admin/api/dashboard?query=1740024607738",
        "api_token" => "4cki6f5idc",
    ],
    [
        "id" => "LM004731",
        "name" => "Pasar Ngasem",
        "alias" => "Pasar Ngasem",
        "api_url" => "http://10.249.131.6:8254/admin/api/dashboard?query=1748916484399",
        "api_token" => "ux4ja6nomo",
    ],
    [
        "id" => "XM004738",
        "name" => "Stasiun Tugu",
        "alias" => "Stasiun Tugu",
        "api_url" => "http://111.92.166.185:6373/admin/api/dashboard?query=1751956210120",
        "api_token" => "0lp32u765c"
    ]
];

// --- Inisialisasi file status dan logging ---
$logFile = 'device_status.log';
$lastStatusFile = 'device_status_last.json';

// Ambil status terakhir dari file (jika ada)
$lastStatus = [];
if (file_exists($lastStatusFile)) {
    $lastStatus = json_decode(file_get_contents($lastStatusFile), true);
    if (!is_array($lastStatus)) $lastStatus = [];
}

// Array untuk menyimpan hasil
$results = [];
$multiCurl = curl_multi_init();
$curlArray = [];

foreach ($locations as $location) {
    $curlArray[$location["name"]] = curl_init($location["api_url"]);
    curl_setopt($curlArray[$location["name"]], CURLOPT_TIMEOUT, 10);  // Set max wait time per request
    curl_setopt($curlArray[$location["name"]], CURLOPT_CONNECTTIMEOUT, 5); // Set connection timeout
    curl_setopt($curlArray[$location["name"]], CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curlArray[$location["name"]], CURLOPT_HTTPHEADER, [
        "X-TOKEN: {$location['api_token']}",
        "Accept: application/json",
        "Authorization: Bearer {$location['api_token']}"
    ]);
    curl_multi_add_handle($multiCurl, $curlArray[$location["name"]]);
}

// Execute all requests simultaneously
$running = null;
do {
    $status = curl_multi_exec($multiCurl, $running);
    if ($status === CURLM_CALL_MULTI_PERFORM) {
        continue;
    }
    curl_multi_select($multiCurl); // Prevent 100% CPU usage
} while ($running);

// Fetch responses
foreach ($locations as $location) {
    $response = curl_multi_getcontent($curlArray[$location["name"]]);
    curl_multi_remove_handle($multiCurl, $curlArray[$location["name"]]);
    curl_close($curlArray[$location["name"]]);

    // Parse response (JSON or fallback to |)
    $data = json_decode($response, true);
    if ($data === null) {
        $data = explode("|", $response);
    }

    // Default values
    $total_sales = null;
    $current_sales = null;
    $customer_served = null;

    // Check if data is valid
    if (is_array($data) && count($data) >= 4) {
        $total_sales = $data[1];
        $current_sales = $data[2];
        $customer_served = $data[3];
    }

    $isOnline = !($total_sales === null && $current_sales === null && $customer_served === null);
    $status = $isOnline ? 'ONLINE' : 'OFFLINE';
    
    // Get last status time
    $lastStatusTime = date('Y-m-d H:i:s');
    if (isset($lastStatus[$location["name"]]['timestamp'])) {
        $lastStatusTime = $lastStatus[$location["name"]]['timestamp'];
    }
    
    // Format status dengan timestamp untuk status OFFLINE
    $displayStatus = $status;
    if ($status === 'OFFLINE') {
        $timestamp = isset($lastStatus[$location["name"]]['timestamp']) ? 
            $lastStatus[$location["name"]]['timestamp'] : $lastStatusTime;
        $displayStatus = "Mati (Terakhir aktif: " . $timestamp . ")";
    } else {
        $displayStatus = "Hidup";
    }
    
    $results[] = [
        "id" => $location["id"],
        "name" => $location["name"],
        "total_sales" => $total_sales,
        "current_sales" => $current_sales,
        "customer_served" => $customer_served,
        "detail_url" => $location["detail_url"] ?? null,
        "status" => $displayStatus,
        "last_status_change" => $lastStatusTime
    ];
}

curl_multi_close($multiCurl);

// Array untuk status sekarang dan timestamp
$currentStatus = [];
$currentStatusWithTime = [];

// Proses hasil dan logging
// Pastikan timezone di-set sebelum pemanggilan date()
date_default_timezone_set('Asia/Jakarta');
foreach ($results as $result) {
    $device = $result['name'];
    $isOnline = !(
        $result['total_sales'] === null &&
        $result['current_sales'] === null &&
        $result['customer_served'] === null
    );
    $statusNow = $isOnline ? 'ONLINE' : 'OFFLINE';
    $timestamp = date('Y-m-d H:i:s');
    $currentStatus[$device] = $statusNow;
    
    // Ambil timestamp terakhir dari status sebelumnya jika ada
    $lastTimestamp = isset($lastStatus[$device]['timestamp']) ? $lastStatus[$device]['timestamp'] : $timestamp;
    
    $currentStatusWithTime[$device] = [
        'status' => $statusNow,
        'timestamp' => ($statusNow !== (isset($lastStatus[$device]['status']) ? $lastStatus[$device]['status'] : $statusNow)) ? $timestamp : $lastTimestamp
    ];
    $last = isset($lastStatus[$device]['status']) ? $lastStatus[$device]['status'] : null;
    if ($last !== $statusNow) {
        // Status berubah, catat ke log dengan waktu yang lebih akurat
        $timestamp = date('Y-m-d H:i:s'); // Sudah Asia/Jakarta
        $logLine = "$timestamp $device $statusNow\n";
        file_put_contents($logFile, $logLine, FILE_APPEND);
        
        // Log tambahan untuk debugging (opsional)
        error_log("Device status changed: $device from $last to $statusNow at $timestamp");
        
        // Tambahkan log ke api.log untuk monitoring
        $apiLogLine = date('Y-m-d H:i:s') . " - Device $device changed from $last to $statusNow\n";
        file_put_contents('api.log', $apiLogLine, FILE_APPEND);
    }
}
// Simpan status sekarang untuk perbandingan berikutnya
file_put_contents($lastStatusFile, json_encode($currentStatusWithTime));

echo json_encode($results, JSON_PRETTY_PRINT);

