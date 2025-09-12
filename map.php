<?php include 'check_session.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wiko Dashboard - Peta Lokasi</title>
    <link rel="icon" type="image/x-icon" href="./img/logo_cleon.png">
    
    <link rel="stylesheet" href="./styles.css"> 
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        /* Style ini memastikan peta mengisi seluruh area dengan benar */
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            /* Atur tinggi header dan footer di sini agar mudah disesuaikan */
            --header-height: 100px;
            --footer-height: 55px;
        }
        
        main {
            flex: 1;
            display: flex;
            /* Jarak dari atas dan bawah disesuaikan dengan tinggi header & footer */
            margin-top: var(--header-height);
            margin-bottom: var(--footer-height);
            /* Padding dihilangkan agar tidak ada border putih */
            padding: 0; 
        }
        
        #map-container {
            flex: 1;
            width: 100%;
        }

        /* Style untuk Header dan Footer */
        .header, footer {
            width: 100%;
            box-sizing: border-box;
            position: fixed;
            z-index: 1001;
        }
        .header {
            top: 0;
            height: var(--header-height);
        }
        footer {
            bottom: 0;
            height: var(--footer-height);
            z-index: 1000;
        }
    </style>
</head>
<body>

    <nav class="header">
        <div class="container-nav">
            <div class="logo-nav" style="display:flex; align-items:center;">
                <img class="logo" src="./img/logo_cleon.png" alt="Logo Cleon" style="width:4.5rem; height:auto;">
            </div>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <div class="dropdown" style="position:relative;display:inline-block;">
                    <a href="javascript:void(0);" id="menu-admin" class="dropbtn">Admin &#9662;</a>
                    <div class="dropdown-content" style="display:none;position:absolute;right:0;background:#fff;min-width:180px;box-shadow:0 8px 16px rgba(0,0,0,0.15);border-radius:6px;z-index:10;">
                        <span style="display:block;padding:12px 16px;color:#333;">Login sebagai: <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Guest'; ?></span>
                        <a href="logout.php" style="display:block;padding:12px 16px;color:#d00;text-decoration:none;">Logout</a>
                    </div>
                </div>
                <a href="log.html" id="menu-log">Log Perangkat</a>
            </div>
        </div>
    </nav>

    <main>
        <div id="map-container"></div>
    </main>

    <footer>
        <p>&copy; 2025 Wifi Coin Dashboard - Cleon. All Rights Reserved.</p>
    </footer>

    <script>
        // Dropdown Admin (Logik dari dashboard)
        document.addEventListener('DOMContentLoaded', function() {
            var dropbtn = document.getElementById('menu-admin');
            var dropdownContent = document.querySelector('.dropdown-content');
            dropbtn.onclick = function(e) {
                e.preventDefault();
                dropdownContent.style.display = dropdownContent.style.display === 'block' ? 'none' : 'block';
            };
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.dropdown')) {
                    dropdownContent.style.display = 'none';
                }
            });
        });

        // ======================================================
        // SEMUA KODE JAVASCRIPT UNTUK PETA (TIDAK DIUBAH)
        // ======================================================

        function getDistance(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c;
        }

        function initializeMap() {
            const map = L.map('map-container').setView([-7.7956, 110.3695], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            const markersLayer = L.layerGroup().addTo(map);
            let allMarkers = [];

            L.Control.FitArea = L.Control.extend({
                onAdd: function(map) {
                    let container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
                    let button = L.DomUtil.create('a', '', container);
                    button.innerHTML = '<i class="fas fa-expand-arrows-alt"></i>';
                    button.href = "#";
                    button.title = "Fit ke Semua Marker";
                    L.DomEvent.on(button, 'click', function (e) {
                        L.DomEvent.stopPropagation(e);
                        L.DomEvent.preventDefault(e);
                        if (allMarkers.length > 0) {
                            let group = L.featureGroup(allMarkers);
                            map.fitBounds(group.getBounds().pad(0.2));
                        } else {
                            alert("Tidak ada marker untuk difit.");
                        }
                    });
                    return container;
                }
            });
            new L.Control.FitArea({ position: 'topleft' }).addTo(map);

            const onlineIcon = L.icon({
                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png',
                iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34],
                shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png', shadowSize: [41, 41]
            });
            const offlineIcon = L.icon({
                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
                iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34],
                shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png', shadowSize: [41, 41]
            });
            const userIcon = L.icon({
                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-blue.png',
                iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34],
                shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.7.1/images/marker-shadow.png', shadowSize: [41, 41]
            });

            Promise.all([
                fetch('./api-handler.php').then(res => res.json()),
                fetch('./data-lokasi.json').then(res => res.json())
            ]).then(([statusData, lokasiData]) => {
                const wifiMarkers = [];
                lokasiData.forEach(lokasi => {
                    if (lokasi.latitude && lokasi.longitude) {
                        const statusInfo = statusData.find(s => s.id == lokasi.id);
                        const isOnline = statusInfo && statusInfo.total_sales !== null;
                        const markerIcon = isOnline ? onlineIcon : offlineIcon;
                        const marker = L.marker([lokasi.latitude, lokasi.longitude], { icon: markerIcon });
                        marker.bindPopup(`<b>${lokasi["Nama Site"] || lokasi.name}</b><br>Status: ${isOnline ? 'Online' : 'Offline'}`);
                        markersLayer.addLayer(marker);
                        wifiMarkers.push({ ...lokasi, marker });
                        allMarkers.push(marker);
                    }
                });

                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(pos => {
                        const userLat = pos.coords.latitude;
                        const userLon = pos.coords.longitude;
                        const userMarker = L.marker([userLat, userLon], { icon: userIcon }).addTo(map).bindPopup(`<b>Lokasi Saya</b>`).openPopup();
                        allMarkers.push(userMarker);
                        let nearest = null;
                        let minDistance = Infinity;
                        wifiMarkers.forEach(wifi => {
                            const d = getDistance(userLat, userLon, wifi.latitude, wifi.longitude);
                            if (d < minDistance) {
                                minDistance = d;
                                nearest = wifi;
                            }
                        });
                        if (nearest) {
                            nearest.marker.bindPopup(`<b>${nearest["Nama Site"] || nearest.name}</b><br>Status: WiFi Terdekat<br>Jarak: ${minDistance.toFixed(2)} km`).openPopup();
                            const group = L.featureGroup([userMarker, nearest.marker]);
                            map.fitBounds(group.getBounds(), { padding: [50, 50] });
                        }
                    }, err => {
                        console.warn(`ERROR(${err.code}): ${err.message}`);
                        alert("Gagal mendapatkan lokasi Anda. Pastikan GPS aktif & izin lokasi diberikan.");
                    }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
                } else {
                    alert("Browser Anda tidak mendukung geolocation.");
                }
            }).catch(error => {
                console.error("Gagal memuat data untuk peta:", error);
                alert("Gagal memuat data lokasi pada peta.");
            });
        }
        
        document.addEventListener("DOMContentLoaded", initializeMap);
    </script>

</body>
</html>