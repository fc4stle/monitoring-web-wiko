<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use RuntimeException;

// Helper for DeviceSeeder. A location has no unique legacy key of its own.
final class LocationSeeder
{
    public function resolve(array $row, string $code, ?int $id): int
    {
        $address = trim($row['Alamat'] ?? '');
        if ($address === '' || $address === '-') {
            throw new RuntimeException("Alamat kosong: $code");
        }
        foreach (['latitude' => 90, 'longitude' => 180] as $field => $limit) {
            if (!is_numeric($row[$field] ?? null) || abs($row[$field]) > $limit) {
                throw new RuntimeException("$field tidak valid: $code");
            }
        }
        $raw = trim($row['No Telp'] ?? '');
        $phone = null;
        if (!in_array($raw, ['', '-'], true)) {
            $raw = rawurldecode($raw);
            if (!preg_match('~(?:wa\.me/|[?&]phone=|^)\+?([0-9]{8,15})(?=[/?&#\s"\x27]|$)~i', $raw, $m)) {
                throw new RuntimeException("Periksa format No Telp: $code");
            }
            $phone = $m[1];
        }
        $pic = trim($row['Nama PIC'] ?? '');
        $values = [
            'address' => $address,
            'pic_name' => in_array($code, ['JP003544', 'JSS-ALUN2-KIDUL'], true)
                || in_array($pic, ['', '-'], true) ? null : $pic,
            'pic_phone' => $phone,
            'latitude' => round($row['latitude'], 7),
            'longitude' => round($row['longitude'], 7),
            'maps_url' => trim($row['Maps'] ?? '') ?: null,
            'updated_at' => now(),
        ];
        if ($id === null) {
            return DB::table('locations')->insertGetId($values + ['created_at' => now()]);
        }
        if (DB::table('devices')->where('location_id', $id)->count() !== 1) {
            throw new RuntimeException("Lokasi bersama perlu ditinjau: $code");
        }
        DB::table('locations')->where('id', $id)->update($values);
        return $id;
    }
}
