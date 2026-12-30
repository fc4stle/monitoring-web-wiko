<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use RuntimeException;

// Helper for DeviceSeeder. A location has no unique legacy key of its own.
final class LocationSeeder
{
    public const BREKSI = ['146145112051', '146145112051-2'];

    // Only this approved pair shares a location. Called inside the device transaction.
    public function breksi(array $rows): int
    {
        [$a, $b] = self::BREKSI;
        if (!isset($rows[$a], $rows[$b])) {
            throw new RuntimeException('Pasangan Breksi tidak lengkap.');
        }
        foreach (['Alamat', 'Nama PIC', 'No Telp', 'latitude', 'longitude', 'Maps'] as $field) {
            if (($rows[$a][$field] ?? null) != ($rows[$b][$field] ?? null)) {
                throw new RuntimeException("Data Breksi berbeda: $field");
            }
        }
        $ids = DB::table('devices')->whereIn('device_code', self::BREKSI)
            ->lockForUpdate()->pluck('location_id', 'device_code')->all();
        $keep = $ids[$a] ?? $ids[$b] ?? null;
        $old = $ids[$b] ?? null;
        if ($old !== null && $old != $keep) {
            $fields = ['address', 'pic_name', 'pic_phone', 'latitude', 'longitude', 'maps_url'];
            $first = DB::table('locations')->where('id', $keep)->lockForUpdate()->first($fields);
            $second = DB::table('locations')->where('id', $old)->lockForUpdate()->first($fields);
            if (!$first || !$second || (array) $first !== (array) $second) {
                throw new RuntimeException('Lokasi Breksi di database berbeda. Periksa sebelum digabung.');
            }
            DB::table('devices')->where('device_code', $b)->update(['location_id' => $keep]);
            if (!DB::table('devices')->where('location_id', $old)->exists()) {
                DB::table('locations')->where('id', $old)->delete();
            }
        }
        return $this->resolve($rows[$a], $a, $keep);
    }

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
        if (DB::table('devices')->where('location_id', $id)
            ->whereNotIn('device_code', $code === self::BREKSI[0] ? self::BREKSI : [$code])->exists()) {
            throw new RuntimeException("Lokasi bersama perlu ditinjau: $code");
        }
        DB::table('locations')->where('id', $id)->update($values);
        return $id;
    }
}
