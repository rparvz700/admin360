<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetAttribute;
use App\Models\AssetAttributeValue;
use App\Models\AssetCategory;
use App\Models\Project;
use App\Models\PropertiesBuilding;
use App\Models\PropertiesFloor;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Settings;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Imports the asset register workbook (Air Conditioners & Fire Extinguishers).
 *
 * Not called from DatabaseSeeder on purpose. Run it explicitly:
 *
 *   Dry run (everything is done inside a transaction and then rolled back; the report is still written):
 *     ASSET_IMPORT_DRY_RUN=true php artisan db:seed --class=AssetImportSeeder
 *
 *   Real run:
 *     php artisan db:seed --class=AssetImportSeeder
 *
 *   Optional: ASSET_IMPORT_FILE=/absolute/path/to/file.xlsx
 *
 * Requires migration 2026_12_09_100000_allow_inactive_status_on_assets_table.
 *
 * How the workbook is mapped (the filled sheet does not follow the template exactly):
 *   - Air conditioners: "asset_name" holds "Air Conditioners" and "category_name" holds the AC type
 *     (Wall Mounted, Cassette, ...). Category = Air Conditioner, type -> "AC Type" attribute.
 *   - Fire extinguishers: "category_name" holds "Fire Extinguishers" and "asset_name" holds type + size
 *     ("Co2 5 Kg"). Category = Fire Extinguisher, "Extinguisher Type" + "Capacity (kg)" attributes.
 *   - Site Code is the source of truth for location (asset tags carry historic site prefixes).
 *     A suffix like "0304(3)" or "007 (3rd)" is read as a floor hint.
 *   - Floor: the site's only floor; else the floor matching the hint; else the floor whose project
 *     matches the asset's project; otherwise left empty and reported.
 *   - "0" is treated as an empty cell. Spelling variants of projects, brands and locations are merged.
 *   - Missing categories, attributes and projects are created. Existing assets (same tag) are updated,
 *     so the seeder can be re-run safely.
 *
 * Every row with a problem is written to storage/logs/asset-import-<timestamp>.csv.
 */
class AssetImportSeeder extends Seeder
{
    private const DEFAULT_FILE = 'Asset_import_template Air Con. & Fire Extringuishers.xlsx';

    /** Categories this import knows how to map, keyed by normalized singular name. */
    private const CATEGORIES = [
        'airconditioner' => [
            'name' => 'Air Conditioner',
            'aliases' => ['airconditioner', 'ac', 'aircondition'],
            'attributes' => [
                'type' => [
                    'name' => 'AC Type',
                    'aliases' => ['actype', 'type', 'mountingtype'],
                    'attribute_type' => 'select',
                ],
            ],
        ],
        'fireextinguisher' => [
            'name' => 'Fire Extinguisher',
            'aliases' => ['fireextinguisher', 'fireextinguiser', 'extinguisher'],
            'attributes' => [
                'type' => [
                    'name' => 'Extinguisher Type',
                    'aliases' => ['extinguishertype', 'type', 'agent', 'agenttype'],
                    'attribute_type' => 'select',
                ],
                'capacity' => [
                    'name' => 'Capacity (kg)',
                    'aliases' => ['capacitykg', 'capacity', 'weight', 'weightkg', 'size'],
                    'attribute_type' => 'number',
                ],
            ],
        ],
    ];

    private const AC_TYPES = [
        'wallmounted' => 'Wall Mounted',
        'cassette' => 'Cassette',
        'floormounted' => 'Floor Mounted',
        'floorstanding' => 'Floor Mounted',
        'vrfsystem' => 'VRF System',
        'vrf' => 'VRF System',
    ];

    private const EXTINGUISHER_TYPES = [
        'co2' => 'CO2',
        'abc' => 'ABC',
        'afffoam' => 'AFF Foam',
        'affffoam' => 'AFF Foam',
        'foam' => 'AFF Foam',
        'dcp' => 'DCP',
        'water' => 'Water',
    ];

