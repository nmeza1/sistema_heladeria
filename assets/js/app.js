document.addEventListener('DOMContentLoaded', function() {
    var layout = document.querySelector('.layout');
    var toggleBtn = document.querySelector('.sidebar-toggle');
    var overlay = document.getElementById('sidebarOverlay');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            layout.classList.toggle('sidebar-open');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function() {
            layout.classList.remove('sidebar-open');
        });
    }
});

function exportarTabla(tipo, selector, titulo) {
    var tabla = document.querySelector(selector);
    if (!tabla) { alert('No se encontro la tabla para exportar'); return; }
    var html = '<table>' + tabla.outerHTML + '</table>';
    html = '<h2>' + titulo + '</h2><br>' + html;
    var style = '<style>' +
        'body{font:12px sans-serif;padding:20px;color:#000;}' +
        'h2{font-size:18px;margin-bottom:10px;}' +
        'table{border-collapse:collapse;width:100%;font-size:11px;}' +
        'th,td{border:1px solid #999;padding:4px 8px;text-align:left;}' +
        'th{background:#0f1d35;color:#fff;font-weight:600;}' +
        'tr:nth-child(even){background:#f5f5f5;}' +
        '.badge{padding:2px 6px;border-radius:3px;font-size:10px;}' +
        '.badge-success{background:#d4edda;color:#155724;}' +
        '.badge-danger{background:#f8d7da;color:#721c24;}' +
        '.badge-warning{background:#fff3cd;color:#856404;}' +
        '.badge-info{background:#d1ecf1;color:#0c5460;}' +
        '.badge-primary{background:#cce5ff;color:#004085;}' +
        '.badge-secondary{background:#e2e3e5;color:#383d41;}' +
        '</style>';

    if (tipo === 'excel') {
        var full = '<html><head><meta charset="UTF-8">' + style + '</head><body>' + html + '</body></html>';
        var blob = new Blob([full], { type: 'application/vnd.ms-excel' });
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = titulo.replace(/[^a-zA-Z0-9_]/g, '_') + '.xls';
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        URL.revokeObjectURL(a.href);
    } else {
        var w = window.open('', '_blank');
        w.document.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' + titulo + '</title>' + style + '</head><body>' + html + '</body></html>');
        w.document.close();
        if (tipo === 'print') {
            w.onload = function() { w.focus(); setTimeout(function() { w.print(); w.close(); }, 500); };
        }
    }
}
