<?php

namespace App\Http\Controllers\FacilitiesManagement;

use App\Http\Controllers\Controller;
use App\Models\Agreement;
use App\Models\Asset;
use App\Models\Driver;
use App\Models\ElectricityBill;
use App\Models\ElectricityMeter;
use App\Models\GenericDocument;
use App\Models\Invoice;
use App\Models\PropertiesBuilding;
use App\Models\PropertiesFloor;
use App\Models\Ticket;
use App\Models\Vehicle;
use App\Models\VehicleMaintenance;
use App\Models\Vendor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $expiryAlertDays = max(0, (int) config('app.document_expiry_alert_days', 15));
        $agreementExpiryWindow = $today->copy()->addDays(30);

        // Facilities & Property
        $buildingsCount = PropertiesBuilding::count();
        $floorsCount = PropertiesFloor::count();
        $agreementsTotal = Agreement::count();
        $agreementsActive = Agreement::where('status', 1)->count();

        $expiryCol = Schema::hasColumn('agreements', 'expiry_date') ? 'expiry_date' : 'to_date';
        $agreementsExpiringSoon = Agreement::where('status', 1)
            ->whereNotNull($expiryCol)
            ->whereDate($expiryCol, '>=', $today->toDateString())
            ->whereDate($expiryCol, '<=', $agreementExpiryWindow->toDateString())
            ->count();

        $assetsTotal = Asset::count();
        $assetsActive = Asset::where('status', 'active')->count();

        // Electricity
        $metersActive = ElectricityMeter::where('is_active', 1)->count();
        $metersTotal = ElectricityMeter::count();
        $billsPendingCount = ElectricityBill::where('status', 'generated')->count();
        $billsPendingAmount = (float) ElectricityBill::where('status', 'generated')->sum('total_amount');
        $billsPaidThisMonth = ElectricityBill::where('status', 'paid')
            ->whereMonth('payment_date', $today->month)
            ->whereYear('payment_date', $today->year)
            ->count();

        // Fleet & Drivers
        $vehiclesTotal = Vehicle::count();
        $vehiclesActive = Vehicle::where('status', 'active')->count();
        $vehiclesOwned = Vehicle::where('isRented', false)->count();
        $vehiclesRented = Vehicle::where('isRented', true)->count();
        $driversTotal = Driver::count();
        $ongoingMaintenances = VehicleMaintenance::whereIn('status', ['scheduled', 'in_progress'])->count();

        // Document Compliance (Vehicle & Driver)
        $vehicleExpiringDocsCount = GenericDocument::where('documentable_type', Vehicle::class)
            ->whereHas('documentable')
            ->expiringWithinDays($expiryAlertDays)
            ->count();

        $driverExpiringDocsCount = GenericDocument::where('documentable_type', Driver::class)
            ->whereHas('documentable')
            ->expiringWithinDays($expiryAlertDays)
            ->count();

        $expiredDocsCount = GenericDocument::whereIn('documentable_type', [Vehicle::class, Driver::class])
            ->whereHas('documentable')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', $today->toDateString())
            ->count();

        $upcomingExpiringDocs = GenericDocument::with(['documentable', 'category'])
            ->whereIn('documentable_type', [Vehicle::class, Driver::class])
            ->whereHas('documentable')
            ->expiringWithinDays($expiryAlertDays)
            ->orderBy('expiry_date', 'asc')
            ->limit(8)
            ->get();

        // Invoices & Vendors
        $invoicesPending = Invoice::where('payment_status', 'pending')->count();
        $invoicesPartial = Invoice::where('payment_status', 'partial')->count();
        $invoicesOverdue = Invoice::where('payment_status', 'overdue')->count();
        $invoicesPaid = Invoice::where('payment_status', 'paid')->count();
        $outstandingInvoiceAmount = (float) Invoice::where('payment_status', '!=', 'paid')
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as outstanding')
            ->value('outstanding');
        $vendorsActive = Vendor::where('is_active', true)->count();

        $recentUnpaidInvoices = Invoice::with('vendor')
            ->where('payment_status', '!=', 'paid')
            ->orderByDesc('invoice_date')
            ->limit(6)
            ->get();

        // Tickets
        $ticketsPending = Ticket::where('status', 'pending')->count();
        $ticketsAssigned = Ticket::where('status', 'assigned')->count();
        $ticketsInProgress = Ticket::where('status', 'in_progress')->count();
        $ticketsCompleted = Ticket::where('status', 'completed')->count();
        $ticketsOpen = $ticketsPending + $ticketsAssigned + $ticketsInProgress;

        $recentOpenTickets = Ticket::with('user')
            ->whereIn('status', ['pending', 'assigned', 'in_progress'])
            ->latest()
            ->limit(6)
            ->get();

        return view('FacilitiesManagement.Dashboard.index', compact(
            'expiryAlertDays',
            'buildingsCount',
            'floorsCount',
            'agreementsTotal',
            'agreementsActive',
            'agreementsExpiringSoon',
            'assetsTotal',
            'assetsActive',
            'metersActive',
            'metersTotal',
            'billsPendingCount',
            'billsPendingAmount',
            'billsPaidThisMonth',
            'vehiclesTotal',
            'vehiclesActive',
            'vehiclesOwned',
            'vehiclesRented',
            'driversTotal',
            'ongoingMaintenances',
            'vehicleExpiringDocsCount',
            'driverExpiringDocsCount',
            'expiredDocsCount',
            'upcomingExpiringDocs',
            'invoicesPending',
            'invoicesPartial',
            'invoicesOverdue',
            'invoicesPaid',
            'outstandingInvoiceAmount',
            'vendorsActive',
            'recentUnpaidInvoices',
            'ticketsPending',
            'ticketsAssigned',
            'ticketsInProgress',
            'ticketsCompleted',
            'ticketsOpen',
            'recentOpenTickets'
        ));
    }
}