    /** Project spelling variants (normalized key => canonical key). */
    private const PROJECT_ALIASES = [
        'infosakrar' => 'infosarkar',
        'infosarker' => 'infosarkar',
    ];

    /** Preferred display name when a project has to be created. */
    private const PROJECT_DISPLAY = [
        'scomm' => 'SComm',
        'infosarkar' => 'Info Sarkar',
    ];

    /** Preferred spelling for some locations (lowercase key => display). */
    private const LOCATION_DISPLAY = [
        'pop room' => 'POP Room',
        'pop' => 'POP',
    ];

    private const ALLOWED_STATUSES = ['active', 'inactive', 'repair', 'retired'];

    private bool $dryRun = false;
    private array $report = [];
    private array $stats = [
        'rows' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0,
        'floor_linked' => 0, 'floor_missing' => 0, 'parent_linked' => 0,
        'categories_created' => 0, 'attributes_created' => 0, 'projects_created' => 0,
        'attribute_values' => 0,
    ];

    // Lookups
    private array $categories = [];      // normalized key => AssetCategory
    private array $attributes = [];      // "categoryId|slot" => AssetAttribute
    private array $projects = [];        // canonical key => project id
    private array $projectDisplay = [];  // canonical key => display name (from file)
    private array $buildingsByKey = [];  // site key => [building ids]
    private array $floorsByBuilding = []; // building id => [[id, label, number, project_id]]
    private array $brandDisplay = [];
    private array $locationDisplay = [];
    private array $assetIdsByTag = [];

