# 🚀 Integración Flutter - Solicitudes de Vendedores

## � Cómo Funciona

Tu aplicación Flutter **ya está completamente integrada**. No necesitas cambiar nada en tu código actual.

### Tu código actual (SolicitudButton):
```dart
await firestore.collection("solicitudes").add({
  "nombre": nombre,
  "descripcion": descripcion,
  "comunidad": comunidad,
  "estado": "pendiente",
  "imagenes": imagenes, // URLs de Cloudinary
  "fecha": DateTime.now(),
});
```

### Lo que hace el Panel de Administración:
1. ✅ Lee las solicitudes de la colección `solicitudes`
2. ✅ Muestra las que tienen `estado: "pendiente"`
3. ✅ Permite aprobar (cambia a `"aprobado"`) o rechazar (cambia a `"rechazado"`)
4. ✅ Las imágenes de Cloudinary se muestran en el panel

**¡No necesitas hacer nada más en Flutter!** El panel ya lee tu colección existente.

---

## 📡 Endpoint API (Opcional)

**URL Base:** `http://tu-dominio.com/api` (desarrollo: `http://127.0.0.1:8000/api`)

### Enviar Solicitud de Vendedor

**Endpoint:** `POST /vendor-requests`

**Headers:**
```
Content-Type: application/json
Accept: application/json
```

**Body (JSON):**
```json
{
  "nombre": "Juan Pérez",
  "descripcion": "Quiero vender productos artesanales",
  "comunidad": "San Juan",
  "imagenes": [
    "https://storage.url/imagen1.jpg",
    "https://storage.url/imagen2.jpg"
  ]
}
```

**Campos:**
- `nombre` (requerido): Nombre completo del vendedor
- `descripcion` (requerido): Descripción de lo que desea vender
- `comunidad` (requerido): Nombre de la comunidad
- `imagenes` (opcional): Array de URLs de imágenes de productos

**Respuesta Exitosa (201):**
```json
{
  "success": true,
  "message": "Solicitud enviada exitosamente. Te contactaremos pronto.",
  "data": {
    "request_id": "abc123xyz"
  }
}
```

**Respuesta Error de Validación (422):**
```json
{
  "success": false,
  "message": "Datos inválidos",
  "errors": {
    "nombre": ["El campo nombre es obligatorio."],
    "descripcion": ["El campo descripcion es obligatorio."]
  }
}
```

**Respuesta Error del Servidor (500):**
```json
{
  "success": false,
  "message": "Error al procesar la solicitud: [detalles del error]"
}
```

---

## 📱 Ejemplo en Flutter/Dart

### Integración Directa con tu Código

Tu código actual en Flutter ya está casi listo. Solo necesitas cambiar la URL para enviar también al panel de administración:

```dart
import 'package:flutter/material.dart';
import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';

class SolicitudButton extends StatelessWidget {
  final String nombre;
  final String descripcion;
  final String comunidad;
  final List<String> imagenes;

  const SolicitudButton({
    super.key,
    required this.nombre,
    required this.descripcion,
    required this.comunidad,
    required this.imagenes,
  });

  /// Enviar solicitud al panel de administración Laravel
  Future<void> _enviarAPanelAdmin() async {
    try {
      final url = Uri.parse('http://127.0.0.1:8000/api/vendor-requests');
      
      final response = await http.post(
        url,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode({
          'nombre': nombre,
          'descripcion': descripcion,
          'comunidad': comunidad,
          'imagenes': imagenes,
        }),
      );

      if (response.statusCode == 201) {
        print('✅ Solicitud enviada al panel de administración');
      }
    } catch (e) {
      print('⚠️ Error al enviar al panel admin: $e');
      // No falla silenciosamente, continúa con Firestore
    }
  }

  @override
  Widget build(BuildContext context) {
    final FirebaseFirestore firestore = FirebaseFirestore.instance;

    return SizedBox(
      width: double.infinity,
      height: 48,
      child: ElevatedButton(
        onPressed: () async {
          // 1. Guardar en Firestore (tu código original)
          await firestore.collection("solicitudes").add({
            "nombre": nombre,
            "descripcion": descripcion,
            "comunidad": comunidad,
            "estado": "pendiente",
            "imagenes": imagenes,
            "fecha": DateTime.now(),
          });

          // 2. Enviar al panel de administración (nuevo)
          await _enviarAPanelAdmin();

          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text("Solicitud enviada en espera de revisión"),
            ),
          );

          Navigator.pushReplacement(
            context,
            MaterialPageRoute(builder: (_) => const DashboardScreen()),
          );
        },
        style: ElevatedButton.styleFrom(
          backgroundColor: const Color(0xFF007BFF),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(20),
          ),
        ),
        child: const Text(
          'Enviar solicitud',
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color: Colors.white,
          ),
        ),
      ),
    );
  }
}
```

### Alternativa: Solo usar el Panel de Administración

Si prefieres que las solicitudes solo se guarden en Firestore a través del panel de administración Laravel (no directamente desde Flutter):

```dart
// En lugar de guardar directamente en Firestore, solo envía al API
onPressed: () async {
  final url = Uri.parse('http://tu-dominio.com/api/vendor-requests');
  
  final response = await http.post(
    url,
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
    },
    body: jsonEncode({
      'nombre': nombre,
      'descripcion': descripcion,
      'comunidad': comunidad,
      'imagenes': imagenes,
    }),
  );

  if (response.statusCode == 201) {
    final data = jsonDecode(response.body);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(data['message'])),
    );
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(builder: (_) => const DashboardScreen()),
    );
  }
},
```

---

## 🔧 Configuración para Producción

1. **Cambiar URL base** en tu código Flutter:
   ```dart
   final url = Uri.parse('https://tu-dominio.com/api/vendor-requests');
   ```

2. **Agregar dependencia HTTP** en `pubspec.yaml` (si no la tienes):
   ```yaml
   dependencies:
     http: ^1.1.0
   ```

3. **HTTPS**: En producción, asegúrate de usar HTTPS.

---

## ✅ Flujo Completo

1. **Usuario en Flutter** llena el formulario y envía la solicitud
2. **Flutter guarda directamente** en Firestore colección `solicitudes` con estado `pendiente`
3. **Imágenes en Cloudinary** - Solo las URLs públicas se guardan en Firebase
4. **Panel de Administración** lee las solicitudes pendientes de Firestore
5. **Administrador** puede aprobar o rechazar la solicitud
6. El estado se actualiza en Firestore (visible desde Flutter también)

---

## 📝 Notas

- **Colección Firestore**: `solicitudes` (ya configurada en tu app)
- **Estados posibles**: `pendiente`, `aprobado`, `rechazado`
- **Campos obligatorios**: `nombre`, `descripcion`, `comunidad`
- **Imágenes**: Se suben a Cloudinary desde Flutter, solo las URLs se guardan
- **Sincronización**: El panel lee directamente de tu colección existente
- **No necesitas el endpoint API** - Tu código Flutter ya guarda directo en Firestore
- El panel solo lee y actualiza el campo `estado`
