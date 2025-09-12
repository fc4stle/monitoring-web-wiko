<?php
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta'); // Pastikan zona waktu benar
$notes_file = 'notes.json';
if (!file_exists($notes_file)) file_put_contents($notes_file, '[]');
$notes = json_decode(file_get_contents($notes_file), true);
$method = $_SERVER['REQUEST_METHOD'];

function save_notes($notes, $file) {
  file_put_contents($file, json_encode($notes, JSON_PRETTY_PRINT));
}

function get_param($key) {
  if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    return $_GET[$key] ?? null;
  } else {
    $input = json_decode(file_get_contents('php://input'), true);
    return $input[$key] ?? null;
  }
}

$id = get_param('id');
if (!$id) {
  echo json_encode([]);
  exit;
}

if ($method === 'GET') {
  $result = array_values(array_filter($notes, function($n) use ($id) { return $n['id'] === $id; }));
  echo json_encode($result);
  exit;
}

if ($method === 'POST') {
  $input = json_decode(file_get_contents('php://input'), true);
  $text = trim($input['text'] ?? '');
  if (!$text) { echo json_encode(['error'=>'Teks kosong']); exit; }
  $note_id = uniqid('note_');
  $time = date('Y-m-d H:i:s'); // JAM REALTIME SERVER
  $notes[] = [ 'id'=>$id, 'note_id'=>$note_id, 'text'=>$text, 'time'=>$time ];
  save_notes($notes, $notes_file);
  echo json_encode(['success'=>true]);
  exit;
}

if ($method === 'PUT') {
  $input = json_decode(file_get_contents('php://input'), true);
  $note_id = $input['note_id'] ?? '';
  $text = trim($input['text'] ?? '');
  foreach ($notes as &$n) {
    if ($n['id'] === $id && $n['note_id'] === $note_id) {
      $n['text'] = $text;
      $n['time'] = date('Y-m-d H:i:s'); // JAM REALTIME SERVER
    }
  }
  save_notes($notes, $notes_file);
  echo json_encode(['success'=>true]);
  exit;
}

if ($method === 'DELETE') {
  $input = json_decode(file_get_contents('php://input'), true);
  $note_id = $input['note_id'] ?? '';
  $notes = array_values(array_filter($notes, function($n) use ($id, $note_id) {
    return !($n['id'] === $id && $n['note_id'] === $note_id);
  }));
  save_notes($notes, $notes_file);
  echo json_encode(['success'=>true]);
  exit;
}

echo json_encode(['error'=>'Metode tidak didukung']);