    public function run(): void
    {
        $this->dryRun = filter_var(env('ASSET_IMPORT_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN);

        $file = $this->resolveFile();
        if (!$file) {
            return;
        }

        if (!$this->statusConstraintReady()) {
            $this->command?->error("assets.status does not allow 'inactive' yet. Run the migration "
                . "2026_12_09_100000_allow_inactive_status_on_assets_table first.");
            return;
        }

        $this->command?->info(($this->dryRun ? '[DRY RUN] ' : '') . "Reading {$file}");

        // Keep cells in memory: the app's Excel config caches cells in the database cache store.
        Settings::setCache(null);

        $spreadsheet = IOFactory::load($file);
        $assetSheet = $spreadsheet->getSheetByName('Assets') ?? $spreadsheet->getActiveSheet();
        $assetRows = $this->readSheet($assetSheet->toArray(null, false, false, false));
        $attributeSheet = $spreadsheet->getSheetByName('Asset Attributes');
        $attributeRows = $attributeSheet ? $this->readSheet($attributeSheet->toArray(null, false, false, false)) : [];
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $assetSheet, $attributeSheet);

        if (!$assetRows) {
            $this->command?->warn('No asset rows found.');
            return;
        }

        $this->buildSpellingMaps($assetRows);
        $this->loadLookups();

        DB::beginTransaction();
        try {
            $parentLinks = [];
            $seenTags = [];

            foreach ($assetRows as $excelRow => $row) {
                $this->stats['rows']++;
                $tag = $this->tag($row['asset_tag'] ?? null);

                if ($tag === null) {
                    $this->skip($excelRow, '', 'ERROR', 'Missing asset tag');
                    continue;
                }
                if (isset($seenTags[strtolower($tag)])) {
                    $this->skip($excelRow, $tag, 'ERROR', 'Duplicate asset tag in file (first seen on row ' . $seenTags[strtolower($tag)] . ')');
                    continue;
                }
                $seenTags[strtolower($tag)] = $excelRow;

                try {
                    // Savepoint per row: one bad row does not abort the whole import.
                    $assetId = DB::transaction(fn() => $this->importRow($excelRow, $row, $tag, $parentLinks));
                    if ($assetId) {
                        $this->assetIdsByTag[strtolower($tag)] = $assetId;
                    }
                } catch (\Throwable $e) {
                    $this->stats['failed']++;
                    $this->note($excelRow, $tag, 'ERROR', 'Not imported: ' . $e->getMessage());
                    // The savepoint may have undone a category/project/attribute created for this row.
                    $this->loadCatalog();
                }
            }

            $this->linkParents($parentLinks);
            $this->importAttributeSheet($attributeRows);

            if ($this->dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command?->error('Import aborted, nothing was saved: ' . $e->getMessage());
            throw $e;
        }

        $this->printSummary($this->writeReport());
    }

    // ---------------------------------------------------------------------
    // Row import
    // ---------------------------------------------------------------------

    /** @return int|null the asset id, or null when the row was skipped */
    private function importRow(int $excelRow, array $row, string $tag, array &$parentLinks): ?int
    {
        // Category, name and attributes
        [$categoryKey, $assetName, $attributeValues, $categoryName] = $this->classify($excelRow, $tag, $row);
        $category = $this->category($categoryKey, $categoryName);

        // Project
        $projectId = $this->project($this->clean($row['project_name'] ?? null));

        // Site and floor
        $floorId = $this->floor($excelRow, $tag, $row, $projectId);

        // Status
        $status = strtolower((string) $this->clean($row['status'] ?? null));
        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            $this->note($excelRow, $tag, 'WARN', 'Unknown status "' . ($row['status'] ?? '') . '", set to active');
            $status = 'active';
        }

        $data = [
            'asset_tag' => $tag,
            'asset_name' => $assetName,
            'category_id' => $category->id,
            'brand' => $this->brand($row['brand'] ?? null),
            'model' => $this->clean($row['model'] ?? null),
            'serial_number' => $this->clean($row['serial_number'] ?? null),
            'purchase_date' => $this->date($excelRow, $tag, $row['purchase_date'] ?? null, 'purchase_date'),
            'warranty_expiry' => $this->date($excelRow, $tag, $row['warranty_expiry'] ?? null, 'warranty_expiry'),
            'floor_id' => $floorId,
            'location_within_floor' => $this->location($row['location_within_floor'] ?? null) ?? '',
            'status' => $status,
            'project_id' => $projectId,
        ];

        $asset = Asset::withTrashed()->where('asset_tag', $tag)->first();
        if ($asset && $asset->trashed()) {
            $this->skip($excelRow, $tag, 'WARN', 'An asset with this tag was deleted earlier; left untouched (restore it first to re-import)');
            return null;
        }

        if ($asset) {
            $asset->update($data);
            $this->stats['updated']++;
        } else {
            $asset = Asset::create($data);
            $this->stats['created']++;
        }

        foreach ($attributeValues as $slot => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $attribute = $this->attribute($category, $categoryKey, $slot);
            $this->saveAttributeValue($asset->id, $attribute, $value);
        }

        $parentTag = $this->tag($row['parent_asset_tag'] ?? null);
        if ($parentTag !== null) {
            $parentLinks[] = [$excelRow, $tag, $asset->id, $parentTag];
        }

        return $asset->id;
    }

    /**
     * Work out category, asset name and attribute values from the asset_name / category_name cells.
     *
     * @return array{0: string, 1: string, 2: array, 3: ?string}
     */
    private function classify(int $excelRow, string $tag, array $row): array
    {
        $nameCell = $this->clean($row['asset_name'] ?? null);
        $categoryCell = $this->clean($row['category_name'] ?? null);
        $nameKey = $this->categoryKeyFor($nameCell);
        $categoryKey = $this->categoryKeyFor($categoryCell);

        // Fire extinguisher: category column is the category, name column is "<type> <size> kg".
        if ($categoryKey === 'fireextinguisher' || ($nameKey === 'fireextinguisher' && $categoryKey === null)) {
            $source = $categoryKey === 'fireextinguisher' ? $nameCell : null;
            [$type, $capacity] = $this->parseExtinguisher($source);
            if ($source !== null && $type === null) {
                $this->note($excelRow, $tag, 'WARN', 'Could not read extinguisher type/size from "' . $source . '"');
            }
            $name = trim(($type ?? '') . ' Fire Extinguisher' . ($capacity !== null ? " ({$capacity} kg)" : ''));

            return ['fireextinguisher', $name, ['type' => $type, 'capacity' => $capacity], null];
        }

        // Air conditioner: name column says "Air Conditioners", category column is the AC type.
        if ($nameKey === 'airconditioner') {
            $type = $this->acType($categoryCell);
            if ($categoryCell === null) {
                $this->note($excelRow, $tag, 'WARN', 'AC type is empty');
            }

            return ['airconditioner', $type ? "{$type} Air Conditioner" : 'Air Conditioner', ['type' => $type], null];
        }

        // Template-style air conditioner row: category column is the category.
        if ($categoryKey === 'airconditioner') {
            return ['airconditioner', $nameCell ?? 'Air Conditioner', [], null];
        }

        // Any other category: take it as written.
        if ($categoryCell === null) {
            throw new \RuntimeException('Category is empty');
        }
        $this->note($excelRow, $tag, 'INFO', 'Category "' . $categoryCell . '" is not an AC or Fire Extinguisher; imported as written');

        return ['other:' . $this->key($categoryCell), $nameCell ?? $categoryCell, [], $categoryCell];
    }

    private function parseExtinguisher(?string $text): array
    {
        if ($text === null) {
            return [null, null];
        }
        if (!preg_match('/^\s*(.*?)\s*([\d.]+)\s*kg\s*$/i', $text, $m)) {
            return [null, null];
        }
        $typeKey = $this->key($m[1]);
        $type = self::EXTINGUISHER_TYPES[$typeKey] ?? ($m[1] !== '' ? ucwords(strtolower($m[1])) : null);
        $capacity = rtrim(rtrim(number_format((float) $m[2], 2, '.', ''), '0'), '.');

        return [$type, $capacity];
    }

    private function acType(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return self::AC_TYPES[$this->key($value)] ?? ucwords(strtolower($value));
    }

    // ---------------------------------------------------------------------
    // Site / floor
    // ---------------------------------------------------------------------

    private function floor(int $excelRow, string $tag, array $row, ?int $projectId): ?int
    {
        [$siteKey, $floorHint, $rawSite] = $this->parseSite($row['site_code'] ?? null);
        $floorLabel = $this->clean($row['floor_label'] ?? null);

        if ($siteKey === null) {
            $this->stats['floor_missing']++;
            $this->note($excelRow, $tag, 'WARN', 'No site code; asset is not linked to a site');
            return null;
        }

        $buildingIds = $this->buildingsByKey[$siteKey] ?? [];
        if (count($buildingIds) !== 1) {
            $this->stats['floor_missing']++;
            $this->note($excelRow, $tag, 'WARN', count($buildingIds)
                ? "Site code \"{$rawSite}\" matches " . count($buildingIds) . ' buildings; asset is not linked to a site'
                : "Site code \"{$rawSite}\" not found in buildings; asset is not linked to a site");
            return null;
        }

        $floors = $this->floorsByBuilding[$buildingIds[0]] ?? [];
        if (!$floors) {
            $this->stats['floor_missing']++;
            $this->note($excelRow, $tag, 'WARN', "Site \"{$rawSite}\" has no floors; asset is not linked to a site");
            return null;
        }

        $pick = function (array $candidates) {
            $this->stats['floor_linked']++;
            return $candidates[0]['id'];
        };

        // 1. Explicit floor label in the file
        if ($floorLabel !== null) {
            $wanted = $this->key($floorLabel);
            $byLabel = array_values(array_filter($floors, fn($f) => $this->key($f['label']) === $wanted));
            if (count($byLabel) === 1) {
                return $pick($byLabel);
            }
            $number = $this->floorNumber($floorLabel);
            $byNumber = array_values(array_filter($floors, fn($f) => $number !== null && $f['number'] === $number));
            if (count($byNumber) === 1) {
                return $pick($byNumber);
            }
            $this->note($excelRow, $tag, 'WARN', "Floor \"{$floorLabel}\" not found at site \"{$rawSite}\"");
        }

        // 2. Only one floor at the site
        if (count($floors) === 1) {
            if ($floorHint !== null && $floors[0]['number'] !== null && $floors[0]['number'] !== $floorHint) {
                $this->note($excelRow, $tag, 'INFO', "Site code says floor {$floorHint} but the site's only floor is \"{$floors[0]['label']}\"; used it");
            }
            return $pick($floors);
        }

        // 3. Floor hint in the site code, e.g. 0304(3)
        if ($floorHint !== null) {
            $byHint = array_values(array_filter($floors, fn($f) => $f['number'] === $floorHint));
            if (count($byHint) === 1) {
                return $pick($byHint);
            }
            $this->note($excelRow, $tag, 'INFO', "Floor hint {$floorHint} from site code \"{$rawSite}\" does not match one floor");
        }

        // 4. Floor whose project matches the asset's project
        if ($projectId !== null) {
            $byProject = array_values(array_filter($floors, fn($f) => (int) $f['project_id'] === $projectId));
            if (count($byProject) === 1) {
                return $pick($byProject);
            }
        }

        $this->stats['floor_missing']++;
        $labels = implode(', ', array_map(fn($f) => $f['label'], $floors));
        $this->note($excelRow, $tag, 'WARN', "Site \"{$rawSite}\" has several floors ({$labels}) and the right one is unclear; floor left empty");

        return null;
    }

    /** @return array{0: ?string, 1: ?int, 2: ?string} [site key, floor hint, raw text] */
    private function parseSite($value): array
    {
        $raw = $this->clean($value);
        if ($raw === null) {
            return [null, null, null];
        }

        $hint = null;
        $base = $raw;
        if (preg_match('/^(.*?)\s*\(\s*(\d+)\s*(?:st|nd|rd|th)?\s*\)\s*$/i', $raw, $m)) {
            $base = $m[1];
            $hint = (int) $m[2];
        }

        $key = $this->siteKey($base);

        return [$key === '' ? null : $key, $hint, $raw];
    }

    private function siteKey(?string $code): string
    {
        $key = $this->key((string) $code);
        if ($key !== '' && ctype_digit($key)) {
            $key = ltrim($key, '0');
            $key = $key === '' ? '0' : $key;
        }

        return $key;
    }

    private function floorNumber(?string $label): ?int
    {
        if ($label === null) {
            return null;
        }
        if (preg_match('/\bground\b|^\s*g\s*f?\s*$/i', $label)) {
            return 0;
        }

        return preg_match('/(\d+)/', $label, $m) ? (int) $m[1] : null;
    }

    // ---------------------------------------------------------------------
    // Category / attribute / project lookups (create when missing)
    // ---------------------------------------------------------------------

    private function categoryKeyFor(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $key = $this->singular($this->key($value));
        foreach (self::CATEGORIES as $categoryKey => $definition) {
            if (in_array($key, $definition['aliases'], true)) {
                return $categoryKey;
            }
        }

        return null;
    }

    private function category(string $categoryKey, ?string $nameAsWritten): AssetCategory
    {
        if (isset($this->categories[$categoryKey])) {
            return $this->categories[$categoryKey];
        }

        $name = self::CATEGORIES[$categoryKey]['name'] ?? $nameAsWritten;
        $category = AssetCategory::create([
            'category_name' => $name,
            'description' => 'Created by asset import',
        ]);
        $this->stats['categories_created']++;
        $this->note(0, '', 'INFO', "Created category \"{$name}\"");

        return $this->categories[$categoryKey] = $category;
    }

    private function attribute(AssetCategory $category, string $categoryKey, string $slot): AssetAttribute
    {
        $cacheKey = $category->id . '|' . $slot;
        if (isset($this->attributes[$cacheKey])) {
            return $this->attributes[$cacheKey];
        }

        $definition = self::CATEGORIES[$categoryKey]['attributes'][$slot];
        $existing = AssetAttribute::where('category_id', $category->id)->get()
            ->first(fn($a) => in_array($this->key($a->attribute_name), $definition['aliases'], true));

        if (!$existing) {
            $existing = AssetAttribute::create([
                'category_id' => $category->id,
                'attribute_name' => $definition['name'],
                'attribute_type' => $definition['attribute_type'],
                'options' => $definition['attribute_type'] === 'select' ? [] : null,
            ]);
            $this->stats['attributes_created']++;
            $this->note(0, '', 'INFO', "Created attribute \"{$definition['name']}\" on category \"{$category->category_name}\"");
        }

        return $this->attributes[$cacheKey] = $existing;
    }

    private function saveAttributeValue(int $assetId, AssetAttribute $attribute, string $value): void
    {
        // A select attribute must list the value, or the edit form cannot show it.
        if ($attribute->attribute_type === 'select') {
            $options = is_array($attribute->options) ? $attribute->options : [];
            $known = array_map(fn($o) => strtolower(trim((string) $o)), $options);
            $index = array_search(strtolower($value), $known, true);
            if ($index === false) {
                $options[] = $value;
                $attribute->options = array_values($options);
                $attribute->save();
            } else {
                $value = (string) $options[$index]; // reuse the existing spelling
            }
        }

        AssetAttributeValue::updateOrCreate(
            ['asset_id' => $assetId, 'attribute_id' => $attribute->id],
            ['value' => $value]
        );
        $this->stats['attribute_values']++;
    }

    private function project(?string $name): ?int
    {
        if ($name === null) {
            return null;
        }
        $key = $this->projectKey($name);
        if (isset($this->projects[$key])) {
            return $this->projects[$key];
        }

        $display = self::PROJECT_DISPLAY[$key] ?? $this->projectDisplay[$key] ?? $name;
        $project = Project::create([
            'name' => $display,
            'description' => 'Created by asset import',
            'status' => 1,
        ]);
        $this->stats['projects_created']++;
        $this->note(0, '', 'INFO', "Created project \"{$display}\"");

        return $this->projects[$key] = $project->id;
    }

    private function projectKey(string $name): string
    {
        $key = $this->key($name);

        return self::PROJECT_ALIASES[$key] ?? $key;
    }

    // ---------------------------------------------------------------------
    // Parents and the optional "Asset Attributes" sheet
    // ---------------------------------------------------------------------

    private function linkParents(array $links): void
    {
        foreach ($links as [$excelRow, $tag, $assetId, $parentTag]) {
            $parentId = $this->assetIdsByTag[strtolower($parentTag)]
                ?? Asset::where('asset_tag', $parentTag)->value('id');

            if (!$parentId || $parentId === $assetId) {
                $this->note($excelRow, $tag, 'WARN', "Parent asset \"{$parentTag}\" not found; no parent set");
                continue;
            }
            Asset::whereKey($assetId)->update(['parent_id' => $parentId]);
            $this->stats['parent_linked']++;
        }
    }

    private function importAttributeSheet(array $rows): void
    {
        foreach ($rows as $excelRow => $row) {
            $tag = $this->tag($row['asset_tag'] ?? null);
            $name = $this->clean($row['attribute_name'] ?? null);
            $value = $this->clean($row['value'] ?? null);
            if ($tag === null || $name === null || $value === null) {
                continue;
            }

            $asset = Asset::where('asset_tag', $tag)->first();
            if (!$asset) {
                $this->note($excelRow, $tag, 'WARN', "Asset Attributes sheet: asset not found for \"{$name}\"");
                continue;
            }

            $attribute = AssetAttribute::where('category_id', $asset->category_id)->get()
                ->first(fn($a) => $this->key($a->attribute_name) === $this->key($name))
                ?? tap(AssetAttribute::create([
                    'category_id' => $asset->category_id,
                    'attribute_name' => $name,
                    'attribute_type' => 'string',
                ]), fn() => $this->stats['attributes_created']++);

            $this->saveAttributeValue($asset->id, $attribute, $value);
        }
    }

    // ---------------------------------------------------------------------
    // Reading and cleaning
    // ---------------------------------------------------------------------

    private function resolveFile(): ?string
    {
        $candidates = array_filter([
            env('ASSET_IMPORT_FILE'),
            storage_path('app/imports/' . self::DEFAULT_FILE),
            public_path('media/import/' . self::DEFAULT_FILE),
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $this->command?->error('Import file not found. Looked in: ' . implode(', ', $candidates));

        return null;
    }

    private function statusConstraintReady(): bool
    {
        if (DB::getDriverName() !== 'pgsql') {
            return true;
        }
        $definition = DB::table('pg_constraint')
            ->whereRaw("conrelid = 'assets'::regclass")
            ->where('conname', 'assets_status_check')
            ->selectRaw('pg_get_constraintdef(oid) as def')
            ->value('def');

        return $definition === null || str_contains($definition, "'inactive'");
    }

    /** Turn raw sheet rows into [excel row number => [normalized header => value]]. */
    private function readSheet(array $raw): array
    {
        $headers = null;
        $rows = [];

        foreach ($raw as $index => $cells) {
            if ($headers === null) {
                $normalized = array_map(fn($h) => $this->header($h), $cells);
                if (in_array('asset_tag', $normalized, true)) {
                    $headers = $normalized;
                }
                continue;
            }
            if (!array_filter($cells, fn($v) => $v !== null && trim((string) $v) !== '')) {
                continue;
            }

            $row = [];
            foreach ($headers as $i => $header) {
                if ($header !== '') {
                    $row[$header] = $cells[$i] ?? null;
                }
            }
            $rows[$index + 1] = $row;
        }

        return $rows;
    }

    private function header($value): string
    {
        $header = strtolower(trim(str_replace('*', '', (string) $value)));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header);

        return trim($header, '_');
    }

    /** Trimmed string, or null for blank cells and the "0" placeholder. */
    private function clean($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return ($value === '' || $value === '0') ? null : $value;
    }

    private function tag($value): ?string
    {
        return $this->clean($value);
    }

    private function key(?string $value): string
    {
        return strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $value));
    }

