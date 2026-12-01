# DataCiudad — Entrega 2 (Laravel 12)

## Requisitos
- PHP 8.2 o superior y extensiones requeridas por Laravel 12.
- Composer.
- MySQL 8 o MariaDB compatible.
- Navegador con conexión a internet para cargar los mapas de OpenStreetMap, Leaflet, geocodificación y Chart.js.

## Instalación
1. Descomprimir el proyecto.
2. En la carpeta raíz ejecutar `composer install`.
3. Copiar `.env.example` como `.env` y configurar la conexión MySQL.
4. Crear en MySQL una base de datos llamada `dataciudad` (o el nombre que se defina en `.env`).
5. Ejecutar `php artisan key:generate`.
6. Ejecutar `php artisan migrate --seed`.
7. Ejecutar `php artisan serve` y abrir `http://127.0.0.1:8000`.

## Usuarios de demostración
Todos usan la contraseña `Dataciudad2026!`:
- admin@dataciudad.com — administrador
- ventanilla@dataciudad.com — ventanilla
- encuestador@dataciudad.com — encuestador
- calidad@dataciudad.com — calidad
- enrutador@dataciudad.com — enrutador

Cambiar las contraseñas antes de cualquier despliegue real. Son cuentas académicas de demostración.

## Funcionalidades incluidas
- Autenticación y control de acceso por rol.
- Registro de solicitudes y bitácora diaria.
- Mapa Leaflet; búsqueda de dirección mediante Nominatim (OpenStreetMap), marcador arrastrable y edición de latitud/longitud.
- Catálogo inicial barrio-sector con validación también en servidor.
- Puntos de atención estáticos solicitados en comunas 1, 6, 7, 13, 14, 17 (oficina principal), 20 y 21.
- Generación de hojas de ruta de hasta 20 solicitudes, asignadas a un encuestador.
- Registro de entrega de hoja de ruta por ventanilla.
- Informe general imprimible; en el diálogo de impresión del navegador elegir “Guardar como PDF”.
- Dashboard con indicadores y gráfico por sector.

## Notas importantes para la entrega académica
- El catálogo de barrios incluido es inicial, no exhaustivo. Verificar y ampliar con el listado oficial de barrios y corregimientos de Cali antes de usarlo como dato institucional. El backend rechaza barrios que no estén en el catálogo para evitar asociaciones arbitrarias.
- El documento del curso especifica las comunas de los puntos de atención, pero no aporta direcciones ni coordenadas exactas. Las coordenadas mostradas en el mapa de puntos son aproximadas/ilustrativas y deben sustituirse por las ubicaciones reales confirmadas.
- La búsqueda de dirección depende del servicio público Nominatim y de internet; puede no encontrar direcciones informales o rurales. En ese caso se puede ubicar el punto manualmente en el mapa o escribir coordenadas.
- La hoja de ruta permite seleccionar hasta 20 solicitudes. La priorización por zona urbana/rural, tiempos máximos de 15 días, acumulación semanal/quincenal, cupos diferenciados (10 urbanas/5 rurales por día), transporte y jornada de campo requiere reglas operativas adicionales y validación con el docente/empresa; no se debe afirmar que está automatizada en esta versión.
- El informe se genera mediante la función de impresión del navegador para guardarlo como PDF; no requiere paquete PDF adicional.
- No incluir `.env`, credenciales, ni la carpeta `.git` en el repositorio público.
