<?php

namespace App\Http\Controllers;

use App\Services\VendorRequestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class VendorManagementController extends Controller
{
    protected $vendorService;

    public function __construct(VendorRequestService $vendorService)
    {
        $this->vendorService = $vendorService;
    }

    /**
     * Mostrar todas las solicitudes
     */
    public function index()
    {
        if (!Session::get('admin_authenticated')) {
            return redirect()->route('admin.login');
        }

        $pendingRequests = $this->vendorService->getPendingRequests();
        $allRequests = $this->vendorService->getAllRequests();
        $stats = $this->vendorService->getStats();
        $adminEmail = Session::get('admin_email');

        return view('admin.vendor-requests', compact('pendingRequests', 'allRequests', 'stats', 'adminEmail'));
    }

    /**
     * Aprobar solicitud
     */
    public function approve($id)
    {
        if (!Session::get('admin_authenticated')) {
            return redirect()->route('admin.login');
        }

        try {
            $adminEmail = Session::get('admin_email');
            $this->vendorService->approveRequest($id, $adminEmail);

            return redirect()->route('admin.vendor-requests')
                ->with('success', 'Solicitud aprobada exitosamente');
        } catch (\Exception $e) {
            return redirect()->route('admin.vendor-requests')
                ->with('error', 'Error al aprobar solicitud: ' . $e->getMessage());
        }
    }

    /**
     * Rechazar solicitud
     */
    public function reject(Request $request, $id)
    {
        if (!Session::get('admin_authenticated')) {
            return redirect()->route('admin.login');
        }

        try {
            $adminEmail = Session::get('admin_email');
            $reason = $request->input('reason');
            
            $this->vendorService->rejectRequest($id, $adminEmail, $reason);

            return redirect()->route('admin.vendor-requests')
                ->with('success', 'Solicitud rechazada');
        } catch (\Exception $e) {
            return redirect()->route('admin.vendor-requests')
                ->with('error', 'Error al rechazar solicitud: ' . $e->getMessage());
        }
    }
}
