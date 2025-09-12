<?php
date_default_timezone_set('Asia/Jakarta'); // Set zona waktu Indonesia
$logFile = 'device_status.log';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Handle Clear All Logs (POST request)
if ($method === 'POST') {
    header('Content-Type: application/json');
    
    // Fungsi untuk menghapus semua log
    function clearAllLogs($logFile) {
        if (file_exists($logFile)) {
            // Buat backup sebelum dihapus (opsional)
            $backupFile = 'device_status_backup_' . date('Y-m-d_H-i-s') . '.log';
            copy($logFile, $backupFile);
            
            // Hapus semua isi file log
            file_put_contents($logFile, '');
            
            return [
                'success' => true,
                'message' => 'Semua log berhasil dihapus',
                'backup_created' => $backupFile,
                'cleared_at' => date('Y-m-d H:i:s')
            ];
        } else {
            return [
                'success' => false,
                'message' => 'File log tidak ditemukan'
            ];
        }
    }
    
    $result = clearAllLogs($logFile);
    echo json_encode($result);
    exit;
}

// Handle Get Server Time (GET request dengan parameter time=server)
if (isset($_GET['time']) && $_GET['time'] === 'server') {
    header('Content-Type: application/json');
    echo json_encode([
        'server_time' => date('Y-m-d H:i:s'),
        'timestamp' => time()
    ]);
    exit;
}

// Handle Get Logs (GET request) - kode yang sudah ada
header('Content-Type: application/json');
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = isset($_GET['per_page']) ? max(1, intval($_GET['per_page'])) : 20;

if (file_exists($logFile)) {
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $logs = [];
    foreach ($lines as $line) {
        // Format: [timestamp] [device_name] [status]
        if (preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}) (.+) (ONLINE|OFFLINE)$/', $line, $matches)) {
            $logs[] = [
                'timestamp' => $matches[1],
                'device' => $matches[2],
                'status' => $matches[3]
            ];
        }
    }
    $logs = array_reverse($logs); // terbaru di atas
    $total = count($logs);
    $totalPages = ceil($total / $perPage);
    $start = ($page - 1) * $perPage;
    $pagedLogs = array_slice($logs, $start, $perPage);
    echo json_encode([
        'logs' => $pagedLogs,
        'total' => $total,
        'total_pages' => $totalPages,
        'page' => $page,
        'per_page' => $perPage,
        'server_time' => date('Y-m-d H:i:s') // Tambahkan waktu server real time
    ]);
} else {
    echo json_encode([
        'logs' => [],
        'total' => 0,
        'total_pages' => 0,
        'page' => $page,
        'per_page' => $perPage,
        'server_time' => date('Y-m-d H:i:s') // Tambahkan waktu server real time
    ]);
}
