<?php

use App\Http\Controllers\ApprovalController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ApprovalFlowController;
use App\Http\Controllers\CICController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UnitBrandController;
use App\Http\Controllers\UnitModelController;
use App\Http\Controllers\ClientVendorController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\InvoiceReceiptController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MaintenanceItemController;
use App\Http\Controllers\MechanicalInspectionController;
use App\Http\Controllers\MroItemController;
use App\Http\Controllers\P2hController;
use App\Http\Controllers\ProformaInvoiceController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PurchaseOrderPaymentController;
use App\Http\Controllers\PurchaseRequisitionController;
use App\Http\Controllers\PurchaseRequisitionGeneralController;
use App\Http\Controllers\RequestQuotationController;
use App\Http\Controllers\SummaryBreakdownController;
use App\Http\Controllers\UnitExpiredController;
use App\Http\Controllers\UnitRateController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoicePaymentController;
use App\Http\Controllers\PlanOperationalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressClaimController;
use App\Http\Controllers\ReportController;
use App\Models\Invoice;
use Illuminate\Support\Facades\Storage;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'check_login'])->name('check_login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/unit-operation', [DashboardController::class, 'get_unit_operation'])->name('dashboard.unit.operation');

    Route::get('logout', [AuthController::class, 'logout'])->name('logout');

    Route::resource('profile', ProfileController::class)->names('profile');

    Route::get('request-token', [AuthController::class, 'gen_request_token'])
        ->name('gen_request_token');

    /**
     * Routenya permission
     */
    Route::resource('permission', PermissionController::class)
        ->middleware('role_or_permission:superadmin')
        ->names('permission');

    /**
     * Routenya role
     */
    Route::resource('role', RoleController::class)
        ->middleware('role_or_permission:superadmin|role')
        ->names('role');

    Route::get('role-get-permission-all', [RoleController::class, 'get_permission_all'])
        ->middleware('role_or_permission:superadmin')
        ->name('role.get_permission_all');
    /**
     * Routenya user
     */
    Route::resource('user', UserController::class)
        ->middleware('role_or_permission:superadmin')
        ->names('user');

    Route::get('user-get-role-all', [UserController::class, 'get_role_all'])
        ->middleware('role_or_permission:superadmin')
        ->name('user.get_role_all');

    Route::delete('user-delete-sign/{user}', [UserController::class, 'delete_sign'])
        ->middleware('role_or_permission:superadmin')
        ->name('user.delete_sign');

    /**
     * Routenya approval flow
     */
    Route::resource('approval_flow', ApprovalFlowController::class)
        ->middleware('role_or_permission:superadmin')
        ->names('approval_flow');

    Route::get('approval_flow-get-user-all', [ApprovalFlowController::class, 'get_user_all'])
        ->middleware('role_or_permission:superadmin')
        ->name('approval_flow.get_user_all');

    Route::get('approval_flow-get-step-list', [ApprovalFlowController::class, 'get_step_list'])
        ->middleware('role_or_permission:superadmin')
        ->name('approval_flow.get_step_list');

    /**
     * Routenya service
     */
    Route::resource('service', ServiceController::class)
        ->middleware('role_or_permission:superadmin|service')
        ->names('service');

    Route::get('service-get-service-item-list', [ServiceController::class, 'get_service_item_list'])
        ->middleware('role_or_permission:superadmin|service')
        ->name('service.get_service_item_list');

    /**
     * Routenya location
     */
    Route::resource('location', LocationController::class)
        ->middleware('role_or_permission:superadmin|location')
        ->names('location');

    /**
     * Routenya unit
     */
    Route::resource('unit', UnitController::class)
        ->middleware('role_or_permission:superadmin|unit')
        ->names('unit');

    Route::get('unit-get-location-all', [UnitController::class, 'get_location_all'])
        ->middleware('role_or_permission:superadmin|unit')
        ->name('unit.get_location_all');

    Route::get('unit-get-brand-all', [UnitController::class, 'get_brand_all'])
        ->middleware('role_or_permission:superadmin|unit')
        ->name('unit.get_brand_all');

    Route::get('unit-get-model-all', [UnitController::class, 'get_model_all'])
        ->middleware('role_or_permission:superadmin|unit')
        ->name('unit.get_model_all');


    /**
     * Routenya unit brand
     */
    Route::resource('unitbrand', UnitBrandController::class)
        ->parameters(['unitbrand' => 'unit_brand'])
        ->middleware('role_or_permission:superadmin|brand')
        ->names('unitbrand');

    /**
     * Routenya unit model
     */
    Route::resource('unitmodel', UnitModelController::class)
        ->parameters(['unitmodel' => 'unit_model'])
        ->middleware('role_or_permission:superadmin|unitmodel')
        ->names('unitmodel');

    Route::get('unitmodel-get-brand-all', [UnitModelController::class, 'get_brand_all'])
        ->middleware('role_or_permission:superadmin|unitmodel')
        ->name('unitmodel.get_brand_all');

    /**
     * Routenya Client & Vendor
     */
    Route::resource('clientvendor', ClientVendorController::class)
        ->parameters(['clientvendor' => 'client_vendor'])
        ->middleware('role_or_permission:superadmin|client_vendor')
        ->names('clientvendor');

    Route::get('clientvendor-get-location-all', [ClientVendorController::class, 'get_location_all'])
        ->middleware('role_or_permission:superadmin|client_vendor')
        ->name('clientvendor.get_location_all');

    /**
     * Routenya Contract
     */
    Route::resource('contract', ContractController::class)
        ->middleware('role_or_permission:superadmin|contract')
        ->names('contract');

    Route::get('contract-get-client-all', [ContractController::class, 'get_client_all'])
        ->middleware('role_or_permission:superadmin|contract')
        ->name('contract.get_client_all');

    Route::get('contract-get-service-all', [ContractController::class, 'get_service_all'])
        ->middleware('role_or_permission:superadmin|contract')
        ->name('contract.get_service_all');

    Route::put('contract-update-status/{contract}', [ContractController::class, 'update_status'])
        ->middleware('role_or_permission:superadmin|contract')
        ->name('contract.update_status');

    Route::get('contract-get-service-item', [ContractController::class, 'get_service_item'])
        ->middleware('role_or_permission:superadmin|contract')
        ->name('contract.get_service_item');

    Route::get('contract-get-unit-all', [ContractController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|contract')
        ->name('contract.get_unit_all');

    Route::get('contract-get-detail/{contract}', [ContractController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|contract')
        ->name('contract.get_detail');

    /**
     * Routenya Unit rate buat perhitungan proforma invoice
     */
    Route::resource('unitrate', UnitRateController::class)
        ->parameters(['unitrate' => 'unit_rate'])
        ->middleware('role_or_permission:superadmin|unit_rate')
        ->names('unitrate');

    Route::get('unitrate-get-client-all', [UnitRateController::class, 'get_client_all'])
        ->middleware('role_or_permission:superadmin|unit_rate')
        ->name('unitrate.get_client_all');

    Route::get('unitrate-get-unit-all', [UnitRateController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|unit_rate')
        ->name('unitrate.get_unit_all');

    Route::get('unitrate-get-contract', [UnitRateController::class, 'get_contract'])
        ->middleware('role_or_permission:superadmin|unit_rate')
        ->name('unitrate.get_contract');


    /**
     * Routenya MRO Item / Item barang buat pesan2
     */
    Route::resource('mroitem', MroItemController::class)
        ->parameters(['mroitem' => 'mro_item'])
        ->middleware('role_or_permission:superadmin|mro_item')
        ->names('mroitem');

    Route::get('mroitem-get-unit-all', [MroItemController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|mro_item')
        ->name('mroitem.get_unit_all');


    /**
     * Routenya P2H
     */
    Route::resource('p2h', P2hController::class)
        ->middleware('role_or_permission:superadmin|p2h')
        ->names('p2h');

    Route::get('p2h-get-unit-all', [P2hController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|p2h')
        ->name('p2h.get_unit_all');

    Route::get('p2h-get-p2h-item', [P2hController::class, 'get_p2h_item'])
        ->middleware('role_or_permission:superadmin|p2h')
        ->name('p2h.get_p2h_item');

    Route::get('p2h-load-table-add', [P2hController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|p2h')
        ->name('p2h.get_table_add');

    Route::get('p2h-load-table-edit/{p2h}', [P2hController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|p2h')
        ->name('p2h.get_table_edit');

    Route::get('p2h-get-detail/{p2h}', [P2hController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|p2h')
        ->name('p2h.get_detail');

    Route::get('p2h-print/{p2h}', [P2hController::class, 'print'])
        ->middleware('role_or_permission:superadmin|p2h')
        ->name('p2h.print');

    Route::get('p2h-export-pdf/{p2h}', [P2hController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|p2h')
        ->name('p2h.export_pdf');

    /**
     * Routenya mechanical inspection
     */
    Route::resource('mechanicalinspection', MechanicalInspectionController::class)
        ->parameters(['mechanicalinspection' => 'mechanical_inspection'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->names('mechanicalinspection');

    Route::get('mechanicalinspection-get-unit-all', [MechanicalInspectionController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->name('mechanicalinspection.get_unit_all');

    Route::get('mechanicalinspection-print/{mechanical_inspection}', [MechanicalInspectionController::class, 'print'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->name('mechanicalinspection.print');

    Route::get('mechanicalinspection-export-pdf/{mechanical_inspection}', [MechanicalInspectionController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->name('mechanicalinspection.export_pdf');

    Route::get('mechanicalinspection-load-table-add', [MechanicalInspectionController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->name('mechanicalinspection.get_table_add');

    Route::get('mechanicalinspection-load-table-edit/{mechanical_inspection}', [MechanicalInspectionController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->name('mechanicalinspection.get_table_edit');

    Route::get('mechanicalinspection-get-detail/{mechanical_inspection}', [MechanicalInspectionController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->name('mechanicalinspection.get_detail');

    Route::get('mechanicalinspection-print/{mechanical_inspection}', [MechanicalInspectionController::class, 'print'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->name('mechanicalinspection.print');

    Route::get('mechanicalinspection-export-pdf/{mechanical_inspection}', [MechanicalInspectionController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|mechanical_inspection')
        ->name('mechanicalinspection.export_pdf');


    /**
     * Routenya Item2 untuk maintenance nya. Biar bisa dibuat laporan
     */
    Route::resource('maintenanceitem', MaintenanceItemController::class)
        ->parameters(['maintenanceitem' => 'maintenance_item'])
        ->middleware('role_or_permission:superadmin|maintenance_item')
        ->names('maintenanceitem');

    /**
     * Routenya mechanical 
     */
    Route::resource('maintenance', MaintenanceController::class)
        ->middleware('role_or_permission:superadmin|maintenance')
        ->names('maintenance');

    Route::get('maintenance-get-unit-all', [MaintenanceController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.get_unit_all');

    Route::get('maintenance-get-vendor-all', [MaintenanceController::class, 'get_vendor_all'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.get_vendor_all');

    Route::get('maintenance-get-maintenance-item', [MaintenanceController::class, 'get_maintenance_item'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.get_maintenance_item');

    Route::get('maintenance-print/{maintenance}', [MaintenanceController::class, 'print'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.print');

    Route::get('maintenance-export-pdf/{maintenance}', [MaintenanceController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.export_pdf');

    Route::get('maintenance-load-table-add', [MaintenanceController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.get_table_add');

    Route::get('maintenance-load-table-edit/{maintenance}', [MaintenanceController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.get_table_edit');

    Route::get('maintenance-get-detail/{maintenance}', [MaintenanceController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.get_detail');

    Route::get('maintenance-print/{maintenance}', [MaintenanceController::class, 'print'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.print');

    Route::get('maintenance-export-pdf/{maintenance}', [MaintenanceController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.export_pdf');

    Route::get('maintenance-get-maintenance-item-by-action', [MaintenanceController::class, 'get_maintenance_item_by_action'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.get_maintenance_item_by_action');

    Route::get('maintenance-get-maintenance-item-list', [MaintenanceController::class, 'get_maintenance_item_list'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.get_maintenance_item_list');

    Route::get('maintenance/cost/{maintenance}', [MaintenanceController::class, 'cost'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.cost');

    Route::post('maintenance/cost', [MaintenanceController::class, 'cost_store'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.cost.store');

    Route::put('maintenance/cost/{maintenance}', [MaintenanceController::class, 'cost_update'])
        ->middleware('role_or_permission:superadmin|maintenance')
        ->name('maintenance.cost.update');

    /**
     * Routenya daily report 
     */
    Route::resource('dailyreport', DailyReportController::class)
        ->parameters(['dailyreport' => 'daily_report'])
        ->middleware('role_or_permission:superadmin|daily_report')
        ->names('dailyreport');

    Route::get('dailyreport-get-unit-all', [DailyReportController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|daily_report')
        ->name('dailyreport.get_unit_all');

    Route::get('dailyreport-print/{daily_report}', [DailyReportController::class, 'print'])
        ->middleware('role_or_permission:superadmin|daily_report')
        ->name('dailyreport.print');

    Route::get('dailyreport-export-pdf/{daily_report}', [DailyReportController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|daily_report')
        ->name('dailyreport.export_pdf');

    Route::get('dailyreport-load-form-add', [DailyReportController::class, 'get_form_add'])
        ->middleware('role_or_permission:superadmin|daily_report')
        ->name('dailyreport.get_form_add');

    Route::get('dailyreport-load-form-edit/{daily_report}', [DailyReportController::class, 'get_form_edit'])
        ->middleware('role_or_permission:superadmin|daily_report')
        ->name('dailyreport.get_form_edit');

    Route::get('dailyreport-get-detail/{daily_report}', [DailyReportController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|daily_report')
        ->name('dailyreport.get_detail');

    Route::get('dailyreport-get-project-location', [DailyReportController::class, 'get_project_location'])
        ->middleware('role_or_permission:superadmin|daily_report')
        ->name('dailyreport.get_project_location');


    /**
     * Routenya Purchase Requisition
     */
    Route::resource('purchaserequisition', PurchaseRequisitionController::class)
        ->parameters(['purchaserequisition' => 'purchase_requisition'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->names('purchaserequisition');

    Route::get('purchaserequisition-print/{purchase_requisition}', [PurchaseRequisitionController::class, 'print'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.print');

    Route::get('purchaserequisition-export-pdf/{purchase_requisition}', [PurchaseRequisitionController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.export_pdf');

    Route::get('purchaserequisition-get-detail/{purchase_requisition}', [PurchaseRequisitionController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_detail');

    Route::get('purchaserequisition-get-unit-all', [PurchaseRequisitionController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_unit_all');

    Route::get('purchaserequisition-load-table-add', [PurchaseRequisitionController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_table_add');

    Route::get('purchaserequisition-load-table-edit/{purchase_requisition}', [PurchaseRequisitionController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_table_edit');

    Route::get('purchaserequisition-get-detail/{purchase_requisition}', [PurchaseRequisitionController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_detail');

    Route::get('purchaserequisition-get-requisition-item', [PurchaseRequisitionController::class, 'get_requisition_item'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_requisition_item');

    Route::get('purchaserequisition-get-maintenance-item', [PurchaseRequisitionController::class, 'get_maintenance_item'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_maintenance_item');

    Route::get('purchaserequisition-get-mro-item', [PurchaseRequisitionController::class, 'get_mro_item'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_mro_item');

    Route::get('purchaserequisition-get-receive/{purchase_requisition}', [PurchaseRequisitionController::class, 'get_receive'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.get_receive');

    Route::put('purchaserequisition-receive/{purchase_requisition}', [PurchaseRequisitionController::class, 'receive'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisition.receive');

    /**
     * Buat ambil file
     */
    Route::get('/files/{path}', function ($path) {
        return Storage::disk('local')->response($path);
    })->where('path', '.*')->name('files.show');


    /**
     * Routenya Proforma Invoice
     */
    Route::resource('proformainvoice', ProformaInvoiceController::class)
        ->parameters(['proformainvoice' => 'proforma_invoice'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->names('proformainvoice');

    Route::get('proformainvoice-get-unit-all', [ProformaInvoiceController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.get_unit_all');

    Route::get('proformainvoice-get-client-all', [ProformaInvoiceController::class, 'get_client_all'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.get_client_all');

    Route::get('proformainvoice-load-table-add', [ProformaInvoiceController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.get_table_add');

    Route::get('proformainvoice-load-table-edit/{proforma_invoice}', [ProformaInvoiceController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.get_table_edit');

    Route::get('proformainvoice-get-unit-all', [ProformaInvoiceController::class, 'get_unit_all'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.get_unit_all');

    Route::get('proformainvoice-print/{proforma_invoice}', [ProformaInvoiceController::class, 'print'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.print');

    Route::get('proformainvoice-export-pdf/{proforma_invoice}', [ProformaInvoiceController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.export_pdf');

    Route::get('proformainvoice-check-available', [ProformaInvoiceController::class, 'check_proforma_invoice'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.check_proforma_invoice');

    Route::get('proformainvoice-get-detail/{proforma_invoice}', [ProformaInvoiceController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.get_detail');

    Route::put('proformainvoice-update-progress/{proforma_invoice}', [ProformaInvoiceController::class, 'update_progress'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('proformainvoice.update_progress');


    /**
     * Routenya Unit Epxired
     */
    Route::resource('unitexpired', UnitExpiredController::class)
        ->parameters(['unitexpired' => 'unit'])
        ->middleware('role_or_permission:superadmin|unit_expired')
        ->names('unitexpired');

    Route::get('unitexpired-export', [UnitExpiredController::class, 'export'])
        ->middleware('role_or_permission:superadmin|unit_expired')
        ->name('unitexpired.export');

    /**
     * Routenya Purchase Requisition General untuk semua department
     */
    Route::resource('purchaserequisitiongeneral', PurchaseRequisitionGeneralController::class)
        ->parameters(['purchaserequisitiongeneral' => 'purchase_requisition'])
        ->middleware('role_or_permission:superadmin|purchase_requisition_general')
        ->names('purchaserequisitiongeneral');

    Route::get('purchaserequisitiongeneral-print/{purchase_requisition}', [PurchaseRequisitionGeneralController::class, 'print'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisitiongeneral.print');

    Route::get('purchaserequisitiongeneral-export-pdf/{purchase_requisition}', [PurchaseRequisitionGeneralController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisitiongeneral.export_pdf');

    Route::get('purchaserequisitiongeneral-get-detail/{purchase_requisition}', [PurchaseRequisitionGeneralController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisitiongeneral.get_detail');

    Route::get('purchaserequisitiongeneral-load-table-add', [PurchaseRequisitionGeneralController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisitiongeneral.get_table_add');

    Route::get('purchaserequisitiongeneral-load-table-edit/{purchase_requisition}', [PurchaseRequisitionGeneralController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisitiongeneral.get_table_edit');

    Route::get('purchaserequisitiongeneral-get-receive/{purchase_requisition}', [PurchaseRequisitionGeneralController::class, 'get_receive'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisitiongeneral.get_receive');

    Route::put('purchaserequisitiongeneral-receive/{purchase_requisition}', [PurchaseRequisitionGeneralController::class, 'receive'])
        ->middleware('role_or_permission:superadmin|purchase_requisition')
        ->name('purchaserequisitiongeneral.receive');

    /**
     * Routenya Purchase Order
     */
    Route::resource('purchaseorder', PurchaseOrderController::class)
        ->parameters(['purchaseorder' => 'purchase_order'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->names('purchaseorder');

    Route::get('purchaseorder-print/{purchase_order}', [PurchaseOrderController::class, 'print'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.print');

    Route::get('purchaseorder-export-pdf/{purchase_order}', [PurchaseOrderController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.export_pdf');

    Route::get('purchaseorder-get-detail/{purchase_order}', [PurchaseOrderController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_detail');

    Route::get('purchaseorder-load-table-add', [PurchaseOrderController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_table_add');

    Route::get('purchaseorder-load-table-edit/{purchase_order}', [PurchaseOrderController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_table_edit');

    Route::get('purchaseorder-get-monitoring/{purchase_order}', [PurchaseOrderController::class, 'get_monitoring'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_monitoring');

    Route::put('purchaseorder-moitoring/{purchase_order}', [PurchaseOrderController::class, 'monitoring'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.monitoring');

    Route::get('purchaseorder-get-purchase-requisition', [PurchaseOrderController::class, 'get_purchase_requisition'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_purchase_requisition');

    Route::get('purchaseorder-get-maintenance-item', [PurchaseOrderController::class, 'get_maintenance_item'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_maintenance_item');

    Route::get('purchaseorder-get-mro-item', [PurchaseOrderController::class, 'get_mro_item'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_mro_item');

    Route::get('purchaseorder-get-client-vendor', [PurchaseOrderController::class, 'get_client_vendor'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_client_vendor');

    Route::get('purchaseorder-get-client-vendor-by-id/{client_vendor}', [PurchaseOrderController::class, 'get_client_vendor_by_id'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.get_client_vendor_by_id');

    Route::get('purchaseorder-export-file/{request_quotation}', [PurchaseOrderController::class, 'export_file'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.export_file');

    Route::delete('purchaseorder-destroy-file/{request_quotation}', [PurchaseOrderController::class, 'destroy_file'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.destroy_file');

    Route::put('purchaseorder-close/{purchase_order}', [PurchaseOrderController::class, 'close'])
        ->middleware('role_or_permission:superadmin|purchase_order')
        ->name('purchaseorder.close');

    /**
     * Routenya Request Quotation
     */
    Route::resource('requestquotation', RequestQuotationController::class)
        ->parameters(['requestquotation' => 'request_quotation'])
        ->middleware('role_or_permission:superadmin|request_quotation')
        ->names('requestquotation');

    Route::get('requestquotation-get-purchase-requisition/{purchase_requisition}', [RequestQuotationController::class, 'get_purchase_requisition'])
        ->middleware('role_or_permission:superadmin|request_quotation')
        ->name('requestquotation.get_purchase_requisition');

    Route::get('requestquotation-get-detail/{purchase_requisition}', [RequestQuotationController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|request_quotation')
        ->name('requestquotation.get_detail');

    Route::get('requestquotation-get-client-vendor', [RequestQuotationController::class, 'get_client_vendor'])
        ->middleware('role_or_permission:superadmin|request_quotation')
        ->name('requestquotation.get_client_vendor');

    Route::put('requestquotation-get-detail/{purchase_requisition}', [RequestQuotationController::class, 'quotation'])
        ->middleware('role_or_permission:superadmin|request_quotation')
        ->name('requestquotation.quotation');

    Route::get('requestquotation-export-pdf/{request_quotation}', [RequestQuotationController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|request_quotation')
        ->name('requestquotation.export_pdf');

    Route::post('requestquotation-create-purchase-order/{request_quotation}', [RequestQuotationController::class, 'create_purchase_order'])
        ->middleware('role_or_permission:superadmin|request_quotation')
        ->name('requestquotation.create_purchase_order');

    /**
     * Routenya Purchase Order Payment
     */
    Route::resource('purchaseorderpayment', PurchaseOrderPaymentController::class)
        ->parameters(['purchaseorderpayment' => 'purchase_order_payment'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->names('purchaseorderpayment');

    Route::get('purchaseorderpayment-get-client-vendor', [PurchaseOrderPaymentController::class, 'get_client_vendor'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->name('purchaseorderpayment.get_client_vendor');

    Route::get('purchaseorderpayment-get-purchase-order', [PurchaseOrderPaymentController::class, 'get_purchase_order'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->name('purchaseorderpayment.get_purchase_order');

    Route::get('purchaseorderpayment-get-prev-no', [PurchaseOrderPaymentController::class, 'get_prev_no'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->name('purchaseorderpayment.get_prev_no');

    Route::get('purchaseorderpayment-print/{purchase_order_payment}', [PurchaseOrderPaymentController::class, 'print'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->name('purchaseorderpayment.print');

    Route::get('purchaseorderpayment-export-pdf/{purchase_order_payment}', [PurchaseOrderPaymentController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->name('purchaseorderpayment.export_pdf');

    Route::get('purchaseorderpayment-get-detail/{purchase_order_payment}', [PurchaseOrderPaymentController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->name('purchaseorderpayment.get_detail');

    Route::get('purchaseorderpayment-export-file/{purchase_order_payment}', [PurchaseOrderPaymentController::class, 'export_file'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->name('purchaseorderpayment.export_file');


    Route::delete('purchaseorderpayment-destroy-file/{purchase_order_payment}', [PurchaseOrderPaymentController::class, 'destroy_file'])
        ->middleware('role_or_permission:superadmin|purchase_order_payment')
        ->name('purchaseorderpayment.destroy_file');

    /**
     * Routenya Invoice Receipt
     */
    Route::resource('invoicereceipt', InvoiceReceiptController::class)
        ->parameters(['invoicereceipt' => 'purchase_order'])
        ->middleware('role_or_permission:superadmin|invoice_receipt')
        ->names('invoicereceipt');

    /**
     * Routenya Approval
     */
    Route::get('approval', [ApprovalController::class, 'index'])
        ->middleware('role_or_permission:superadmin|approval')
        ->name('approval.index');

    Route::get('approval-get-detail/{approvable_model}/{id}', [ApprovalController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|approval')
        ->name('approval.get_detail');


    Route::put('approval-approve/{approval_process}', [ApprovalController::class, 'approve'])
        ->middleware('role_or_permission:superadmin|approval')
        ->name('approval.approve');

    Route::put('approval-reject/{approvable_process}', [ApprovalController::class, 'reject'])
        ->middleware('role_or_permission:superadmin|approval')
        ->name('approval.reject');

    /**
     * Routenya summary breakdown
     */
    Route::get('summarybreakdown', [SummaryBreakdownController::class, 'index'])
        ->middleware('role_or_permission:superadmin|summary_breakdown')
        ->name('summarybreakdown.index');

    /**
     * Routenya Proforma Invoice
     */
    Route::resource('invoice', InvoiceController::class)
        ->middleware('role_or_permission:superadmin|invoice')
        ->names('invoice');

    Route::get('invoice-print/{invoice}', [InvoiceController::class, 'print'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.print');

    Route::get('invoice-export-pdf/{invoice}', [InvoiceController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.export_pdf');

    Route::get('invoice-get-detail/{invoice}', [InvoiceController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.get_detail');

    Route::get('invoice-get-client-vendor', [InvoiceController::class, 'get_client_vendor'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.get_client_vendor');

    Route::get('invoice-get-service-item', [InvoiceController::class, 'get_service'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.get_service');

    Route::get('invoice-load-table-add', [InvoiceController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.get_table_add');

    Route::get('invoice-load-table-edit/{invoice}', [InvoiceController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.get_table_edit');

    Route::get('invoice-get-client-vendor-by-id/{client_vendor}', [InvoiceController::class, 'get_client_vendor_by_id'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.get_client_vendor_by_id');

    Route::put('invoice-update-progress/{invoice}', [InvoiceController::class, 'update_progress'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.update_progress');

    Route::get('invoice-export-file/{proforma_invoice}', [InvoiceController::class, 'export_file'])
        ->middleware('role_or_permission:superadmin|invoice')
        ->name('invoice.export_file');

    /**
     * Routenya CIC
     */
    Route::resource('cic', CICController::class)
        ->middleware('role_or_permission:superadmin|cic')
        ->names('cic');

    Route::get('cic-get-detail/{proforma_invoice}', [CICController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|cic')
        ->name('cic.get_detail');

    Route::post('cic-create-invoice/{proforma_invoice}', [CICController::class, 'create_invoice'])
        ->middleware('role_or_permission:superadmin|cic.create_invoice')
        ->name('cic.create_invoice');

    Route::get('cic-export-file/{proforma_invoice}', [CICController::class, 'export_file'])
        ->middleware('role_or_permission:superadmin|cic.update_progress')
        ->name('cic.export_file');

    Route::delete('cic-destroy-file/{proforma_invoice}', [CICController::class, 'destroy_file'])
        ->middleware('role_or_permission:superadmin|cic.update_progress')
        ->name('cic.destroy_file');

    Route::get('cic-generate-invoice', [CICController::class, 'generate_invoice'])
        ->middleware('role_or_permission:superadmin|cic.generate_invoice')
        ->name('cic.generate_invoice');

    Route::post('cic-store-generate-invoice', [CICController::class, 'store_generate_invoice'])
        ->middleware('role_or_permission:superadmin|cic.store_generate_invoice')
        ->name('cic.store_generate_invoice');

    /**
     * Routenya Invoice Payment
     */
    Route::resource('invoicepayment', InvoicePaymentController::class)
        ->parameters(['invoicepayment' => 'invoice_payment'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->names('invoicepayment');

    Route::get('invoicepayment-get-client-vendor', [InvoicePaymentController::class, 'get_client_vendor'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->name('invoicepayment.get_client_vendor');

    Route::get('invoicepayment-get-invoice', [InvoicePaymentController::class, 'get_invoice'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->name('invoicepayment.get_invoice');

    Route::get('invoicepayment-get-prev-no', [InvoicePaymentController::class, 'get_prev_no'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->name('invoicepayment.get_prev_no');

    Route::get('invoicepayment-print/{invoice_payment}', [InvoicePaymentController::class, 'print'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->name('invoicepayment.print');

    Route::get('invoicepayment-export-pdf/{invoice_payment}', [InvoicePaymentController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->name('invoicepayment.export_pdf');

    Route::get('invoicepayment-get-detail/{invoice_payment}', [InvoicePaymentController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->name('invoicepayment.get_detail');

    Route::get('invoicepayment-export-file/{invoice_payment}', [InvoicePaymentController::class, 'export_file'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->name('invoicepayment.export_file');

    Route::delete('invoicepayment-destroy-file/{invoice_payment}', [InvoicePaymentController::class, 'destroy_file'])
        ->middleware('role_or_permission:superadmin|invoice_payment')
        ->name('invoicepayment.destroy_file');

    /**
     * Routenya Progress Claim
     */
    Route::resource('progressclaim', ProgressClaimController::class)
        ->parameters(['progressclaim' => 'proforma_invoice'])
        ->middleware('role_or_permission:superadmin|progress_claim')
        ->names('progressclaim');

    Route::get('progressclaim-get-client-all', [ProgressClaimController::class, 'get_client_all'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('progressclaim.get_client_all');

    Route::get('progressclaim-load-table-add', [ProgressClaimController::class, 'get_table_add'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('progressclaim.get_table_add');

    Route::get('progressclaim-load-table-edit/{proforma_invoice}', [ProgressClaimController::class, 'get_table_edit'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('progressclaim.get_table_edit');

    Route::get('progressclaim-print/{proforma_invoice}', [ProgressClaimController::class, 'print'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('progressclaim.print');

    Route::get('progressclaim-export-pdf/{proforma_invoice}', [ProgressClaimController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('progressclaim.export_pdf');

    Route::get('progressclaim-check-available', [ProgressClaimController::class, 'check_proforma_invoice'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('progressclaim.check_proforma_invoice');

    Route::get('progressclaim-get-detail/{proforma_invoice}', [ProgressClaimController::class, 'get_detail'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('progressclaim.get_detail');

    Route::put('progressclaim-update-progress/{proforma_invoice}', [ProgressClaimController::class, 'update_progress'])
        ->middleware('role_or_permission:superadmin|proforma_invoice')
        ->name('progressclaim.update_progress');

    /**
     * Routenya Report
     */
    Route::get('report', [ReportController::class, 'index'])
        ->middleware('role_or_permission:superadmin|report')
        ->name('report.index');

    Route::get('report-get-result', [ReportController::class, 'get_result'])
        ->middleware('role_or_permission:superadmin|report')
        ->name('report.get_result');

    Route::get('report-print', [ReportController::class, 'print'])
        ->middleware('role_or_permission:superadmin|report')
        ->name('report.print');

    Route::get('report-export-pdf', [ReportController::class, 'export_pdf'])
        ->middleware('role_or_permission:superadmin|report')
        ->name('report.export_pdf');

    Route::get('report-export', [ReportController::class, 'export'])
        ->middleware('role_or_permission:superadmin|report')
        ->name('report.export');

    Route::get('report-export-image', [ReportController::class, 'export_image'])
        ->middleware('role_or_permission:superadmin|report')
        ->name('report.export_image');

    /**
     * Plan - Operational
     */
    Route::resource('plan-operational', PlanOperationalController::class)
        ->middleware('role_or_permission:superadmin|plan_operational')
        ->names('plan.operational')
        ->parameters(['plan-operational' => 'plan']);

    /**
     * Plan - Maintenance
     */
    Route::resource('plan-maintenance', PlanOperationalController::class)
        ->middleware('role_or_permission:superadmin|plan_maintenance')
        ->names('plan.maintenance');
});
