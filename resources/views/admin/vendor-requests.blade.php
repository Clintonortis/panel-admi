<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes de Vendedores - Panel Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center py-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Solicitudes de Vendedores</h1>
                    <p class="text-sm text-gray-600">{{ $adminEmail }}</p>
                </div>
                <div class="flex gap-4">
                    <a href="{{ route('admin.dashboard') }}" class="text-blue-600 hover:text-blue-700 px-4 py-2">
                        ← Dashboard
                    </a>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition">
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Mensajes -->
        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                {{ session('error') }}
            </div>
        @endif

        <!-- Estadísticas -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm text-gray-500">Total</p>
                <p class="text-3xl font-bold text-gray-900">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-yellow-50 rounded-lg shadow p-6">
                <p class="text-sm text-yellow-700">Pendientes</p>
                <p class="text-3xl font-bold text-yellow-900">{{ $stats['pending'] }}</p>
            </div>
            <div class="bg-green-50 rounded-lg shadow p-6">
                <p class="text-sm text-green-700">Aprobadas</p>
                <p class="text-3xl font-bold text-green-900">{{ $stats['approved'] }}</p>
            </div>
            <div class="bg-red-50 rounded-lg shadow p-6">
                <p class="text-sm text-red-700">Rechazadas</p>
                <p class="text-3xl font-bold text-red-900">{{ $stats['rejected'] }}</p>
            </div>
        </div>

        <!-- Solicitudes Pendientes -->
        @if(count($pendingRequests) > 0)
        <div class="mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-4">📋 Solicitudes Pendientes</h2>
            <div class="space-y-4">
                @foreach($pendingRequests as $request)
                <div class="bg-white rounded-lg shadow p-6 border-l-4 border-yellow-500">
                    <div class="flex justify-between items-start">
                        <div class="flex-1">
                            <h3 class="text-lg font-semibold text-gray-800">{{ $request['nombreTienda'] ?? 'Sin nombre de tienda' }}</h3>
                            <div class="mt-2 space-y-1 text-sm text-gray-600">
                                <p><strong>Comunidad:</strong> {{ $request['comunidad'] ?? 'N/A' }}</p>
                                <p><strong>Descripción:</strong> {{ $request['descripcion'] ?? 'N/A' }}</p>
                                @if(!empty($request['imagenes']) && is_array($request['imagenes']))
                                <div class="mt-3">
                                    <p class="font-semibold mb-2">Imágenes:</p>
                                    <div class="flex gap-2 flex-wrap">
                                        @foreach($request['imagenes'] as $imagen)
                                        <a href="{{ $imagen }}" target="_blank" class="block">
                                            <img src="{{ $imagen }}" alt="Imagen producto" class="w-20 h-20 object-cover rounded border border-gray-300 hover:opacity-80 transition">
                                        </a>
                                        @endforeach
                                    </div>
                                </div>
                                @endif
                                <p class="text-xs text-gray-500 mt-2">
                                    <strong>Fecha:</strong> {{ isset($request['fecha']) ? (is_string($request['fecha']) ? $request['fecha'] : $request['fecha']->format('d/m/Y H:i')) : 'N/A' }}
                                </p>
                            </div>
                        </div>
                        <div class="flex gap-2 ml-4">
                            <form action="{{ route('admin.vendor-requests.approve', $request['id']) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg transition" onclick="return confirm('¿Aprobar esta solicitud?')">
                                    ✓ Aprobar
                                </button>
                            </form>
                            <button onclick="showRejectModal('{{ $request['id'] }}')" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition">
                                ✗ Rechazar
                            </button>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @else
        <div class="bg-white rounded-lg shadow p-8 text-center mb-8">
            <p class="text-gray-600">No hay solicitudes pendientes</p>
        </div>
        @endif

        <!-- Historial de Solicitudes -->
        <div>
            <h2 class="text-xl font-bold text-gray-800 mb-4">📚 Historial de Solicitudes</h2>
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nombre Tienda</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Comunidad</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Descripción</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estado</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($allRequests as $request)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ $request['nombreTienda'] ?? 'Sin nombre de tienda' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $request['comunidad'] ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ Str::limit($request['descripcion'] ?? 'N/A', 50) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if(($request['estado'] ?? 'pendiente') === 'pendiente')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        Pendiente
                                    </span>
                                @elseif(($request['estado'] ?? '') === 'aprobado')
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                        Aprobado
                                    </span>
                                @else
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                        Rechazado
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ isset($request['fecha']) ? (is_string($request['fecha']) ? $request['fecha'] : $request['fecha']->format('d/m/Y H:i')) : 'N/A' }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-gray-500">
                                No hay solicitudes registradas
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal de Rechazo -->
    <div id="rejectModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Rechazar Solicitud</h3>
            <form id="rejectForm" method="POST">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Motivo (opcional)</label>
                    <textarea name="reason" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-red-500" placeholder="Razón del rechazo..."></textarea>
                </div>
                <div class="flex gap-2 justify-end">
                    <button type="button" onclick="closeRejectModal()" class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-lg transition">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg transition">
                        Confirmar Rechazo
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showRejectModal(requestId) {
            const modal = document.getElementById('rejectModal');
            const form = document.getElementById('rejectForm');
            form.action = `/admin/vendor-requests/${requestId}/reject`;
            modal.classList.remove('hidden');
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.add('hidden');
        }

        // Cerrar modal al hacer clic fuera
        document.getElementById('rejectModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRejectModal();
            }
        });
    </script>
</body>
</html>
