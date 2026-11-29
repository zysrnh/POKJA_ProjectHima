/**
 * =========================================================================
 * GOOGLE APPS SCRIPT - POKJA HIMA IF (SHEETS + DRIVE INTEGRATED)
 * Fitur:
 * 1. Otomatis Menulis ke Sheet 1: "Data Peserta" (Registrasi Mahasiswa)
 * 2. Otomatis Membuat & Mengisi Sheet 2: "Kehadiran" (Rekap 7 Pertemuan P1 - P7)
 * 3. Otomatis Upload Draft Proposal & Revisi ke Subfolder Kelompok di Google Drive
 * 4. Endpoint Uji Koneksi Folder Google Drive (ping_drive & doGet)
 * =========================================================================
 *
 * CARA PASANG / UPDATE DI GOOGLE APPS SCRIPT:
 * 1. Buka Google Spreadsheet POKJA -> Ekstensi (Extensions) -> Apps Script
 *    (atau buat project Apps Script baru di https://script.google.com).
 * 2. Hapus kode lama lalu PASTE seluruh kode ini, kemudian Save (Ctrl+S).
 * 3. [OPSIONAL PENGAMAN] Di Project Settings > Script Properties, boleh tambah:
 *    - Property: POKJA_WEBHOOK_SECRET
 *    - Value: samakan dengan GOOGLE_DRIVE_WEBHOOK_SECRET di .env Laravel
 * 4. Klik Deploy > Manage deployments > ikon Pensil (Edit) > Version: "New version" > Deploy
 *    (atau New deployment -> Type: Web App -> Execute as: Me -> Who has access: Anyone).
 * 5. Saat Google meminta izin akses DriveApp, klik Review Permissions -> Allow / Izinkan.
 * 6. Isi .env di Laravel:
 *    GOOGLE_DRIVE_PROPOSAL_FOLDER_ID=1uZmgtUpO388Hr3KHx-4BkL9QWamSDXYf
 *    GOOGLE_DRIVE_WEBHOOK_URL=https://script.google.com/macros/s/.../exec
 */

var DEFAULT_PROPOSAL_FOLDER_ID = '1uZmgtUpO388Hr3KHx-4BkL9QWamSDXYf';

function jsonResponse_(payload) {
  return ContentService
    .createTextOutput(JSON.stringify(payload))
    .setMimeType(ContentService.MimeType.JSON);
}

