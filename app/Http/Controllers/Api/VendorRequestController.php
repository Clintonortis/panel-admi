<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VendorRequestService;
use Illuminate\Http\Request;

class VendorRequestController extends Controller
{
    protected $vendorService;

    public function __construct(VendorRequestService $vendorService)
    {
        $this->vendorService = $vendorService;
    }

    /**
     * Recibir solicitud desde Flutter
     * POST /api/vendor-requests
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'nombre' => 'required|string|max:255',
                'descripcion' => 'required|string|max:1000',
                'comunidad' => 'required|string|max:255',
                'imagenes' => 'nullable|array',
                'imagenes.*' => 'nullable|string',
            ]);

            $result = $this->vendorService->createRequest($validated);

            return response()->json([
                'success' => true,
                'message' => 'Solicitud enviada exitosamente. Te contactaremos pronto.',
                'data' => [
                    'request_id' => $result['id'],
                ]
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar la solicitud: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verificar estado de una solicitud
     * GET /api/vendor-requests/{id}/status
     */
    public function checkStatus($id)
    {
        try {
            // Implementar si necesitas que Flutter consulte el estado
            return response()->json([
                'success' => true,
                'message' => 'Endpoint disponible para consultar estado'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al consultar estado'
            ], 500);
        }
    }
}
