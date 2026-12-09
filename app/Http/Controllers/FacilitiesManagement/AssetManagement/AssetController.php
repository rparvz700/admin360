<?php

namespace App\Http\Controllers\FacilitiesManagement\AssetManagement;

use App\Helpers\Helpers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetAttribute;
use App\Models\AssetAttributeValue;
use App\Models\Location;
use App\Models\Project;
use App\Models\PropertiesBuilding;
use App\Models\TableSetting;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Contracts\DataTable;
use Yajra\DataTables\DataTables;

class AssetController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:asset-management|create-asset|edit-asset|delete-asset', ['only' => ['index', 'show', 'list', 'getHistory']]);
        $this->middleware('permission:create-asset', ['only' => ['create', 'store']]);
        $this->middleware('permission:edit-asset', ['only' => ['edit', 'update']]);
        $this->middleware('permission:delete-asset', ['only' => ['destroy']]);
    }

    // List all assets
    public function index(Request $request)
    {

        if ($request->ajax()) {
            $categoryName = $request->get('category_id');
            $categoryId = 'all';

            if ($categoryName && $categoryName !== 'all') {
                $category = AssetCategory::where('category_name', $categoryName)->first();

                if (!$category) {
                    return DataTables::of(Asset::query()->whereRaw('1 = 0'))
                        ->addIndexColumn()
                        ->with('dynamic_attributes', [])
                        ->make(true);
                }

                $categoryId = $category->id;
            }

            $attributes = [];
            if (is_numeric($categoryId)) {
                $attributes = \App\Models\AssetAttribute::where('category_id', $categoryId)->get();
            }

            $query = Asset::with(['category', 'floor.building.location', 'parent', 'project', 'attributeValues'])
                ->select('assets.*');

            if ($categoryId !== 'all') {
                $query->where('category_id', $categoryId);
            }

            $this->applyFilters($query, $request);

            $dash = '<span class="text-muted">-</span>';
            $text = fn($value) => ($value === null || $value === '') ? $dash : e($value);

            $dataTable = DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('category', fn($asset) => $text($asset->category->category_name ?? null))
                ->addColumn('project', fn($asset) => $text($asset->project->name ?? null))
                ->addColumn('building_floor', fn($asset) => $text($asset->floor->building->site_name ?? null))
                ->addColumn('site_code', fn($asset) => $text($asset->floor->building->code ?? null))
                ->addColumn('subcenter', fn($asset) => $text($asset->floor->building->location->subcenter ?? null))
                ->addColumn('floor', fn($asset) => $text($asset->floor->floor_label ?? null))
                ->addColumn('parent', fn($asset) => $asset->parent
                    ? e($asset->parent->asset_tag . ' - ' . $asset->parent->asset_name)
                    : $dash)
                ->editColumn('asset_tag', function ($asset) {
                    return '<a href="' . route('assets.show', $asset->id) . '" class="fw-semibold">' . e($asset->asset_tag) . '</a>'
                        . ($asset->asset_name ? '<div class="fs-xs text-muted">' . e($asset->asset_name) . '</div>' : '');
                })
                ->editColumn('location_within_floor', fn($asset) => $text($asset->location_within_floor))
                ->editColumn('brand', fn($asset) => $text($asset->brand))
                ->editColumn('model', fn($asset) => $text($asset->model))
                ->editColumn('serial_number', fn($asset) => $text($asset->serial_number))
                ->editColumn('purchase_date', fn($asset) => $asset->purchase_date
                    ? e(\Carbon\Carbon::parse($asset->purchase_date)->format('d M Y'))
                    : $dash)
                ->editColumn('warranty_expiry', function ($asset) use ($dash) {
                    if (!$asset->warranty_expiry) {
                        return $dash;
                    }
                    $expiry = \Carbon\Carbon::parse($asset->warranty_expiry)->startOfDay();
                    $today = now()->startOfDay();
                    $label = e($expiry->format('d M Y'));

                    if ($expiry->lt($today)) {
                        return '<span class="text-danger" title="Warranty expired">' . $label . '</span>'
                            . ' <span class="badge bg-danger-light text-danger">Expired</span>';
                    }
                    if ($expiry->lte($today->copy()->addDays(30))) {
                        return '<span class="text-warning" title="Expires within 30 days">' . $label . '</span>'
                            . ' <span class="badge bg-warning-light text-warning">Expiring</span>';
                    }
                    return $label;
                })
                ->editColumn('status', function ($row) {
                    $isActive = $row->status === 'active';
                    return '<span class="badge bg-' . ($isActive ? 'success' : 'secondary') . '">'
                        . e(ucfirst($row->status ?? 'unknown')) . '</span>';
                })
                ->addColumn('actions', function ($asset) {
                    return view('FacilitiesManagement.AssetManagement.Assets.partials.actions', compact('asset'))->render();
                });

            $this->addRelationSearchAndSort($dataTable);

            // 3. Dynamically add Attribute Columns
            $rawColumns = [
                'actions', 'status', 'asset_tag', 'category', 'project', 'building_floor', 'site_code',
                'subcenter', 'floor', 'parent', 'location_within_floor', 'brand', 'model', 'serial_number',
                'purchase_date', 'warranty_expiry',
            ];

            foreach ($attributes as $attr) {
                $rawColumns[] = 'attr_' . $attr->id;
                $dataTable->addColumn('attr_' . $attr->id, function ($asset) use ($attr, $text) {
                    $val = $asset->attributeValues->firstWhere('attribute_id', $attr->id);
                    return $text($val->value ?? null);
                });
            }

            // Attach attribute metadata to the JSON response
            return $dataTable->with('dynamic_attributes', $attributes)
                ->rawColumns($rawColumns)
                ->make(true);
        }

        $assetSettings = TableSetting::where('table_identifier', 'like', 'assets_table_%')
                                                    ->get()
                                                    ->pluck('settings', 'table_identifier');

        $categories = AssetCategory::withCount('assets')
            ->orderBy('category_name')
            ->get(['id', 'category_name']);

        // Attribute columns per category name (the category filter and saved layouts key on the name).
        $attributesByCategory = AssetAttribute::orderBy('id')
            ->get(['id', 'category_id', 'attribute_name'])
            ->groupBy('category_id');
        $categoryAttributes = $categories->mapWithKeys(fn($cat) => [
            $cat->category_name => ($attributesByCategory[$cat->id] ?? collect())
                ->map(fn($a) => ['id' => $a->id, 'attribute_name' => $a->attribute_name])
                ->values(),
        ]);

        $totalAssets = Asset::count();

        $projects = Project::whereIn('id', Asset::whereNotNull('project_id')->distinct()->select('project_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        $sites = PropertiesBuilding::whereHas('floors', fn($q) => $q->whereIn('id',
                Asset::whereNotNull('floor_id')->distinct()->select('floor_id')))
            ->orderBy('site_name')
            ->get(['id', 'code', 'site_name']);

        $subcenters = Location::whereNotNull('subcenter')
            ->where('subcenter', '!=', '')
            ->whereIn('upazilla', PropertiesBuilding::whereNotNull('upazila')->select('upazila'))
            ->distinct()
            ->orderBy('subcenter')
            ->pluck('subcenter');

        return view('FacilitiesManagement.AssetManagement.Assets.index', compact(
            'assetSettings', 'categories', 'categoryAttributes', 'totalAssets', 'projects', 'sites', 'subcenters'
        ));
    }

    /**
     * Apply the toolbar filters (project, site, subcenter, status, warranty) to the asset query.
     */
    private function applyFilters($query, Request $request): void
    {
        $filled = fn($key) => $request->filled($key) && $request->input($key) !== 'all';

        if ($filled('project_id')) {
            $query->where('assets.project_id', $request->input('project_id'));
        }

        if ($filled('building_id')) {
            $query->whereHas('floor', fn($q) => $q->where('building_id', $request->input('building_id')));
        }

        if ($filled('subcenter')) {
            $query->whereHas('floor.building.location', fn($q) => $q->where('subcenter', $request->input('subcenter')));
        }

        if ($filled('status')) {
            $query->where('assets.status', $request->input('status'));
        }

        if ($filled('warranty')) {
            $today = now()->toDateString();
            $soon = now()->addDays(30)->toDateString();

            match ($request->input('warranty')) {
                'valid'    => $query->where('assets.warranty_expiry', '>', $soon),
                'expiring' => $query->whereBetween('assets.warranty_expiry', [$today, $soon]),
                'expired'  => $query->where('assets.warranty_expiry', '<', $today),
                'none'     => $query->whereNull('assets.warranty_expiry'),
                default    => null,
            };
        }
    }

    /**
     * Columns built from relations are not real asset columns, so Yajra would otherwise
     * search and sort them by the primary key. Give each one a proper search and sort.
     */
    private function addRelationSearchAndSort($dataTable): void
    {
        $like = function ($q, string $column, string $keyword) {
            $q->whereRaw('LOWER(' . $column . ') LIKE ?', ['%' . strtolower($keyword) . '%']);
        };

        $buildingSubquery = fn(string $column) => PropertiesBuilding::select('properties_building.' . $column)
            ->join('properties_floors', 'properties_floors.building_id', '=', 'properties_building.id')
            ->whereColumn('properties_floors.id', 'assets.floor_id')
            ->limit(1);

        $dataTable
            ->filterColumn('category', fn($q, $k) => $q->whereHas('category', fn($r) => $like($r, 'category_name', $k)))
            ->orderColumn('category', fn($q, $order) => $q->orderBy(
                AssetCategory::select('category_name')->whereColumn('asset_categories.id', 'assets.category_id')->limit(1),
                $order
            ))
            ->filterColumn('project', fn($q, $k) => $q->whereHas('project', fn($r) => $like($r, 'name', $k)))
            ->orderColumn('project', fn($q, $order) => $q->orderBy(
                Project::select('name')->whereColumn('projects.id', 'assets.project_id')->limit(1),
                $order
            ))
            ->filterColumn('building_floor', fn($q, $k) => $q->whereHas('floor.building', fn($r) => $like($r, 'site_name', $k)))
            ->orderColumn('building_floor', fn($q, $order) => $q->orderBy($buildingSubquery('site_name'), $order))
            ->filterColumn('site_code', fn($q, $k) => $q->whereHas('floor.building', fn($r) => $like($r, 'code', $k)))
            ->orderColumn('site_code', fn($q, $order) => $q->orderBy($buildingSubquery('code'), $order))
            ->filterColumn('subcenter', fn($q, $k) => $q->whereHas('floor.building.location', fn($r) => $like($r, 'subcenter', $k)))
            ->orderColumn('subcenter', fn($q, $order) => $q->orderBy(
                Location::select('locations.subcenter')
                    ->join('properties_building', 'properties_building.upazila', '=', 'locations.upazilla')
                    ->join('properties_floors', 'properties_floors.building_id', '=', 'properties_building.id')
                    ->whereColumn('properties_floors.id', 'assets.floor_id')
                    ->limit(1),
                $order
            ))
            ->filterColumn('floor', fn($q, $k) => $q->whereHas('floor', fn($r) => $like($r, 'floor_label', $k)))
            ->orderColumn('floor', fn($q, $order) => $q->orderBy(
                \App\Models\PropertiesFloor::select('floor_label')->whereColumn('properties_floors.id', 'assets.floor_id')->limit(1),
                $order
            ))
            ->filterColumn('parent', fn($q, $k) => $q->whereHas('parent', fn($r) => $r->where(function ($w) use ($like, $k) {
                $like($w, 'asset_tag', $k);
                $w->orWhereRaw('LOWER(asset_name) LIKE ?', ['%' . strtolower($k) . '%']);
            })))
            ->orderColumn('parent', fn($q, $order) => $q->orderBy(
                Asset::withoutGlobalScopes()->from('assets as parent_assets')->select('parent_assets.asset_tag')
                    ->whereColumn('parent_assets.id', 'assets.parent_id')
                    ->whereNull('parent_assets.deleted_at')
                    ->limit(1),
                $order
            ))
            // Unique code cell also shows the asset name, so search both.
            ->filterColumn('asset_tag', fn($q, $k) => $q->where(function ($w) use ($like, $k) {
                $like($w, 'assets.asset_tag', $k);
                $w->orWhereRaw('LOWER(assets.asset_name) LIKE ?', ['%' . strtolower($k) . '%']);
            }));
    }

    // Show create asset form
    public function create(Request $request)
    {
        $categories = AssetCategory::all();
        $floors = \App\Models\PropertiesFloor::all();
        $assets = Asset::all();
        $attributes = \App\Models\AssetAttribute::all();
        $projects = Project::where('status', 1)->get();

        $preselectedCategoryId = null;
        if ($request->has('category')) {
            $cat = AssetCategory::where('category_name', $request->category)->first();
            if ($cat) {
                $preselectedCategoryId = $cat->id;
            }
        }

        return view('FacilitiesManagement.AssetManagement.Assets.create', compact('categories', 'floors', 'assets', 'attributes', 'projects', 'preselectedCategoryId'));
    }

    // Store new asset
    public function store(Request $request)
    {
        $validated = $request->validate([
            'asset_tag' => 'required|unique:assets',
            'asset_name' => 'required',
            'category_id' => 'required|exists:asset_categories,id',
            'brand' => 'nullable',
            'model' => 'nullable',
            'serial_number' => 'nullable',
            'purchase_date' => 'nullable|date',
            'warranty_expiry' => 'nullable|date',
            'floor_id' => 'nullable|exists:properties_floors,id',
            'location_within_floor' => 'nullable',
            'parent_id' => 'nullable|exists:assets,id',
            'status' => 'required',
            'project_id' => 'nullable',
        ]);
        $asset = Asset::create($validated);
        // Store attribute values

        if ($request->has('attributes') && is_array($request->input('attributes'))) {
            foreach ($request->input('attributes') as $attributeId => $value) {

                if ($value !== null && $value !== '') {
                    \App\Models\AssetAttributeValue::create([
                        'asset_id' => $asset->id,
                        'attribute_id' => $attributeId,
                        'value' => $value,
                    ]);
                }
            }
        }
        return redirect()->route('assets.index')->with('success', 'Asset created successfully.');
    }

    // Show asset details
    public function show($id)
    {
        $asset = Asset::with(['category', 'floor', 'parent', 'children', 'attributeValues.attribute'])->findOrFail($id);
        return view('FacilitiesManagement.AssetManagement.Assets.show', compact('asset'));
    }

    // Show edit asset form
    public function edit($id)
    {
        $asset = Asset::with(['attributeValues'])->findOrFail($id);
        $categories = AssetCategory::all();
        $floors = \App\Models\PropertiesFloor::all();
        $assets = Asset::all();
        $attributes = \App\Models\AssetAttribute::all();
        $projects = Project::where('status', 1)->get();
        return view('FacilitiesManagement.AssetManagement.Assets.edit', compact('asset', 'categories', 'floors', 'assets', 'attributes', 'projects'));
    }

    // Update asset
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'asset_tag' => 'required|unique:assets,asset_tag,' . $id,
            'asset_name' => 'required',
            'category_id' => 'required|exists:asset_categories,id',
            'brand' => 'nullable',
            'model' => 'nullable',
            'serial_number' => 'nullable',
            'purchase_date' => 'nullable|date',
            'warranty_expiry' => 'nullable|date',
            'floor_id' => 'nullable|exists:properties_floors,id',
            'location_within_floor' => 'nullable',
            'parent_id' => 'nullable|exists:assets,id',
            'status' => 'required',
            'project_id' => 'nullable',
        ]);
        $asset = Asset::findOrFail($id);
        $asset->update($validated);
        // Update attribute values
        if ($request->has('attributes') && is_array($request->input('attributes'))) {
            foreach ($request->input('attributes') as $attributeId => $value) {
                if ($value !== null && $value !== '') {
                    \App\Models\AssetAttributeValue::updateOrCreate(
                        [
                            'asset_id' => $asset->id,
                            'attribute_id' => $attributeId,
                        ],
                        [
                            'value' => $value,
                        ]
                    );
                } else {
                    // If value is empty, delete the attribute value if exists
                    \App\Models\AssetAttributeValue::where('asset_id', $asset->id)
                        ->where('attribute_id', $attributeId)
                        ->delete();
                }
            }
        }
        return redirect()->route('assets.index')->with('success', 'Asset updated successfully.');
    }

    // Delete asset
    public function destroy($id)
    {
        $asset = Asset::findOrFail($id);
        $asset->delete();
        return redirect()->route('assets.index')->with('success', 'Asset deleted successfully.');
    }


    private function callAPI($method, $url, $data, $accessToken = null)
    {
        try{
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

            switch ($method) {
                case "GET":
                    curl_setopt($curl, CURLOPT_POST, 0);
                    break;

                case "POST":
                    curl_setopt($curl, CURLOPT_POST, 1);
                    if ($data)
                        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
                    break;
                case "PUT":
                    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "PUT");
                    if ($data)
                        curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
                    break;
                default:
                    if ($data)
                        $url = sprintf("%s?%s", $url, http_build_query($data));
            }

            // OPTIONS:
            curl_setopt($curl, CURLOPT_URL, $url);
            curl_setopt($curl, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                $accessToken
            ));
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);

            // EXECUTE:
            $result = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            if (!$result) {
                throw new \Exception("API responded with failure. HTTP Code: $httpCode. Response: " . $result);
                // die("Connection Failure");
            }
            curl_close($curl);
            return $result;

        }catch (\Exception $e) {
            Log::channel('custom_api_error')->error('Externel API call error : ' . $e->getMessage(), [
                'apiUrl' => $url,
                'class' => 'Helper',
                'function' => 'callAPI',
                'timestamp' => now(),
            ]);
            // return null;
            throw $e;
        }
    }


    public function getHistory($id)
    {
        $history = Helpers::getHistory(Asset::class, $id);
        return $history;
    }

}