    private function singular(string $key): string
    {
        return strlen($key) > 3 && str_ends_with($key, 's') ? substr($key, 0, -1) : $key;
    }

    private function date(int $excelRow, string $tag, $value, string $field): ?string
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }

        try {
            $date = is_numeric($value)
                ? Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))
                : Carbon::parse((string) $value);
        } catch (\Throwable $e) {
            $this->note($excelRow, $tag, 'WARN', "Unreadable {$field} \"{$value}\"; left empty");
            return null;
        }

        if ($date->year < 1990 || $date->greaterThan(now()->addYears($field === 'warranty_expiry' ? 20 : 1))) {
            $this->note($excelRow, $tag, 'WARN', "Unlikely {$field} {$date->toDateString()}; left empty");
            return null;
        }

        return $date->toDateString();
    }

    private function brand($value): ?string
    {
        $value = $this->clean($value);

        return $value === null ? null : ($this->brandDisplay[strtolower($value)] ?? $value);
    }

    private function location($value): ?string
    {
        $value = $this->clean($value);

        return $value === null ? null : ($this->locationDisplay[strtolower($value)] ?? $value);
    }

    /** Pick one spelling for values that differ only by case (most frequent wins). */
    private function buildSpellingMaps(array $rows): void
    {
        $count = function (string $column) use ($rows): array {
            $variants = [];
            foreach ($rows as $row) {
                $value = $this->clean($row[$column] ?? null);
                if ($value !== null) {
                    $variants[strtolower($value)][$value] = ($variants[strtolower($value)][$value] ?? 0) + 1;
                }
            }
            return array_map(function ($spellings) {
                arsort($spellings);
                return array_key_first($spellings);
            }, $variants);
        };

        $this->brandDisplay = array_map(
            // Single all-caps words like "GREE" read better as "Gree".
            fn($b) => preg_match('/^[A-Z]{4,}$/', $b) ? ucfirst(strtolower($b)) : $b,
            $count('brand')
        );
        $this->locationDisplay = array_merge($count('location_within_floor'), self::LOCATION_DISPLAY);

        foreach ($rows as $row) {
            $name = $this->clean($row['project_name'] ?? null);
            if ($name !== null) {
                $this->projectDisplay[$this->projectKey($name)][$name] = ($this->projectDisplay[$this->projectKey($name)][$name] ?? 0) + 1;
            }
        }
        $this->projectDisplay = array_map(function ($spellings) {
            arsort($spellings);
            return array_key_first($spellings);
        }, $this->projectDisplay);
    }

    private function loadLookups(): void
    {
        $this->loadCatalog();
        $this->loadSites();
    }

    /** Categories, attributes and projects: (re)loaded from the database. */
    private function loadCatalog(): void
    {
        $this->categories = [];
        $this->attributes = [];
        $this->projects = [];

        foreach (AssetCategory::all() as $category) {
            $key = $this->categoryKeyFor($category->category_name)
                ?? 'other:' . $this->key($category->category_name);
            $this->categories[$key] ??= $category;
        }

        foreach (Project::all(['id', 'name']) as $project) {
            $this->projects[$this->projectKey((string) $project->name)] ??= $project->id;
        }
    }

    private function loadSites(): void
    {
        foreach (PropertiesBuilding::all(['id', 'code', 'site_code']) as $building) {
            $keys = array_unique(array_filter([
                $this->siteKey($building->getRawOriginal('code')),
                $this->siteKey($building->getRawOriginal('site_code')),
            ]));
            foreach ($keys as $key) {
                $this->buildingsByKey[$key][] = $building->id;
            }
        }

        foreach (PropertiesFloor::all(['id', 'building_id', 'floor_label', 'project_id']) as $floor) {
            $this->floorsByBuilding[$floor->building_id][] = [
                'id' => $floor->id,
                'label' => (string) $floor->floor_label,
                'number' => $this->floorNumber($floor->floor_label),
                'project_id' => $floor->project_id,
            ];
        }
        foreach ($this->floorsByBuilding as &$floors) {
            usort($floors, fn($a, $b) => ($a['number'] ?? PHP_INT_MAX) <=> ($b['number'] ?? PHP_INT_MAX));
        }
    }

    // ---------------------------------------------------------------------
    // Reporting
    // ---------------------------------------------------------------------

    private function note(int $excelRow, string $tag, string $level, string $message): void
    {
        $this->report[] = [$excelRow ?: '', $tag, $level, $message];
    }

    private function skip(int $excelRow, string $tag, string $level, string $message): void
    {
        $this->stats['skipped']++;
        $this->note($excelRow, $tag, $level, $message);
    }

    private function writeReport(): string
    {
        $dir = storage_path('logs');
        $path = $dir . '/asset-import-' . now()->format('Ymd_His') . ($this->dryRun ? '-dryrun' : '') . '.csv';

        $handle = fopen($path, 'w');
        fputcsv($handle, ['excel_row', 'asset_tag', 'level', 'message']);
        foreach ($this->report as $line) {
            fputcsv($handle, $line);
        }
        fclose($handle);

        return $path;
    }

    private function printSummary(string $reportPath): void
    {
        $s = $this->stats;
        $levels = array_count_values(array_column($this->report, 2));

        $this->command?->newLine();
        $this->command?->info(($this->dryRun ? '[DRY RUN - nothing saved] ' : '') . 'Asset import finished');
        $this->command?->table(['Item', 'Count'], [
            ['Rows read', $s['rows']],
            ['Assets created', $s['created']],
            ['Assets updated', $s['updated']],
            ['Rows skipped', $s['skipped']],
            ['Rows failed', $s['failed']],
            ['Linked to a site floor', $s['floor_linked']],
            ['Not linked to a site floor', $s['floor_missing']],
            ['Parent links set', $s['parent_linked']],
            ['Attribute values saved', $s['attribute_values']],
            ['Categories created', $s['categories_created']],
            ['Attributes created', $s['attributes_created']],
            ['Projects created', $s['projects_created']],
            ['Report lines (ERROR / WARN / INFO)', ($levels['ERROR'] ?? 0) . ' / ' . ($levels['WARN'] ?? 0) . ' / ' . ($levels['INFO'] ?? 0)],
        ]);
        $this->command?->line("Report: {$reportPath}");
    }
}
