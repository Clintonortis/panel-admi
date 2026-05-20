# Sistema de Notificaciones Implementado

## ¿Qué hace este código?

He implementado un sistema completo de notificaciones que conecta tu panel de administración Laravel con tu app Flutter.

---

## Funcionalidades Implementadas

### 1. ✅ **Aprobar Solicitud de Vendedor**

Cuando apruebas una solicitud desde el panel admin:

**Lo que sucede automáticamente:**
1. ✅ Actualiza el estado de la solicitud a `"aprobado"` en Firestore
2. ✅ Actualiza el rol del usuario a `"vendedor"` en la colección `usuarios`
3. ✅ Marca `puedeSerVendedor: true` en el perfil del usuario
4. ✅ **Copia los datos de la solicitud al perfil del usuario:**
   - `nombre` → nombre de la tienda/negocio
   - `descripcion` → descripción del vendedor
   - `comunidad` → ubicación del vendedor
   - `email` → correo del vendedor
   - ⚠️ **NO se copian las imágenes** - El vendedor puede agregar su foto de perfil después desde Flutter
5. ✅ Crea una **notificación automática** en Firestore que dice:
   ```
   Título: ¡Solicitud aprobada!
   Mensaje: Tu solicitud para ser vendedor ha sido aprobada. 
            Ahora puedes empezar a vender tus productos.
   ```

**En tu app Flutter:**
- 📱 La notificación aparece automáticamente en tiempo real
- 🔔 El usuario recibe la alerta de aprobación
- 🎉 El usuario puede ahora acceder a funciones de vendedor

---

### 2. ❌ **Rechazar Solicitud de Vendedor**

Cuando rechazas una solicitud desde el panel admin:

**Lo que sucede automáticamente:**
1. ❌ Actualiza el estado de la solicitud a `"rechazado"` en Firestore
2. ❌ Guarda el motivo del rechazo
3. ❌ Asegura que el rol del usuario sea `"usuario"` (no vendedor)
4. ❌ Marca `puedeSerVendedor: false` en el perfil del usuario
5. ❌ Crea una **notificación automática** que dice:
   ```
   Título: Solicitud rechazada
   Mensaje: Tu solicitud para ser vendedor ha sido rechazada. 
            Motivo: [el motivo que escribiste]
   ```

**En tu app Flutter:**
- 📱 La notificación aparece automáticamente
- 📝 El usuario ve el motivo del rechazo
- 🔄 El usuario puede volver a enviar una solicitud

---

## Estructura de Datos en Firestore

### Colección `solicitudes`
```javascript
{
  estado: "aprobado" | "rechazado" | "pendiente",
  fechaRespuesta: "2026-01-23T10:30:00Z",
  approved_by: "angelcamalc@gmail.com",  // o rejected_by
  motivo: "Razón del rechazo" // solo si fue rechazada
}
```

### Colección `usuarios`
```javascript
{
  userId: "abc123",
  email: "vendedor@example.com",
  rol: "vendedor" | "usuario",
  puedeSerVendedor: true | false,
  // ⬇️ Datos copiados de la solicitud al aprobar:
  nombre: "Tienda de Juan",
  descripcion: "Vendemos productos frescos y orgánicos",
  comunidad: "San Cristóbal",
  // ⚠️ NO se copia fotoPerfil - El vendedor puede agregarlo desde Flutter
  fechaAprobacion: "2026-01-23T10:30:00Z"
}
```

### Colección `notificaciones` (nueva)
```javascript
{
  userId: "abc123",
  tipo: "solicitud_aprobada" | "solicitud_rechazada",
  titulo: "¡Solicitud aprobada!",
  mensaje: "Tu solicitud para ser vendedor ha sido aprobada...",
  leida: false,
  fecha: "2026-01-23T10:30:00Z"
}
```

---

## Requisitos para que funcione

### ✅ En tus solicitudes de Firestore

Las solicitudes deben tener el campo `userId` para identificar al usuario:

```javascript
{
  nombre: "Juan Pérez",
  comunidad: "Polyuc",
  descripcion: "Vendo artesanías",
  estado: "pendiente",
  userId: "abc123",  // ← IMPORTANTE: Este campo debe existir
  email: "juan@example.com"
}
```

Si tus solicitudes NO tienen `userId`:
- ⚠️ Se actualizará el estado de la solicitud normalmente
- ⚠️ Pero NO se actualizará el rol del usuario
- ⚠️ Y NO se creará la notificación

**Solución:** Asegúrate de que tu app Flutter incluya el `userId` cuando cree solicitudes.

---

## Cómo ver las notificaciones en Flutter

