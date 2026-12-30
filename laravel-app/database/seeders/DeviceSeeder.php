<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DeviceSeeder extends Seeder
{
    public function run(): void
    {
        $codes = array_map('strval', array_keys(config('wiko.tokens', [])));
        $rows = json_decode(file_get_contents(base_path('../data-lokasi.json')), true, 512, JSON_THROW_ON_ERROR);
        $selected = [];
        foreach ($rows as $row) {
            $code = (string) ($row['id'] ?? '');
            if (!in_array($code, $codes, true)) {
                continue;
            }
            if (isset($selected[$code]) || trim($row['Nama Site'] ?? '') === '') {
                throw new RuntimeException("ID ganda atau nama kosong: $code");
            }
            $selected[$code] = $row;
        }
        if (count($codes) !== 13 || count($selected) !== 13) {
            throw new RuntimeException('Harus ada 13 perangkat. ID yang tidak ditemukan: '.implode(', ', array_diff($codes, array_keys($selected))));
        }
        DB::transaction(function () use ($selected) {
            $locations = new LocationSeeder();
            $breksi = $locations->breksi($selected);
            foreach ($selected as $key => $row) {
                $code = (string) $key;
                $device = DB::table('devices')->where('device_code', $code)->lockForUpdate()->first();
                $locationId = in_array($code, LocationSeeder::BREKSI, true)
                    ? $breksi
                    : $locations->resolve($row, $code, $device?->location_id);
                $values = [
                    'location_id' => $locationId,
                    'site_name' => $row['Nama Site'],
                    'legacy_name' => $row['Nama Site'],
                    'api_secret_ref' => "wiko.tokens.$code",
                    'updated_at' => now(),
                ];
                foreach ([
                    'WIRElESS/OPTIK' => 'connection_type',
                    'SN ONT' => 'ont_serial_number',
                    'ID PELANGGAN' => 'customer_code',
                    'IP LINK ONT' => 'ont_ip',
                    'IP ROUTER (MIKROTIK)' => 'router_address',
                    'NOdeMCU' => 'nodemcu_url',
                ] as $source => $field) {
                    $v = trim((string) ($row[$source] ?? ''));
                    $values[$field] = in_array($v, ['', '-'], true) ? null : $v;
                }
                if ($device) {
                    DB::table('devices')->where('id', $device->id)->update($values);
                } else {
                    DB::table('devices')->insert($values + ['device_code' => $code, 'created_at' => now()]);
                }
            }
        });
    }
}
