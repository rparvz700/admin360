<?php

namespace App\Console\Commands;

use App\Models\ElectricityMeter;
use App\Models\PropertiesBuilding;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Insert-only import of Electricity Meter master data from Excel.
 *
 * The Excel "Vendor Code" column holds the building code and is matched against
 * properties_building.code. Rows whose code matches no building, or more than
 * one building, are skipped. Existing data is never updated or deleted.
 *
 * Dry run by default; pass --commit to write.
 */
class ImportElectricityMeters extends Command
{
    protected $signature = 'meters:import
        {file=public/media/import/Electricity_meter_data.xlsx : Path to the Excel file}
        {--commit : Actually insert rows (otherwise dry run)}
        {--skip-rows=328 : Comma-separated Excel row numbers to skip}';

    protected $description = 'Insert electricity meters from Excel, mapping Vendor Code to building code (insert-only)';

    // Excel column indexes
    private const C_SITE = 0, C_METER = 1, C_TYPE = 2, C_PROVIDER = 3, C_AUTHORITY = 4,
        C_PAYMENT = 5, C_OWNER = 6, C_CODE = 9, C_CONSUMER = 10, C_DUE = 11,
        C_LOAD = 12, C_OFFPEAK = 13, C_PEAK = 14, C_NOTES = 15, C_ACTIVE = 16;

    public function handle(): int
    {
        $path = base_path($this->argument('file'));
        if (!is_file($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }

        $skipRows = array_filter(array_map('intval', explode(',', (string) $this->option('skip-rows'))));
        $commit = (bool) $this->option('commit');

        $rows = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);
        array_shift($rows); // header

        // Building lookup by code (non-deleted only, via SoftDeletes scope if present)
        $buildings = PropertiesBuilding::query()->get(['id', 'code', 'site_name'])
            ->groupBy(fn ($b) => trim((string) $b->code));

        $toInsert = [];
        $report = ['inserted' => [], 'no_match' => [], 'ambiguous' => [], 'invalid' => [], 'duplicate' => [], 'manual_skip' => []];
        $seen = [];

        foreach ($rows as $i => $r) {
            $excelRow = $i + 2;
            if (!array_filter($r, fn ($v) => $v !== null && trim((string) $v) !== '')) {
                continue; // blank row
            }

            $site = $this->str($r[self::C_SITE]);
            $code = $this->str($r[self::C_CODE]);
            $meterNo = $this->str($r[self::C_METER]);
            $label = "row {$excelRow} [{$code}] {$site} / meter {$meterNo}";

            if (in_array($excelRow, $skipRows, true)) {
                $report['manual_skip'][] = $label;
                continue;
            }
            if ($code === null || !$buildings->has($code)) {
                $report['no_match'][] = $label;
                continue;
            }
            if ($buildings[$code]->count() > 1) {
                $report['ambiguous'][] = $label . ' -> buildings #' . $buildings[$code]->pluck('id')->implode(', #');
                continue;
            }
            $building = $buildings[$code]->first();

            $type = $this->mapType($r[self::C_TYPE]);
            if ($meterNo === null || $type === null) {
                $report['invalid'][] = $label . ' (missing meter number or unknown type "' . $r[self::C_TYPE] . '")';
                continue;
            }

            $key = $building->id . '|' . $meterNo;
            $exists = isset($seen[$key]) || ElectricityMeter::withTrashed()
                ->where('building_id', $building->id)->where('meter_number', $meterNo)->exists();
            if ($exists) {
                $report['duplicate'][] = $label;
                continue;
            }
            $seen[$key] = true;

            $due = is_numeric($r[self::C_DUE]) ? (int) $r[self::C_DUE] : null;
            $active = strtolower((string) $this->str($r[self::C_ACTIVE]));

            $toInsert[] = [
                'meter_number'         => $meterNo,
                'meter_type'           => $type,
                'provider_name'        => $this->str($r[self::C_PROVIDER], 100),
                'authority_name'       => $this->str($r[self::C_AUTHORITY], 100),
                'payment_process'      => $this->str($r[self::C_PAYMENT], 50),
                'meter_owner'          => $this->str($r[self::C_OWNER], 50),
                'building_id'          => $building->id,
                'consumer_no'          => $this->str($r[self::C_CONSUMER], 100),
                'due_date_day'         => ($due >= 1 && $due <= 31) ? $due : null,
                'sanctioned_load_kw'   => is_numeric($r[self::C_LOAD]) ? $r[self::C_LOAD] : null,
                'unit_charge_offpeak'  => is_numeric($r[self::C_OFFPEAK]) ? $r[self::C_OFFPEAK] : null,
                'unit_charge_peak'     => is_numeric($r[self::C_PEAK]) ? $r[self::C_PEAK] : null,
                'meter_location_notes' => $this->str($r[self::C_NOTES], 255),
                'is_active'            => !in_array($active, ['no', 'n', 'false', '0'], true), // blank => active
            ];
            $report['inserted'][] = "{$label} -> building #{$building->id} {$building->site_name} ({$type})";
        }

        $this->printReport($report, $commit);

        if (!$commit) {
            $this->warn('DRY RUN: nothing was written. Re-run with --commit to insert ' . count($toInsert) . ' meter(s).');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($toInsert) {
            foreach ($toInsert as $data) {
                ElectricityMeter::create($data); // insert only
            }
        });
        $this->info('Committed: inserted ' . count($toInsert) . ' meter(s).');

        return self::SUCCESS;
    }

    private function mapType($raw): ?string
    {
        $t = strtolower(trim((string) $raw));
        if ($t === '') return null;
        if (str_contains($t, 'prepaid')) return 'prepaid';
        if (str_contains($t, 'sub')) return 'postpaid_sub';
        if (str_contains($t, 'postpaid') || in_array($t, ['beftn', 'bank challan', 'pay order'], true)) return 'postpaid_main';
        return null;
    }

    private function str($v, ?int $max = null): ?string
    {
        if ($v === null) return null;
        if (is_float($v) && floor($v) == $v) $v = number_format($v, 0, '', '');
        $s = trim((string) $v);
        if ($s === '') return null;
        return $max ? mb_substr($s, 0, $max) : $s;
    }

    private function printReport(array $report, bool $commit): void
    {
        $titles = [
            'inserted'    => $commit ? 'INSERTED' : 'WILL INSERT',
            'ambiguous'   => 'SKIPPED - code matches multiple buildings',
            'manual_skip' => 'SKIPPED - excluded by --skip-rows',
            'invalid'     => 'SKIPPED - invalid data',
            'duplicate'   => 'SKIPPED - meter already exists for building',
            'no_match'    => 'SKIPPED - no building with this code',
        ];
        foreach ($titles as $k => $title) {
            $this->line('');
            $this->info("== {$title}: " . count($report[$k]));
            if ($k !== 'no_match' || $this->output->isVerbose()) {
                foreach ($report[$k] as $line) $this->line('  ' . $line);
            }
        }
        $this->line('(use -v to list the no-match rows)');
    }
}
