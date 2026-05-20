<?php

namespace App\Services;

use App\Services\FirestoreRestClient;

class VendorRequestService
{
    protected $firestore;

    public function __construct()
    {
        $this->firestore = new FirestoreRestClient();
    }

    /**
     * Obtener todas las solicitudes pendientes
     */
    public function getPendingRequests()
    {
        try {
            $requests = $this->firestore->query('solicitudes', [
                ['field' => 'estado', 'value' => 'pendiente']
            ]);
            
            return $requests;
        } catch (\Exception $e) {
            \Log::error('Error obteniendo solicitudes pendientes: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener todas las solicitudes (todas los estados)
     */
    public function getAllRequests()
    {
        try {
            $requests = $this->firestore->query('solicitudes');
            
            // Ordenar por fecha en PHP
            usort($requests, function($a, $b) {
                $dateA = $a['fecha'] ?? null;
                $dateB = $b['fecha'] ?? null;
                if (!$dateA || !$dateB) return 0;
                return strtotime($dateB) <=> strtotime($dateA);
            });
            
            return $requests;
        } catch (\Exception $e) {
            \Log::error('Error obteniendo todas las solicitudes: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Crear nueva solicitud desde Flutter (OPCIONAL - Flutter ya guarda directo)
     */
    public function createRequest($data)
    {
        // No implementado - Flutter guarda directamente en Firestore
        return null;
    }

    /**
     * Aprobar solicitud
     */
    public function approveRequest($requestId, $adminEmail = null)
    {
        try {
            // 1. Obtener la solicitud primero
            $solicitud = $this->firestore->getDocument('solicitudes', $requestId);
            
            if (!$solicitud) {
                \Log::error('Solicitud no encontrada', ['requestId' => $requestId]);
                return false;
            }
            
            $userId = $solicitud['userId'] ?? null;
            $userEmail = $solicitud['email'] ?? '';
            
            // 2. Actualizar solicitud a "aprobado"
            $updateData = [
                'estado' => 'aprobado',
                'fechaRespuesta' => now()->toISOString()
            ];
            
            if ($adminEmail) {
                $updateData['approved_by'] = $adminEmail;
            }
            
            \Log::info('Attempting to approve request', [
                'requestId' => $requestId,
                'updateData' => $updateData
            ]);
            
            $result = $this->firestore->updateDocument('solicitudes', $requestId, $updateData);
            
            // 3. Si hay userId, actualizar el usuario a vendedor y copiar datos de la solicitud
            if ($userId) {
                // Preparar datos del perfil del vendedor (SIN imágenes)
                $perfilData = [
                    'rol' => 'vendedor',
                    'puedeSerVendedor' => true,
                    'fechaAprobacion' => now()->toISOString(),
                ];
                
                // Copiar solo nombreTienda y descripción (NO imágenes, NO comunidad)
                // La comunidad se preserva del registro inicial del usuario
                if (!empty($solicitud['nombreTienda'])) {
                    $perfilData['nombreTienda'] = $solicitud['nombreTienda'];
                }
                
                if (!empty($solicitud['descripcion'])) {
                    $perfilData['descripcion'] = $solicitud['descripcion'];
                }
                
                // NO actualizar comunidad ni email - se preservan del registro inicial
                
                // Actualizar perfil del usuario
                $this->firestore->updateDocument('usuarios', $userId, $perfilData);
                
                \Log::info('Perfil de vendedor actualizado (sin imágenes)', [
                    'userId' => $userId,
                    'perfilData' => $perfilData
                ]);
                
                // 4. Crear notificación de aprobación
                $this->createNotification($userId, [
                    'tipo' => 'solicitud_aprobada',
                    'titulo' => '¡Solicitud aprobada!',
                    'mensaje' => 'Tu solicitud para ser vendedor ha sido aprobada. Ahora puedes empezar a vender tus productos.',
                    'leida' => false,
                    'fecha' => now()->toISOString(),
                ]);
                
                \Log::info('Usuario actualizado a vendedor y notificación enviada', ['userId' => $userId]);
            }
            
            \Log::info('Approve request result', ['result' => $result]);
            
            return $result;
        } catch (\Exception $e) {
            \Log::error('Error aprobando solicitud: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Rechazar solicitud
     */
    public function rejectRequest($requestId, $adminEmail = null, $reason = null)
    {
        try {
            // 1. Obtener la solicitud primero
            $solicitud = $this->firestore->getDocument('solicitudes', $requestId);
            
            if (!$solicitud) {
                \Log::error('Solicitud no encontrada', ['requestId' => $requestId]);
                return false;
            }
            
            $userId = $solicitud['userId'] ?? null;
            
            // 2. Actualizar solicitud a "rechazado"
            $updateData = [
                'estado' => 'rechazado',
                'fechaRespuesta' => now()->toISOString()
            ];
            
            if ($adminEmail) {
                $updateData['rejected_by'] = $adminEmail;
            }
            
            if ($reason) {
                $updateData['motivo'] = $reason;
                $updateData['rejection_reason'] = $reason;
            }
            
            \Log::info('Attempting to reject request', [
                'requestId' => $requestId,
                'updateData' => $updateData
            ]);
            
            $result = $this->firestore->updateDocument('solicitudes', $requestId, $updateData);
            
            // 3. Si hay userId, asegurarse de que el usuario sea "usuario" normal
            if ($userId) {
                // Actualizar usuario a rol normal
                $perfilData = [
                    'rol' => 'usuario',
                    'puedeSerVendedor' => false,
                ];
                
                $this->firestore->updateDocument('usuarios', $userId, $perfilData);
                
                \Log::info('Usuario actualizado a rol normal', [
                    'userId' => $userId,
                    'perfilData' => $perfilData
                ]);
                
                // 4. Crear notificación de rechazo
                $motivoMensaje = $reason ?? 'No se especificó motivo';
                $this->createNotification($userId, [
                    'tipo' => 'solicitud_rechazada',
                    'titulo' => 'Solicitud rechazada',
                    'mensaje' => "Tu solicitud para ser vendedor ha sido rechazada. Motivo: {$motivoMensaje}",
                    'leida' => false,
                    'fecha' => now()->toISOString(),
                ]);
                
                \Log::info('Notificación de rechazo enviada', ['userId' => $userId, 'motivo' => $motivoMensaje]);
            }
            
            \Log::info('Reject request result', ['result' => $result]);
            
            return $result;
        } catch (\Exception $e) {
            \Log::error('Error rechazando solicitud: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Obtener estadísticas
     */
    public function getStats()
    {
        try {
            $allRequests = $this->getAllRequests();
            
            $stats = [
                'total' => count($allRequests),
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0,
            ];
            
            foreach ($allRequests as $request) {
                $estado = $request['estado'] ?? 'pendiente';
                if ($estado === 'pendiente') $stats['pending']++;
                elseif ($estado === 'aprobado') $stats['approved']++;
                elseif ($estado === 'rechazado') $stats['rejected']++;
            }
            
            return $stats;
        } catch (\Exception $e) {
            \Log::error('Error obteniendo estadísticas: ' . $e->getMessage());
            return [
                'total' => 0,
                'pending' => 0,
                'approved' => 0,
                'rejected' => 0,
            ];
        }
    }
    
    /**
     * Crear notificación en Firestore
     */
    private function createNotification($userId, $notificationData)
    {
        try {
            $notificationData['userId'] = $userId;
            
            // Generar un ID único para la notificación
            $notificationId = uniqid('notif_', true);
            
            \Log::info('Creating notification', [
                'userId' => $userId,
                'data' => $notificationData
            ]);
            
            // Usar updateDocument para crear la notificación con un ID único
            return $this->firestore->updateDocument('notificaciones', $notificationId, $notificationData);
        } catch (\Exception $e) {
            \Log::error('Error creando notificación: ' . $e->getMessage());
            return false;
        }
    }
}
