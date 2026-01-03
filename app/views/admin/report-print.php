<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        
        .header h1 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .header h2 {
            font-size: 14px;
            font-weight: normal;
            color: #666;
        }
        
        .info-box {
            background: #f5f5f5;
            padding: 10px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .info-box p {
            margin: 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        table th, table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        
        table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        
        table tbody tr:nth-child(even) {
            background-color: #fafafa;
        }
        
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        
        .stat-box {
            display: inline-block;
            width: 23%;
            text-align: center;
            padding: 15px;
            border: 1px solid #ddd;
            margin-right: 1%;
            margin-bottom: 15px;
            vertical-align: top;
        }
        
        .stat-box h3 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .stat-box p {
            margin: 0;
            color: #666;
        }
        
        .section-title {
            font-size: 14px;
            font-weight: bold;
            margin: 20px 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 1px solid #ddd;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #999;
        }
        
        .no-print {
            margin-bottom: 20px;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer;">
            🖨️ Print Laporan
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; cursor: pointer; margin-left: 10px;">
            ✕ Tutup
        </button>
    </div>

    <div class="header">
        <h1><?= APP_NAME ?></h1>
        <h2>
            <?php
            $reportTitles = [
                'summary' => 'Laporan Ringkasan Bimbingan',
                'dosen' => 'Laporan Aktivitas Bimbingan per Dosen',
                'mahasiswa' => 'Laporan Aktivitas Bimbingan per Mahasiswa',
                'logbook' => 'Laporan Status Logbook Bimbingan'
            ];
            $title = isset($reportType) && is_string($reportType) && isset($reportTitles[$reportType]) 
                     ? $reportTitles[$reportType] 
                     : 'Laporan';
            echo $title;
            ?>
        </h2>
    </div>

    <div class="info-box">
        <p><strong>Periode:</strong> <?= date('d F Y', strtotime($dateFrom)) ?> s/d <?= date('d F Y', strtotime($dateTo)) ?></p>
        <p><strong>Tanggal Cetak:</strong> <?= date('d F Y H:i') ?> WIB</p>
    </div>

    <?php if ($reportType === 'summary'): ?>
        <!-- Summary Report -->
        <div style="margin-bottom: 20px;">
            <div class="stat-box">
                <h3><?= $reportData['summary']['total_bimbingan'] ?? 0 ?></h3>
                <p>Total Bimbingan</p>
            </div>
            <div class="stat-box">
                <h3><?= $reportData['summary']['completed'] ?? 0 ?></h3>
                <p>Selesai</p>
            </div>
            <div class="stat-box">
                <h3><?= $reportData['summary']['pending'] ?? 0 ?></h3>
                <p>Pending</p>
            </div>
            <div class="stat-box">
                <h3><?= $reportData['summary']['logbook_approved'] ?? 0 ?></h3>
                <p>Logbook OK</p>
            </div>
        </div>

        <div class="section-title">Bimbingan per Program Studi</div>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Program Studi</th>
                    <th class="text-end">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($reportData['by_prodi'] ?? [] as $prodi): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= e($prodi['prodi']) ?></td>
                        <td class="text-end"><?= $prodi['total'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="section-title">Top Dosen Pembimbing</div>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Dosen</th>
                    <th>NIDN</th>
                    <th class="text-end">Total Bimbingan</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($reportData['top_dosen'] ?? [] as $dosen): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= e($dosen['dosen_name']) ?></td>
                        <td><?= e($dosen['nidn']) ?></td>
                        <td class="text-end"><?= $dosen['total_bimbingan'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($reportType === 'dosen'): ?>
        <!-- Dosen Report -->
        <table>
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th>Nama Dosen</th>
                    <th>NIDN</th>
                    <th>Prodi</th>
                    <th class="text-center">Total</th>
                    <th class="text-center">Selesai</th>
                    <th class="text-center">Logbook OK</th>
                    <th class="text-center">Mahasiswa</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($reportData as $row): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= e($row['dosen_name']) ?></td>
                        <td><?= e($row['nidn']) ?></td>
                        <td><?= e($row['prodi']) ?></td>
                        <td class="text-center"><?= $row['total_bimbingan'] ?></td>
                        <td class="text-center"><?= $row['completed'] ?></td>
                        <td class="text-center"><?= $row['logbook_approved'] ?></td>
                        <td class="text-center"><?= $row['unique_mahasiswa'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($reportType === 'mahasiswa'): ?>
        <!-- Mahasiswa Report -->
        <table>
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th>Nama</th>
                    <th>NIM</th>
                    <th>Prodi</th>
                    <th class="text-center">Angkatan</th>
                    <th class="text-center">Total</th>
                    <th class="text-center">Selesai</th>
                    <th class="text-center">Logbook OK</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($reportData as $row): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= e($row['mahasiswa_name']) ?></td>
                        <td><?= e($row['nim']) ?></td>
                        <td><?= e($row['prodi']) ?></td>
                        <td class="text-center"><?= $row['angkatan'] ?></td>
                        <td class="text-center"><?= $row['total_bimbingan'] ?></td>
                        <td class="text-center"><?= $row['completed'] ?></td>
                        <td class="text-center"><?= $row['logbook_approved'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($reportType === 'logbook'): ?>
        <!-- Logbook Report -->
        <table>
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th>Tanggal</th>
                    <th>Mahasiswa</th>
                    <th>NIM</th>
                    <th>Dosen</th>
                    <th>Topik</th>
                    <th class="text-center">Status Logbook</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($reportData as $row): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= date('d M Y', strtotime($row['appointment_date'])) ?></td>
                        <td><?= e($row['mahasiswa_name']) ?></td>
                        <td><?= e($row['nim']) ?></td>
                        <td><?= e($row['dosen_name']) ?></td>
                        <td><?= e(substr($row['topic'], 0, 30)) ?><?= strlen($row['topic']) > 30 ? '...' : '' ?></td>
                        <td class="text-center">
                            <?php if ($row['logbook_approved']): ?>
                                ✓ Approved
                            <?php elseif ($row['logbook_notes']): ?>
                                ⏳ Pending Review
                            <?php else: ?>
                                ✗ Belum Diisi
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer">
        <p>Dicetak dari <?= APP_NAME ?> v<?= APP_VERSION ?> | <?= date('d F Y H:i:s') ?></p>
    </div>
</body>
</html>