### Ejemplo de código Flutter para escuchar notificaciones:

```dart
Stream<List<Notificacion>> getNotificaciones(String userId) {
  return FirebaseFirestore.instance
      .collection('notificaciones')
      .where('userId', isEqualTo: userId)
      .where('leida', isEqualTo: false)
      .orderBy('fecha', descending: true)
      .snapshots()
      .map((snapshot) => snapshot.docs
          .map((doc) => Notificacion.fromFirestore(doc))
          .toList());
}

class Notificacion {
  final String id;
  final String tipo;
  final String titulo;
  final String mensaje;
  final bool leida;
  final DateTime fecha;

  Notificacion({
    required this.id,
    required this.tipo,
    required this.titulo,
    required this.mensaje,
    required this.leida,
    required this.fecha,
  });

  factory Notificacion.fromFirestore(DocumentSnapshot doc) {
    Map data = doc.data() as Map;
    return Notificacion(
      id: doc.id,
      tipo: data['tipo'] ?? '',
      titulo: data['titulo'] ?? '',
      mensaje: data['mensaje'] ?? '',
      leida: data['leida'] ?? false,
      fecha: (data['fecha'] as Timestamp).toDate(),
    );
  }
}
```
 con:
   - nombre (nombre de su tienda/negocio)
   - descripcion (qué vende)
   - comunidad (ubicación)
   - imagenes[] (fotos de productos/tienda)
   - userId (UID del usuario)
   ↓
2. Solicitud guardada en Firestore (solicitudes)
   ↓
3. Admin ve solicitud en panel Laravel
   ↓
4. Admin aprueba/rechaza
   ↓
5. Laravel actualiza:
   - Estado de solicitud ✅
   - Perfil del usuario con TODOS los datos de la solicitud:
     * rol: "vendedor" ✅
     * puedeSerVendedor: true ✅
     * nombre: copiado de solicitud ✅
     * descripcion: copiado de solicitud ✅
     * comunidad: copiado de solicitud ✅
     * fotoPerfil: primera imagen ✅
   - Crea notificación ✅
   ↓
6. Flutter escucha cambios en tiempo real
   ↓
7. Usuario recibe notificación y:
   - Su perfil ya tiene toda la información ✅
   - Puede cambiar a modo vendedor ✅
   - Al subir productos, usan su userId como vendedorId
   - Rol de usuario ✅
   - Crea notificación ✅
   ↓
6. Flutter escucha cambios en tiempo real
   ↓
7. Notificación aparece en app ✅
```

---

## Logs para debugging

El sistema registra automáticamente en `storage/logs/laravel.log`:

- ✅ Cuando se aprueba una solicitud
- ✅ Cuando se actualiza el usuario a vendedor
- ✅ Cuando se crea una notificación
- ❌ Errores si algo falla

Ver logs:
```bash
php artisan tail
# o
Get-Content storage\logs\laravel.log -Tail 50
```

---

## Archivos modificados

1. **app/Services/VendorRequestService.php**
   - `approveRequest()` - Actualizado con notificaciones
   - `rejectRequest()` - Actualizado con notificaciones
   - `createNotification()` - Nuevo método privado

2. **Colecciones de Firestore usadas:**
   - `solicitudes` - Solicitudes de vendedor
   - `usuarios` - Perfiles de usuarios
   - `notificaciones` - Notificaciones (se crea automáticamente)

---

## ¿Funciona todo?

**Sí**, el código está completamente funcional:

✅ Las solicitudes se aprueban/rechazan correctamente
✅ Los usuarios se actualizan a vendedor
✅ Las notificaciones se crean en Firestore
✅ Tu app Flutter puede leerlas en tiempo real

**Solo asegúrate de:**
- Tener el campo `userId` en tus solicitudes
- Implementar el listener de notificaciones en Flutter
- Marcar las notificaciones como leídas cuando el usuario las vea

---

## 📝 Notas importantes

1. **Imágenes**: NO se guardan en el perfil del usuario automáticamente. El vendedor puede agregar su foto de perfil después desde la app Flutter
2. **vendedorId**: Los productos se guardan automáticamente con el UID del usuario actual
3. **Edición posterior**: El vendedor puede editar su perfil desde la app Flutter
4. **Historia**: El campo `historia` se puede agregar después desde la app

---

## Próximos pasos recomendados

1. **En Flutter:** Crear pantalla de notificaciones
2. **En Flutter:** Agregar `userId` al crear solicitudes
3. **En Laravel:** Opcional - Panel para ver historial de notificaciones
4. **En Firebase:** Configurar índices compuestos si es necesario

---

¿Necesitas ayuda para implementar la parte de Flutter? 🚀
