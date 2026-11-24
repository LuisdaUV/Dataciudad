<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Captura de Solicitud - Ventanilla</title>
    <!-- Leaflet CSS para el Mapa -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #mapa { height: 360px; width: 100%; margin-top: 10px; border-radius: 8px; border: 1px solid #ccc; }
        .form-container { width: 90%; max-width: 800px; margin: 20px auto; font-family: Arial, sans-serif; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .full-width { grid-column: span 2; }
        .geo-bar { display: flex; align-items: center; gap: 12px; margin-top: 8px; margin-bottom: 5px; flex-wrap: wrap; }
        .btn-geo {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-geo:hover { background-color: #218838; }
        .coords-container { display: flex; gap: 15px; margin-top: 10px; }
        .coords-container > div { flex: 1; }
        .input-readonly {
            background-color: #e9ecef;
            border: 1px solid #ced4da;
            padding: 8px 10px;
            border-radius: 4px;
            width: 100%;
            box-sizing: border-box;
            cursor: not-allowed;
            font-weight: bold;
            color: #495057;
        }
    </style>
</head>
<body>
<div class="form-container">
    <h2>Registrar Nueva Solicitud de Encuesta</h2>
    <form action="../../controllers/VentanillaController.php" method="POST">
        <div class="grid">
            <div>
                <label>Nombres:</label>
                <input type="text" name="nombres" required class="full-width">
            </div>
            <div>
                <label>Apellidos:</label>
                <input type="text" name="apellidos" required class="full-width">
            </div>
            <div>
                <label>Teléfono Celular:</label>
                <input type="tel" name="celular" required class="full-width">
            </div>
            <div>
                <label>División Sectorial (Cali):</label>
                <select name="comuna_corregimiento" required class="full-width">
                    <optgroup label="Comunas Urbanas">
                        <option value="Comuna 1">Comuna 1</option>
                        <option value="Comuna 6">Comuna 6</option>
                        <option value="Comuna 7">Comuna 7</option>
                        <option value="Comuna 13">Comuna 13</option>
                        <option value="Comuna 14">Comuna 14</option>
                        <option value="Comuna 17">Comuna 17 (Oficina Principal)</option>
                        <option value="Comuna 20">Comuna 20</option>
                        <option value="Comuna 21">Comuna 21</option>
                    </optgroup>
                    <optgroup label="Corregimientos Rurales">
                        <option value="Navarro">Navarro</option>
                        <option value="El Hormiguero">El Hormiguero</option>
                        <option value="Pance">Pance</option>
                        <option value="La Buitrera">La Buitrera</option>
                        <option value="Felidia">Felidia</option>
                    </optgroup>
                </select>
            </div>
            <div>
                <label>Barrio / Vereda:</label>
                <input type="text" name="barrio" id="barrio" required class="full-width">
            </div>
            <div>
                <label>Dirección:</label>
                <div style="display: flex; gap: 8px;">
                    <input type="text" name="direccion" id="direccion" required class="full-width" placeholder="Ej: Calle 5 # 38-25">
                    <button type="button" id="btn-buscar-direccion" class="btn-geo" style="background-color: #0056b3; white-space: nowrap; padding: 6px 12px;" title="Ubicar esta dirección en el mapa">
                        🔍 Ubicar
                    </button>
                </div>
            </div>
        </div>

        <div class="full-width" style="margin-top: 15px;">
            <label><strong>Georreferenciación:</strong></label>
            <p style="margin: 5px 0 10px 0; font-size: 13px; color: #555;">
                Puede escribir la dirección y presionar <strong>"🔍 Ubicar"</strong>, usar el botón GPS o hacer clic directamente en el mapa. Las coordenadas se asignan de forma automática y están bloqueadas para edición manual.
            </p>

            <div class="geo-bar">
                <button type="button" id="btn-geolocalizacion" class="btn-geo">
                    📍 Obtener mi ubicación actual
                </button>
                <button type="button" id="btn-buscar-dir-mapa" class="btn-geo" style="background-color: #0056b3;">
                    🔍 Ubicar dirección escrita
                </button>
                <span id="geo-status" style="font-size: 13px;"></span>
            </div>

            <div id="mapa"></div>

            <div class="coords-container">
                <div>
                    <label for="latitud" style="font-size: 13px; font-weight: bold;">Latitud:</label>
                    <input type="text" id="latitud" name="latitud" class="input-readonly" readonly required placeholder="Seleccione en el mapa" tabindex="-1">
                </div>
                <div>
                    <label for="longitud" style="font-size: 13px; font-weight: bold;">Longitud:</label>
                    <input type="text" id="longitud" name="longitud" class="input-readonly" readonly required placeholder="Seleccione en el mapa" tabindex="-1">
                </div>
            </div>
        </div>

        <button type="submit" style="margin-top:20px; padding:10px 20px; background:#0056b3; color:white; border:none; border-radius:4px;">
            Guardar Solicitud
        </button>
    </form>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Inicializar mapa centrado en Santiago de Cali
    const map = L.map('mapa').setView([3.4516, -76.5320], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    let marker;
    const inputLat = document.getElementById('latitud');
    const inputLng = document.getElementById('longitud');
    const statusLabel = document.getElementById('geo-status');

    // Función unificada para fijar coordenadas (bloqueadas para edición manual)
    function establecerUbicacion(lat, lng, zoomLevel = null) {
        inputLat.value = Number(lat).toFixed(6);
        inputLng.value = Number(lng).toFixed(6);

        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            // Si el usuario arrastra el marcador, actualiza las coordenadas automáticamente
            marker.on('dragend', function(e) {
                const pos = e.target.getLatLng();
                establecerUbicacion(pos.lat, pos.lng);
            });
        }

        if (zoomLevel) {
            map.setView([lat, lng], zoomLevel);
        }
    }

    // 1. Capturar coordenadas al hacer clic en el mapa
    map.on('click', function(e) {
        establecerUbicacion(e.latlng.lat, e.latlng.lng);
        statusLabel.textContent = 'Ubicación seleccionada en el mapa.';
        statusLabel.style.color = '#0056b3';
    });

    // 2. Obtener geolocalización directa del dispositivo (GPS)
    document.getElementById('btn-geolocalizacion').addEventListener('click', function() {
        if (!navigator.geolocation) {
            statusLabel.textContent = 'Tu navegador no admite geolocalización.';
            statusLabel.style.color = '#dc3545';
            return;
        }

        statusLabel.textContent = 'Detectando ubicación actual...';
        statusLabel.style.color = '#0056b3';

        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                establecerUbicacion(lat, lng, 16);
                statusLabel.textContent = '¡Ubicación actual fijada con éxito!';
                statusLabel.style.color = '#28a745';
            },
            function(error) {
                let mensaje = 'No fue posible obtener tu ubicación.';
                switch (error.code) {
                    case error.PERMISSION_DENIED:
                        mensaje = 'Permiso de ubicación denegado por el usuario.';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        mensaje = 'Ubicación no disponible.';
                        break;
                    case error.TIMEOUT:
                        mensaje = 'Tiempo de espera agotado al consultar ubicación.';
                        break;
                }
                statusLabel.textContent = mensaje;
                statusLabel.style.color = '#dc3545';
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            }
        );
    });

    // 3. Buscar y ubicar en el mapa a partir de la dirección escrita manualmente
    async function buscarDireccionEnMapa() {
        const direccionInput = document.getElementById('direccion');
        const direccion = direccionInput ? direccionInput.value.trim() : '';
        const barrioInput = document.getElementById('barrio');
        const barrio = barrioInput ? barrioInput.value.trim() : '';

        if (!direccion) {
            statusLabel.textContent = 'Por favor escribe una dirección para ubicarla en el mapa.';
            statusLabel.style.color = '#dc3545';
            if (direccionInput) direccionInput.focus();
            return;
        }

        statusLabel.textContent = 'Buscando dirección en el mapa de Cali...';
        statusLabel.style.color = '#0056b3';

        // Intentar consulta con dirección y barrio en Cali, Colombia
        const consultas = [
            `${direccion}, ${barrio ? barrio + ', ' : ''}Cali, Valle del Cauca, Colombia`,
            `${direccion}, Cali, Colombia`,
            `${direccion.replace(/[#No°]/g, ' ')}, Cali, Colombia`
        ];

        let encontrado = false;

        for (const query of consultas) {
            try {
                const url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&countrycodes=co&limit=1`;
                const resp = await fetch(url);
                const data = await resp.json();

                if (data && data.length > 0) {
                    const lat = parseFloat(data[0].lat);
                    const lon = parseFloat(data[0].lon);
                    establecerUbicacion(lat, lon, 17);
                    statusLabel.textContent = '¡Dirección localizada y marcada en el mapa!';
                    statusLabel.style.color = '#28a745';
                    encontrado = true;
                    break;
                }
            } catch (e) {
                console.error(e);
            }
        }

        if (!encontrado) {
            statusLabel.textContent = 'No se encontró la dirección exacta. Puedes hacer clic en el mapa para marcarla.';
            statusLabel.style.color = '#d39e00';
        }
    }

    // Asociar eventos de búsqueda de dirección
    const btnBuscarDir = document.getElementById('btn-buscar-direccion');
    if (btnBuscarDir) {
        btnBuscarDir.addEventListener('click', buscarDireccionEnMapa);
    }

    const btnBuscarDirMapa = document.getElementById('btn-buscar-dir-mapa');
    if (btnBuscarDirMapa) {
        btnBuscarDirMapa.addEventListener('click', buscarDireccionEnMapa);
    }

    const inputDireccion = document.getElementById('direccion');
    if (inputDireccion) {
        inputDireccion.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault(); // Evitar envío accidental del formulario
                buscarDireccionEnMapa();
            }
        });
    }
</script>
</body>
</html>