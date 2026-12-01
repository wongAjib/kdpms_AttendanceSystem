<?php
/**
 * KDPMS Attendance System — Export Helper
 * Ekspor ke CSV (Excel-compatible) dan halaman cetak PDF.
 */

/**
 * Ekspor data absensi ke file CSV.
 * Excel bisa membuka CSV dengan baik.
 */
function exportToCSV(array $data, string $filename = 'laporan_absensi.csv'): void
{
    // Label status
    $statusLabel = [
        'hadir'                => 'Hadir',
        'terlambat'            => 'Terlambat',
        'pulang_awal'          => 'Pulang Awal',
        'terlambat_pulang_awal' => 'Terlambat & Pulang Awal',
        'alpha'                => 'Alpha / Tidak Hadir',
    ];

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // BOM untuk Excel agar UTF-8 terbaca dengan benar
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Header kolom
    fputcsv($output, [
        'NIP/Kode',
        'Nama Karyawan',
        'Departemen',
        'Jabatan',
        'Tanggal',
        'Jam Masuk',
        'Jam Pulang',
        'Status',
        'Latitude Masuk',
        'Longitude Masuk',
        'Dikoreksi Admin',
        'Catatan Koreksi',
    ], ';');

    foreach ($data as $row) {
        fputcsv($output, [
            $row['employee_id']    ?? '',
            $row['name']           ?? '',
            $row['department']     ?? '',
            $row['position']       ?? '',
            $row['date']           ?? '',
            $row['check_in_time']  ? date('H:i', strtotime($row['check_in_time']))  : '-',
            $row['check_out_time'] ? date('H:i', strtotime($row['check_out_time'])) : '-',
            $statusLabel[$row['status']] ?? $row['status'],
            $row['check_in_lat']   ?? '',
            $row['check_in_lng']   ?? '',
            $row['is_corrected']   ? 'Ya' : 'Tidak',
            $row['correction_note'] ?? '',
        ], ';');
    }

    fclose($output);
    exit;
}

/**
 * Generate halaman HTML untuk cetak (PDF via browser print).
 * Buka di tab baru, pengguna tekan Ctrl+P untuk cetak/save PDF.
 */
function generatePrintablePage(array $data, string $title, string $period): string
{
    $statusLabel = [
        'hadir'                => 'Hadir',
        'terlambat'            => 'Terlambat',
        'pulang_awal'          => 'Pulang Awal',
        'terlambat_pulang_awal' => 'Terlambat & Pulang Awal',
        'alpha'                => 'Alpha',
    ];
    $statusClass = [
        'hadir'                => '#1dbc7b',
        'terlambat'            => '#f59e0b',
        'pulang_awal'          => '#3b82f6',
        'terlambat_pulang_awal' => '#f97316',
        'alpha'                => '#e53e3e',
    ];

    $rows = '';
    $no   = 1;
    foreach ($data as $row) {
        $st    = $row['status'] ?? 'alpha';
        $color = $statusClass[$st] ?? '#666';
        $label = $statusLabel[$st]  ?? $st;
        $rows .= '<tr>
            <td>' . $no++ . '</td>
            <td>' . htmlspecialchars($row['employee_id'] ?? '') . '</td>
            <td>' . htmlspecialchars($row['name'] ?? '') . '</td>
            <td>' . htmlspecialchars($row['department'] ?? '-') . '</td>
            <td>' . htmlspecialchars($row['date'] ?? '') . '</td>
            <td>' . ($row['check_in_time']  ? date('H:i', strtotime($row['check_in_time']))  : '-') . '</td>
            <td>' . ($row['check_out_time'] ? date('H:i', strtotime($row['check_out_time'])) : '-') . '</td>
            <td><span style="color:' . $color . ';font-weight:600;">' . $label . '</span></td>
        </tr>';
    }

    return '<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . htmlspecialchars($title) . '</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Arial, sans-serif; font-size: 11px; color: #333; padding: 20px; }
  h1 { font-size: 16px; color: #1a3a5c; margin-bottom: 4px; }
  .sub { font-size: 12px; color: #666; margin-bottom: 16px; }
  table { width: 100%; border-collapse: collapse; }
  th { background: #1a3a5c; color: #fff; padding: 6px 8px; text-align: left; }
  td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; }
  tr:nth-child(even) { background: #f9fafb; }
  .footer { margin-top: 20px; font-size: 10px; color: #999; text-align: right; }
  @media print {
    .no-print { display: none; }
    body { padding: 0; }
  }
</style>
</head>
<body>
<h1>KDPMS Attendance System — ' . htmlspecialchars($title) . '</h1>
<p class="sub">Periode: ' . htmlspecialchars($period) . ' &nbsp;|&nbsp; Dicetak: ' . date('d/m/Y H:i') . '</p>
<button class="no-print" onclick="window.print()" style="margin-bottom:16px;padding:8px 16px;background:#1a3a5c;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:12px;">
  🖨️ Cetak / Simpan PDF
</button>
<table>
  <thead>
    <tr>
      <th>#</th><th>NIP</th><th>Nama</th><th>Departemen</th>
      <th>Tanggal</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Status</th>
    </tr>
  </thead>
  <tbody>' . $rows . '</tbody>
</table>
<p class="footer">KDPMS Attendance System &copy; ' . date('Y') . '</p>
</body>
</html>';
}