function sanitizeDriveName_(raw, fallback) {
  var cleaned = String(raw || '')
    .replace(/[\\\/\x00-\x1F\x7F]+/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
  if (!cleaned) {
    cleaned = fallback || 'POKJA';
  }
  return cleaned.substring(0, 120);
}

function validateSecret_(requestData) {
  var configuredSecret = PropertiesService.getScriptProperties().getProperty('POKJA_WEBHOOK_SECRET');
  if (!configuredSecret) {
    return true;
  }
  return String(requestData.secret || '') === String(configuredSecret);
}

function findOrCreateSubfolder_(parentFolder, subfolderName) {
  var iterator = parentFolder.getFoldersByName(subfolderName);
  if (iterator.hasNext()) {
    return iterator.next();
  }
  return parentFolder.createFolder(subfolderName);
}

function applySafeViewSharing_(target, allowAnyoneView) {
  if (!allowAnyoneView) {
    return;
  }
  try {
    target.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
  } catch (errAnyone) {
    // Fallback untuk kebijakan Google Workspace Education yang membatasi share publik
    try {
      target.setSharing(DriveApp.Access.DOMAIN_WITH_LINK, DriveApp.Permission.VIEW);
    } catch (errDomain) {
      // Tetap lanjut agar file tersimpan normal meski policy domain mengunci sharing
    }
  }
}

function handlePingDrive_(requestData) {
  var folderId = String(requestData.folder_id || DEFAULT_PROPOSAL_FOLDER_ID).trim();
  var folder = DriveApp.getFolderById(folderId);

  return jsonResponse_({
    status: 'success',
    message: 'Koneksi ke folder Google Drive berhasil.',
    folder_id: folder.getId(),
    folder_name: folder.getName(),
    folder_url: folder.getUrl()
  });
}

function handleUploadProposalFile_(requestData) {
  var folderId = String(requestData.folder_id || DEFAULT_PROPOSAL_FOLDER_ID).trim();
  var subfolderName = sanitizeDriveName_(requestData.kelompok_folder, 'Kelompok_POKJA');
  var filename = sanitizeDriveName_(requestData.filename, 'proposal.pdf');
  var mimeType = String(requestData.mime_type || 'application/pdf').trim();
  var fileBase64 = String(requestData.file_base64 || '');
  var allowAnyoneView = requestData.share_anyone_view !== false;

  if (!fileBase64) {
    return jsonResponse_({
      status: 'error',
      message: 'Payload file_base64 kosong.'
    });
  }

  var rootFolder = DriveApp.getFolderById(folderId);
  var targetFolder = findOrCreateSubfolder_(rootFolder, subfolderName);
  applySafeViewSharing_(targetFolder, allowAnyoneView);

  var decodedBytes = Utilities.base64Decode(fileBase64);
  var blob = Utilities.newBlob(decodedBytes, mimeType, filename);
  var createdFile = targetFolder.createFile(blob);
  applySafeViewSharing_(createdFile, allowAnyoneView);

  return jsonResponse_({
    status: 'success',
    message: 'File berhasil diunggah ke Google Drive.',
    file_id: createdFile.getId(),
    file_name: createdFile.getName(),
    file_url: createdFile.getUrl(),
    folder_id: targetFolder.getId(),
    folder_name: targetFolder.getName(),
    folder_url: targetFolder.getUrl()
  });
}

function doGet(e) {
  return jsonResponse_({
    status: 'success',
    service: 'POKJA HIMA IF Google Integration',
    default_proposal_folder_id: DEFAULT_PROPOSAL_FOLDER_ID,
    supported_actions: ['ping_drive', 'upload_proposal_file', 'sync_all_with_kehadiran']
  });
}

function doPost(e) {
  try {
    var rawData = e && e.postData && e.postData.contents ? e.postData.contents : '{}';
    var requestData = JSON.parse(rawData);

    if (!validateSecret_(requestData)) {
      return jsonResponse_({
        status: 'error',
        message: 'Unauthorized webhook secret.'
      });
    }

    var action = requestData.action || '';

    if (action === 'ping_drive') {
      return handlePingDrive_(requestData);
    }

    if (action === 'upload_proposal_file') {
      return handleUploadProposalFile_(requestData);
    }

    var ss = SpreadsheetApp.getActiveSpreadsheet();
    if (!ss) {
      return jsonResponse_({
        status: 'error',
        message: 'Spreadsheet aktif tidak ditemukan. Gunakan Spreadsheet bound script untuk aksi sync sheet.'
      });
    }

    // =====================================================================
    // 1. SINKRONISASI SHEET 1: DATA PESERTA PENDAFTARAN
    // =====================================================================
    var sheetPeserta = ss.getSheetByName('Data Peserta') || ss.getSheetByName('Sheet1') || ss.getSheets()[0];
    sheetPeserta.setName('Data Peserta');

    var dataPeserta = requestData.pendaftar || requestData.data || [];
    if (dataPeserta && dataPeserta.length > 0) {
      sheetPeserta.clear();

      var headerPeserta = [['No', 'Timestamp', 'Nama Lengkap', 'NIM', 'Email', 'Kelas', 'No. WhatsApp']];
      sheetPeserta.getRange(1, 1, 1, 7).setValues(headerPeserta);

      var headerRange1 = sheetPeserta.getRange('A1:G1');
      headerRange1.setBackground('#1A467C');
      headerRange1.setFontColor('#FFFFFF');
      headerRange1.setFontWeight('bold');
      headerRange1.setHorizontalAlignment('center');
      headerRange1.setVerticalAlignment('middle');
      sheetPeserta.setRowHeight(1, 35);

      var rowsPeserta = [];
      for (var i = 0; i < dataPeserta.length; i++) {
        var p = dataPeserta[i];
        rowsPeserta.push([
          i + 1,
          p.created_at || p.timestamp || '-',
          p.nama || '-',
          "'" + (p.nim || '-'),
          p.email || '-',
          p.kelas || '-',
          "'" + (p.no_telp || '-')
        ]);
      }

      if (rowsPeserta.length > 0) {
        var dataRange1 = sheetPeserta.getRange(2, 1, rowsPeserta.length, 7);
        dataRange1.setValues(rowsPeserta);

        sheetPeserta.getRange(2, 1, rowsPeserta.length, 1).setHorizontalAlignment('center');
        sheetPeserta.getRange(2, 4, rowsPeserta.length, 1).setHorizontalAlignment('center');
        sheetPeserta.getRange(2, 6, rowsPeserta.length, 1).setHorizontalAlignment('center');
        sheetPeserta.getRange(2, 7, rowsPeserta.length, 1).setHorizontalAlignment('center');

        dataRange1.setBorder(true, true, true, true, true, true, '#DDDDDD', SpreadsheetApp.BorderStyle.SOLID);
      }

      sheetPeserta.setFrozenRows(1);
      for (var c = 1; c <= 7; c++) {
        sheetPeserta.autoResizeColumn(c);
      }
    }

    // =====================================================================
    // 2. SINKRONISASI SHEET 2: KEHADIRAN 7 PERTEMUAN (P1 - P7)
    // =====================================================================
    var dataKehadiran = requestData.kehadiran || [];
    if (dataKehadiran && dataKehadiran.length > 0) {
      var sheetKehadiran = ss.getSheetByName('Kehadiran');
      if (!sheetKehadiran) {
        sheetKehadiran = ss.insertSheet('Kehadiran');
      }
      sheetKehadiran.clear();

      var headerKehadiran = [['No', 'NIM', 'Nama Lengkap', 'Kelas', 'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7', 'Total Hadir', '% Kehadiran']];
      sheetKehadiran.getRange(1, 1, 1, 13).setValues(headerKehadiran);

      var headerRange2 = sheetKehadiran.getRange('A1:M1');
      headerRange2.setBackground('#0F2A4A');
      headerRange2.setFontColor('#FFFFFF');
      headerRange2.setFontWeight('bold');
      headerRange2.setHorizontalAlignment('center');
      headerRange2.setVerticalAlignment('middle');
      sheetKehadiran.setRowHeight(1, 35);

      var rowsKehadiran = [];
      for (var j = 0; j < dataKehadiran.length; j++) {
        var k = dataKehadiran[j];
        rowsKehadiran.push([
          j + 1,
          "'" + (k.nim || '-'),
          k.nama || '-',
          k.kelas || '-',
          k.p1 || '-',
          k.p2 || '-',
          k.p3 || '-',
          k.p4 || '-',
          k.p5 || '-',
          k.p6 || '-',
          k.p7 || '-',
          k.total_hadir !== undefined ? k.total_hadir : 0,
          k.persentase || '0%'
        ]);
      }

      if (rowsKehadiran.length > 0) {
        var dataRange2 = sheetKehadiran.getRange(2, 1, rowsKehadiran.length, 13);
        dataRange2.setValues(rowsKehadiran);

        sheetKehadiran.getRange(2, 1, rowsKehadiran.length, 1).setHorizontalAlignment('center');
        sheetKehadiran.getRange(2, 2, rowsKehadiran.length, 1).setHorizontalAlignment('center');
        sheetKehadiran.getRange(2, 4, rowsKehadiran.length, 1).setHorizontalAlignment('center');
        sheetKehadiran.getRange(2, 5, rowsKehadiran.length, 7).setHorizontalAlignment('center');
        sheetKehadiran.getRange(2, 12, rowsKehadiran.length, 2).setHorizontalAlignment('center');

        var pRange = sheetKehadiran.getRange(2, 5, rowsKehadiran.length, 7);
        var pValues = pRange.getValues();
        var pBackgrounds = [];
        var pFontColors = [];

        for (var r = 0; r < pValues.length; r++) {
          var bgRow = [];
          var fontRow = [];
          for (var col = 0; col < 7; col++) {
            if (pValues[r][col] === 'HADIR') {
              bgRow.push('#DCFCE7');
              fontRow.push('#166534');
            } else {
              bgRow.push('#FFFFFF');
              fontRow.push('#999999');
            }
          }
          pBackgrounds.push(bgRow);
          pFontColors.push(fontRow);
        }
        pRange.setBackgrounds(pBackgrounds);
        pRange.setFontColors(pFontColors);
        pRange.setFontWeight('bold');

        dataRange2.setBorder(true, true, true, true, true, true, '#DDDDDD', SpreadsheetApp.BorderStyle.SOLID);
      }

      sheetKehadiran.setFrozenRows(1);
      for (var c2 = 1; c2 <= 13; c2++) {
        sheetKehadiran.autoResizeColumn(c2);
      }
    }

    return jsonResponse_({
      status: 'success',
      message: 'Data peserta dan kehadiran 7 pertemuan berhasil disinkronkan ke Google Sheets.'
    });
  } catch (error) {
    return jsonResponse_({
      status: 'error',
      message: error.toString()
    });
  }
}

function testOtorisasiDrive() {
  var folder = DriveApp.getFolderById(DEFAULT_PROPOSAL_FOLDER_ID);
  var sub = findOrCreateSubfolder_(folder, '_TEST_INTEGRASI');
  var f = sub.createFile('cek_izin.txt', 'OK', MimeType.PLAIN_TEXT);
  applySafeViewSharing_(f, true);
  f.setTrashed(true);
  Logger.log('Drive WRITE OK: ' + sub.getUrl());
}
