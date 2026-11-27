<?php

namespace App\Exports;

use App\Enums\LocationType;
use App\Models\Client;
use App\Models\Location;
use App\Support\Reporting\ReportCell;
use Illuminate\Support\Collection;

/**
 * Ekspor Master Data Client & Lokasi Site/Office PT SanMal.
 */
class ClientDirectoryExport
{
    private const CLIENT_HEADINGS = [
        'Kode Client',
        'Nama Client',
        'Telepon',
        'Alamat',
        'Jumlah Site',
        'Site Aktif',
        'Site Nonaktif',
        'Jumlah Proyek',
    ];

    private const LOCATION_HEADINGS = [
        'Tipe',
        'Client',
        'Nama Lokasi',
        'Alamat',
        'Link Peta',
        'Zona Waktu',
        'Status',
        'Jumlah Rekam Absensi',
    ];

    /**
     * @param  Collection<int, Client>  $clients
     * @param  Collection<int, Location>  $locations
     */
    public static function workbook(Collection $clients, Collection $locations): ReportWorkbook
    {
        $clientRows = [];
        foreach ($clients as $client) {
            $clientRows[] = [
                ReportCell::text($client->code),
                ReportCell::text($client->name),
                ReportCell::text($client->phone),
                ReportCell::text($client->address),
                new ReportNumberCell((int) ($client->locations_count ?? 0)),
                new ReportNumberCell((int) ($client->active_locations_count ?? 0)),
                new ReportNumberCell((int) ($client->inactive_locations_count ?? 0)),
                new ReportNumberCell((int) ($client->projects_count ?? 0)),
            ];
        }

        $locationRows = [];
        foreach ($locations as $location) {
            $locationRows[] = [
                $location->type === LocationType::Site ? 'Site' : 'Office',
                ReportCell::text($location->client?->name),
                ReportCell::text($location->name),
                ReportCell::text($location->address),
                $location->mapsUrl() ?? ReportCell::BLANK,
                ReportCell::text($location->timezone),
                $location->is_active ? 'Aktif' : 'Nonaktif',
                new ReportNumberCell((int) ($location->attendance_records_count ?? 0)),
            ];
        }

        return new ReportWorkbook(
            new ReportSheet('DaftarClient', self::CLIENT_HEADINGS, $clientRows),
            new ReportSheet('LokasiSiteOffice', self::LOCATION_HEADINGS, $locationRows, ['Link Peta']),
        );
    }
}
