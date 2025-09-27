<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
  header("Location: login.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>QR Analytics Panel</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 p-4">
  <div class="max-w-7xl mx-auto bg-white p-6 rounded-xl shadow">
    <div class="flex justify-between items-center mb-4">
      <h1 class="text-xl font-bold">QR Code Analytics</h1>
      <div class="space-x-2">
        <input id="searchInput" type="text" placeholder="Search ID or URL" class="border px-2 py-1 text-sm rounded"
          onkeyup="filterTable()">
        <button onclick="exportCSV()"
          class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">Export CSV</button>
        <a href="logout.php" class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">Logout</a>
      </div>
    </div>
    <table class="w-full text-sm text-left text-gray-700" id="qrTable">
      <thead class="bg-gray-200 cursor-pointer">
        <tr>
          <th class="p-2" onclick="sortTable(0)">QR ID</th>
          <th class="p-2" onclick="sortTable(1)">Destination URL</th>
          <th class="p-2 text-center" onclick="sortTable(2)">Scans</th>
          <th class="p-2 text-center" onclick="sortTable(3)">Created</th>
          <th class="p-2 text-center">Country</th>
          <th class="p-2 text-center">Actions</th>
        </tr>
      </thead>
      <tbody id="qrTableBody" class="bg-white"></tbody>
    </table>
  </div>
  <!-- Modal -->
  <div id="modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white p-6 rounded-lg shadow-lg max-w-3xl w-full">
      <h2 class="text-xl font-semibold mb-4">Scan Details</h2>
      <pre id="modalContent" class="text-sm bg-gray-100 p-4 rounded overflow-auto max-h-[60vh]"></pre>
      <div class="text-right mt-4">
        <button onclick="closeModal()" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Close</button>
      </div>
    </div>
  </div>

  <script>
    const dataUrl = "database/data.json";
    const tableBody = document.getElementById("qrTableBody");
    let qrData = {};

    function loadTable() {
      fetch(dataUrl)
        .then(res => res.json())
        .then(data => {
          qrData = data;
          renderTable(data);
        });
    }

    function renderTable(data) {
      tableBody.innerHTML = "";
      Object.entries(data).forEach(async ([id, entry]) => {
        const row = document.createElement("tr");
        row.className = "border-b hover:bg-gray-50";

        const lastScan = (entry.userAgentData || []).slice(-1)[0];
        let country = "—";

        if (lastScan?.ip) {
          try {
            const geoRes = await fetch(`https://ip-api.com/json/${lastScan.ip}`);
            const geo = await geoRes.json();
            country = geo.country || "Unknown";
          } catch {
            country = "Unknown";
          }
        }

        row.innerHTML = `
      <td class="p-2 font-mono text-xs">${id}</td>
      <td class="p-2 truncate max-w-[250px]"><a href="${entry.url}" target="_blank" class="text-blue-600 underline">${entry.url}</a></td>
      <td class="p-2 text-center">${entry.scans || 0}</td>
      <td class="p-2 text-center">${new Date(entry.created).toLocaleString()}</td>
      <td class="p-2 text-center">${country}</td>
      <td class="p-2 text-center">
        <button onclick="viewDetails('${id}')" class="bg-indigo-500 text-white text-xs px-3 py-1 rounded hover:bg-indigo-600">View</button>
        <button onclick="deleteEntry('${id}')" class="bg-red-500 text-white text-xs px-3 py-1 rounded hover:bg-red-600 ml-1">Delete</button>
      </td>
    `;
        tableBody.appendChild(row);
      });
    }

    function viewDetails(id) {
      const entry = qrData[id];
      const logs = entry.userAgentData || [];
      if (!logs.length) {
        document.getElementById("modalContent").textContent = "No scan logs yet.";
        document.getElementById("modal").classList.remove("hidden");
        document.getElementById("modal").classList.add("flex");
        return;
      }

      let lines = [];
      Promise.all(logs.map(async log => {
        try {
          const res = await fetch(`https://ip-api.com/json/${log.ip}`);
          const geo = await res.json();
          return `• ${new Date(log.timestamp).toLocaleString()} | ${log.ip} | ${geo.country || 'Unknown'} | ${log.agent}`;
        } catch {
          return `• ${new Date(log.timestamp).toLocaleString()} | ${log.ip} | Unknown | ${log.agent}`;
        }
      })).then(results => {
        document.getElementById("modalContent").textContent = results.join("\\n");
        document.getElementById("modal").classList.remove("hidden");
        document.getElementById("modal").classList.add("flex");
      });
    }

    function closeModal() {
      document.getElementById("modal").classList.add("hidden");
      document.getElementById("modal").classList.remove("flex");
    }

    function deleteEntry(id) {
      if (!confirm("Are you sure you want to delete this QR entry?")) return;
      fetch("delete.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id })
      }).then(() => location.reload());
    }

    function exportCSV() {
      let csv = "QR ID,URL,Scan Count,Created\\n";
      Object.entries(qrData).forEach(([id, entry]) => {
        csv += `"${id}","${entry.url}","${entry.scans}","${entry.created}"\\n`;
      });
      const blob = new Blob([csv], { type: "text/csv" });
      const link = document.createElement("a");
      link.href = URL.createObjectURL(blob);
      link.download = "qr_analytics.csv";
      link.click();
    }

    function sortTable(n) {
      const table = document.getElementById("qrTable");
      let switching = true;
      let dir = "asc";
      let switchcount = 0;

      while (switching) {
        switching = false;
        const rows = table.rows;
        for (let i = 1; i < rows.length - 1; i++) {
          let shouldSwitch = false;
          const x = rows[i].getElementsByTagName("TD")[n];
          const y = rows[i + 1].getElementsByTagName("TD")[n];
          if ((dir === "asc" && x.innerText.toLowerCase() > y.innerText.toLowerCase()) ||
            (dir === "desc" && x.innerText.toLowerCase() < y.innerText.toLowerCase())) {
            shouldSwitch = true;
          }
          if (shouldSwitch) {
            rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
            switching = true;
            switchcount++;
            break;
          }
        }
        if (switchcount === 0 && dir === "asc") {
          dir = "desc";
          switching = true;
        }
      }
    }

    function filterTable() {
      const filter = document.getElementById("searchInput").value.toUpperCase();
      const rows = document.getElementById("qrTable").rows;
      for (let i = 1; i < rows.length; i++) {
        const txtValue = rows[i].textContent || rows[i].innerText;
        rows[i].style.display = txtValue.toUpperCase().includes(filter) ? "" : "none";
      }
    }

    loadTable();
  </script>
</body>

</html>