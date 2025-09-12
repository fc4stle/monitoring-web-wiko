<?php include 'check_session.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Wiko Dashboard</title>
  <link rel="icon" type="image/x-icon" href="./img/logo_cleon.png">
  <link rel="stylesheet" href="./styles.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
    .dropdown {
      position: relative;
      display: inline-block;
    }
    .dropdown-content {
      display: none;
      position: absolute;
      right: 0;
      background-color: #f9f9f9;
      min-width: 160px;
      box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
      z-index: 1;
      border-radius: 4px;
    }
    .dropdown-content a {
      color: black;
      padding: 12px 16px;
      text-decoration: none;
      display: block;
    }
    .dropdown-content a:hover {
      background-color: #f1f1f1;
    }
    .dropdown:hover .dropdown-content {
      display: block;
    }
  </style>
</head>
<body>
  <nav class="header">
    <div class="container-nav">
      <div class="logo-nav" style="display:flex; align-items:center;">
        <img class="logo" src="./img/logo_cleon.png" alt="Logo Cleon" style="width:4.5rem; height:auto;">
        <button id="back-to-dashboard" style="display:none; margin-left:18px; padding:8px 18px; font-size:1em; font-weight:bold; background:#007bff; color:#fff; border:none; border-radius:5px; cursor:pointer;">&larr; Kembali</button>
      </div>
      <div class="nav-links">
        <a href="map.php">Peta</a>
        <div class="dropdown" style="position:relative;display:inline-block;">
          <a href="javascript:void(0);" id="menu-admin" class="dropbtn">Admin &#9662;</a>
          <div class="dropdown-content" style="display:none;position:absolute;right:0;background:#fff;min-width:180px;box-shadow:0 8px 16px rgba(0,0,0,0.15);border-radius:6px;z-index:10;">
            <span style="display:block;padding:12px 16px;color:#333;">Login sebagai: <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Guest'; ?></span>
            <a href="logout.php" style="display:block;padding:12px 16px;color:#d00;text-decoration:none;">Logout</a>
          </div>
        </div>
        <a href="log.html" id="menu-log">Log Perangkat</a>
      </div>
      <script>
        // Dropdown Admin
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
      </script>
    </div>
  </nav>

  <main>
    <div class="info-section">
      <p>Selamat datang di dashboard penjualan <strong>Wifi Coin</strong>. Berikut adalah data terkini dari beberapa titik lokasi:</p>
    </div>
    <div id="loading">
      <p>Loading data...</p>
    </div>
    <div id="data-controls" style="display: none;">
      <p><strong>Last Updated:</strong> <span id="last-updated">--:--:--</span></p>
      <div class="action-buttons">
        <button id="refresh-data" onclick="refreshData()"><span class="icon">🔄</span> Refresh Data</button>
        <button id="copy-data" onclick="copyData()"><span class="icon">📋</span> Copy Data</button>
        <button id="reset-all" onclick="resetAllStats()"><span class="icon">🔄</span> Reset All Statistics</button>
      </div>
      <div class="device-status">
        <p><strong>Online:</strong> <span id="online-count">--</span></p>
        <p><strong>Offline:</strong> <span id="offline-count">--</span></p>
        <p><strong>Waktu Server:</strong> <span id="server-time">Loading...</span></p>
      </div>
    </div>
    <div class="table-container">
      <table>
        <thead>
          <tr>
            <th style="text-align:center;">No</th>
            <th onclick="sortTable('name')" style="text-align:center;">Lokasi <span id="sort-name">▲▼</span></th>
            <th onclick="sortTable('total_sales')">Total Sales <span id="sort-total-sales">▲▼</span></th>
            <th onclick="sortTable('current_sales')">Current Sales <span id="sort-current-sales">▲▼</span></th>
            <th onclick="sortTable('customer_served')">Customer Served <span id="sort-customer-served">▲▼</span></th>
          </tr>
        </thead>
        <tbody id="table-body"></tbody>
      </table>
    </div>
  </main>

  <div id="detail-section" style="display:none; padding:24px; margin-top:8rem;">
    <h2 id="detail-title" style="text-align:center;">Detail Lokasi</h2>
    <div id="detail-container">Loading detail...</div>
  </div>

  <footer>
    <p>&copy; 2025 Wifi Coin Dashboard - Cleon. All Rights Reserved.</p>
  </footer>

  <script>
    let sortColumn = null;
    let sortAscending = true;
    let isFirstLoad = true;

    function updateTable(data) {
      const tableBody = document.getElementById('table-body');
      tableBody.innerHTML = '';
      data.forEach((location, index) => {
        const isProblematic =
          location.total_sales === null &&
          location.current_sales === null &&
          location.customer_served === null;
        const rowClass = isProblematic ? 'problem-row' : '';
        const row = `
          <tr class="${rowClass}">
            <td>${index + 1}</td>
            <td>
              <a href="#" class="detail-link" data-id="${location.id}" style="color: inherit; text-decoration: none;">${location.name}</a>
            </td>
            <td>${location.total_sales !== null ? location.total_sales : "-"}</td>
            <td>${location.current_sales !== null ? location.current_sales : "-"}</td>
            <td>${location.customer_served !== null ? location.customer_served : "-"}</td>
          </tr>
        `;
        tableBody.innerHTML += row;
      });
      document.querySelectorAll('.detail-link').forEach(link => {
        link.onclick = function(e) {
          e.preventDefault();
          showDetailSection(this.getAttribute('data-id'));
        };
      });
    }

    function applySorting() {
      if (!window.salesData || !sortColumn) return;
      window.salesData.sort((a, b) => {
        let valueA = a[sortColumn];
        let valueB = b[sortColumn];
        if (valueA === null || valueA === undefined) valueA = -Infinity;
        if (valueB === null || valueB === undefined) valueB = -Infinity;
        valueA = isNaN(valueA) ? valueA : parseFloat(valueA);
        valueB = isNaN(valueB) ? valueB : parseFloat(valueB);
        if (typeof valueA === "string" && typeof valueB === "string") {
          return sortAscending ? valueA.localeCompare(valueB) : valueB.localeCompare(valueA);
        }
        return sortAscending ? valueA - valueB : valueB - valueA;
      });
      updateTable(window.salesData);
      updateHeaders();
    }

    function sortTable(column) {
      if (!window.salesData) return;
      if (sortColumn === column) {
        sortAscending = !sortAscending;
      } else {
        sortColumn = column;
        sortAscending = true;
      }
      applySorting();
    }

    function updateHeaders() {
      const headers = {
        name: document.getElementById("sort-name"),
        total_sales: document.getElementById("sort-total-sales"),
        current_sales: document.getElementById("sort-current-sales"),
        customer_served: document.getElementById("sort-customer-served"),
      };
      Object.keys(headers).forEach(col => {
        headers[col].textContent = "▲▼";
      });
      if (sortColumn) {
        headers[sortColumn].textContent = sortAscending ? "▲" : "▼";
      }
    }

    function refreshData() {
      const loading = document.getElementById('loading');
      const tableContainer = document.querySelector('.table-container');
      const dataControls = document.getElementById('data-controls');
      if (isFirstLoad) {
        loading.style.display = "block";
        tableContainer.style.display = "none";
        dataControls.style.display = "none";
      }
      fetch('./api-handler.php')
        .then(response => response.json())
        .then(data => {
          window.salesData = data;
          if (sortColumn) {
            applySorting();
          } else {
            updateTable(data);
          }
          let totalDevices = data.length;
          let onlineDevices = data.filter(device => device.total_sales !== null).length;
          let offlineDevices = totalDevices - onlineDevices;
          document.getElementById('online-count').textContent = `${onlineDevices}/${totalDevices}`;
          document.getElementById('offline-count').textContent = `${offlineDevices}/${totalDevices}`;
          const now = new Date();
          document.getElementById('last-updated').textContent = `${now.toLocaleDateString()} ${now.toLocaleTimeString()}`;
          if (isFirstLoad) {
            loading.style.display = "none";
            tableContainer.style.display = "block";
            dataControls.style.display = "block";
            isFirstLoad = false;
          }
        })
        .catch(error => {
          console.error('Error fetching data:', error);
          if (isFirstLoad) {
            loading.innerHTML = "⚠ Failed to load data. Please refresh!";
          }
        });
    }

    function resetAllStats() {
      if (!confirm("Apakah Anda yakin ingin mereset semua statistik? Tindakan ini tidak dapat dibatalkan.")) return;
      fetch('./resetAllStatistic.php')
        .then(response => {
          if (!response.ok) throw new Error("Network response was not ok");
          return response.json();
        })
        .then(data => {
          alert("Reset statistik berhasil:\n" + JSON.stringify(data, null, 2));
          refreshData();
        })
        .catch(error => {
          console.error("Error resetting stats:", error);
          alert("Gagal mereset statistik.");
        });
    }

    function copyData() {
      if (!window.salesData) return;
      const lastUpdatedText = document.getElementById("last-updated").textContent;
      let textToCopy = `\n\n*Last Updated*: ${lastUpdatedText}\n`;
      let onlineCount = 0;
      let offlineCount = 0;
      let totalDevices = window.salesData.length;
      let offlineDevices = [];
      let onlineData = [];
      window.salesData.forEach(location => {
        if (location.total_sales === null) {
          offlineDevices.push(`${location.name}`);
          offlineCount++;
        } else {
          onlineData.push(`${location.name}: ${location.customer_served}`);
          onlineCount++;
        }
      });
      textToCopy += `*Online*: ${onlineCount}/${totalDevices}\n*Offline*: ${offlineCount}/${totalDevices}\n\n`;
      textToCopy += onlineData.join("\n") + "\n\n";
      if (offlineDevices.length > 0) {
        textToCopy += `*Offline Devices*:\n${offlineDevices.join("\n")}`;
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(textToCopy).then(() => {
          alert("Data berhasil disalin ke clipboard!");
        }).catch(err => {
          fallbackCopyTextToClipboard(textToCopy);
        });
      } else {
        fallbackCopyTextToClipboard(textToCopy);
      }
    }

    function fallbackCopyTextToClipboard(text) {
      const textArea = document.createElement("textarea");
      textArea.value = text;
      textArea.style.position = "fixed";
      textArea.style.top = "-99999px";
      document.body.appendChild(textArea);
      textArea.focus();
      textArea.select();
      try {
        document.execCommand('copy');
        alert("Data berhasil disalin ke clipboard!");
      } catch (err) {
        alert("Gagal menyalin data.");
      }
      document.body.removeChild(textArea);
    }

    // DETAIL LOKASI + CATATAN
    function showDetailSection(id) {
      document.querySelector('main').style.display = 'none';
      document.getElementById('detail-section').style.display = 'block';
      document.getElementById('back-to-dashboard').style.display = 'block';
      const detailContainer = document.getElementById('detail-container');
      detailContainer.innerHTML = 'Loading detail...';

      Promise.all([
        fetch('data-lokasi.json').then(res => res.json()),
        fetch('api-handler.php').then(res => res.json())
      ]).then(([lokasiData, apiData]) => {
        const lokasi = lokasiData.find(l => l.id == id);
        if (!lokasi) {
          detailContainer.innerHTML = '<p>Data lokasi tidak ditemukan.</p>';
          document.getElementById('detail-title').textContent = 'Data Tidak Ditemukan';
          return;
        }
        const apiLokasi = apiData.find(l => l.id == id);
        const isMati = !apiLokasi || apiLokasi.total_sales === null;
        const statusText = isMati ? 'Offline' : 'Online';

        document.getElementById('detail-title').textContent = lokasi["Nama Site"] || lokasi["name"] || '-';

        detailContainer.innerHTML = `
          <table style="width:100%;max-width:900px;background:#fff;border:1.5px solid #ccc;box-shadow:0 2px 16px rgba(0,0,0,0.1);border-radius:12px;border-collapse:collapse;font-size:1.25em;overflow:hidden;">
            <tr><th style="text-align:left;padding:18px 16px;border-bottom:1px solid #eee;">Alamat:</th><td style="padding:18px 16px;border-bottom:1px solid #eee;">${lokasi["Alamat"] || '-'} ${lokasi["Maps"] ? `<a href='${lokasi["Maps"]}' target='_blank'>[Lihat di Maps]</a>` : ''}</td></tr>
            <tr><th style="text-align:left;padding:18px 16px;border-bottom:1px solid #eee;">WhatsApp:</th><td style="padding:18px 16px;border-bottom:1px solid #eee;">${lokasi["No Telp"] ? `<a href='${lokasi["No Telp"]}' target='_blank'>${lokasi["No Telp"]}</a>` : '-'}</td></tr>
            <tr><th style="text-align:left;padding:18px 16px;border-bottom:1px solid #eee;">Jenis:</th><td style="padding:18px 16px;border-bottom:1px solid #eee;">${lokasi["WIRElESS/OPTIK"] || '-'}</td></tr>
            <tr><th style="text-align:left;padding:18px 16px;border-bottom:1px solid #eee;">SN ONT:</th><td style="padding:18px 16px;border-bottom:1px solid #eee;">${lokasi["SN ONT"] || '-'}</td></tr>
            <tr><th style="text-align:left;padding:18px 16px;border-bottom:1px solid #eee;">ID Pelanggan:</th><td style="padding:18px 16px;border-bottom:1px solid #eee;">${lokasi["ID PELANGGAN"] || '-'}</td></tr>
            <tr><th style="text-align:left;padding:18px 16px;border-bottom:1px solid #eee;">Status:</th><td style="padding:18px 16px;border-bottom:1px solid #eee;">${statusText}</td></tr>
            <tr><th style="text-align:left;padding:18px 16px;border-bottom:1px solid #eee;">Mikrotik:</th><td style="padding:18px 16px;border-bottom:1px solid #eee;">${lokasi["IP ROUTER (MIKROTIK)"] ? `<a href='${lokasi["IP ROUTER (MIKROTIK)"]}' target='_blank'>${lokasi["IP ROUTER (MIKROTIK)"]}</a>` : '-'}</td></tr>
            <tr><th style="text-align:left;padding:18px 16px;">Juanfi:</th><td style="padding:18px 16px;">${lokasi["NOdeMCU"] ? `<a href='${lokasi["NOdeMCU"]}' target='_blank'>${lokasi["NOdeMCU"]}</a>` : '-'}</td></tr>
          </table>
          <div id="note-section" style="margin-top:32px; background:#f8f9fa; border-radius:10px; box-shadow:0 1px 6px rgba(0,0,0,0.07); padding:18px 20px;">
            <h3 style="margin-top:0;">Catatan Lokasi</h3>
            <form id="note-form" style="display:flex; gap:8px; margin-bottom:12px;">
              <input type="hidden" id="note-id" value="">
              <textarea id="note-text" placeholder="Tulis catatan..." style="flex:1; min-height:40px; border-radius:6px; border:1px solid #ccc; padding:8px;"></textarea>
              <button type="submit" style="background:#007bff; color:#fff; border:none; border-radius:5px; padding:0 18px; font-weight:bold; cursor:pointer;">Simpan</button>
            </form>
            <ul id="note-list" style="list-style:none; padding:0; margin:0;"></ul>
          </div>
        `;

        // Catatan AJAX
        (function() {
          const noteForm = document.getElementById('note-form');
          const noteText = document.getElementById('note-text');
          const noteIdInput = document.getElementById('note-id');
          const noteList = document.getElementById('note-list');
          let currentEditId = null;

          function fetchNotes() {
            fetch('notes-handler.php?id=' + id)
              .then(res => res.json())
              .then(notes => {
                noteList.innerHTML = '';
                if (!notes || notes.length === 0) {
                  noteList.innerHTML = '<li style="color:#888;">Belum ada catatan.</li>';
                  return;
                }
                notes.forEach(note => {
                  const li = document.createElement('li');
                  li.style = 'margin-bottom:10px; background:#fff; border-radius:6px; padding:10px 12px; box-shadow:0 1px 4px rgba(0,0,0,0.04); display:flex; justify-content:space-between; align-items:center;';
                  li.innerHTML = `
                    <span style="white-space:pre-line;">${note.text}</span>
                    <span style="font-size:0.9em; color:#888; margin-left:12px;">${note.time || ''}</span>
                    <span>
                      <button onclick="editNote('${note.note_id}', '${note.text.replace(/'/g, "\\'")}')" style='margin-right:6px; background:#ffc107; color:#222; border:none; border-radius:4px; padding:2px 10px; cursor:pointer;'>Edit</button>
                      <button onclick="deleteNote('${note.note_id}')" style='background:#dc3545; color:#fff; border:none; border-radius:4px; padding:2px 10px; cursor:pointer;'>Hapus</button>
                    </span>
                  `;
                  noteList.appendChild(li);
                });
              });
          }

          noteForm.onsubmit = function(e) {
            e.preventDefault();
            const text = noteText.value.trim();
            if (!text) return;
            const payload = { id, text };
            let method = 'POST';
            let url = 'notes-handler.php';
            if (currentEditId) {
              payload.note_id = currentEditId;
              method = 'PUT';
            }
            fetch(url, {
              method,
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify(payload)
            })
              .then(res => res.json())
              .then(() => {
                noteText.value = '';
                noteIdInput.value = '';
                currentEditId = null;
                fetchNotes();
              });
          };

          window.editNote = function(note_id, text) {
            noteText.value = text;
            noteIdInput.value = note_id;
            currentEditId = note_id;
            noteText.focus();
          };

          window.deleteNote = function(note_id) {
            if (!confirm('Yakin hapus catatan ini?')) return;
            fetch('notes-handler.php', {
              method: 'DELETE',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ id, note_id })
            })
              .then(res => res.json())
              .then(() => fetchNotes());
          };

          fetchNotes();
        })();
      }).catch(err => {
        console.error(err);
        detailContainer.innerHTML = '<p>Gagal memuat detail lokasi.</p>';
      });
    }

    document.getElementById('back-to-dashboard').onclick = function() {
      document.querySelector('main').style.display = 'block';
      document.getElementById('detail-section').style.display = 'none';
      document.getElementById('back-to-dashboard').style.display = 'none';
      refreshData();
    };

    setInterval(refreshData, 10000);
    refreshData();
    setInterval(() => {
      document.getElementById('server-time').textContent = new Date().toLocaleString();
    }, 1000);
  </script>
</body>
</html>