

const TOKEN = 'CHANGE_ME';

function doGet(e) {
  if (e.parameter.token !== TOKEN) return ContentService.createTextOutput('forbidden');
  var u = e.parameter.url || '';
  if (!/^https:\/\/t\.me\/s\//.test(u)) return ContentService.createTextOutput('bad url');
  var r = UrlFetchApp.fetch(u, {
    muteHttpExceptions: true,
    followRedirects: true,
    headers: { 'User-Agent': 'Mozilla/5.0' }
  });
  return ContentService.createTextOutput(r.getContentText());
}
