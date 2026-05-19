/**
 * Tutor Junction — Google Sheets Registration Handler
 * ─────────────────────────────────────────────────────
 * HOW TO SET UP (takes ~2 minutes):
 *
 * 1. Open your Google Sheet
 * 2. Click Extensions → Apps Script
 * 3. Delete any existing code and paste ALL of this file
 * 4. Click Save (floppy disk icon)
 * 5. Click Deploy → New Deployment
 * 6. Click the gear icon next to "Type" → Select "Web App"
 * 7. Set "Execute as" → Me
 * 8. Set "Who has access" → Anyone
 * 9. Click Deploy → Authorise → Allow
 * 10. COPY the Web App URL (looks like https://script.google.com/macros/s/ABC123.../exec)
 * 11. Paste that URL into register.php where it says GOOGLE_SHEET_URL
 */

const SHEET_NAME = 'Registrations'; // Tab name — will be created if it doesn't exist

function doPost(e) {
  try {
    const ss    = SpreadsheetApp.getActiveSpreadsheet();
    let   sheet = ss.getSheetByName(SHEET_NAME);

    // Auto-create the sheet tab if it doesn't exist
    if (!sheet) {
      sheet = ss.insertSheet(SHEET_NAME);
    }

    // Add header row on first registration
    if (sheet.getLastRow() === 0) {
      sheet.appendRow([
        'ID', 'Timestamp', 'Full Name', 'Email',
        'Phone', 'Year / Grade', 'Subjects', 'Message', 'Status'
      ]);
      // Bold the header row
      sheet.getRange(1, 1, 1, 9).setFontWeight('bold').setBackground('#15803d').setFontColor('#ffffff');
    }

    const data = JSON.parse(e.postData.contents);
    const id   = sheet.getLastRow(); // Row number acts as ID

    sheet.appendRow([
      id,
      data.timestamp  || new Date().toISOString(),
      data.full_name  || '',
      data.email      || '',
      data.phone      || '',
      data.year_group || '',
      data.subjects   || '',
      data.message    || '',
      'New ✅',
    ]);

    // Auto-resize columns for readability
    sheet.autoResizeColumns(1, 9);

    return ContentService
      .createTextOutput(JSON.stringify({ success: true }))
      .setMimeType(ContentService.MimeType.JSON);

  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({ success: false, error: err.toString() }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}

// Test function — run this manually to verify connection works
function testConnection() {
  const ss    = SpreadsheetApp.getActiveSpreadsheet();
  const sheet = ss.getSheetByName(SHEET_NAME) || ss.insertSheet(SHEET_NAME);
  Logger.log('✅ Connected to sheet: ' + ss.getName());
  Logger.log('✅ Tab: ' + sheet.getName());
  Logger.log('✅ Rows so far: ' + sheet.getLastRow());
}
