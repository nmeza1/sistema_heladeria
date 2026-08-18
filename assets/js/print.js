/**
 * Modulo de Impresion Termica 80mm
 * Soporta: IP/LAN, Bluetooth (RawBT), Preview en pantalla
 */
const ThermalPrint = {
    config: {
        empresa: 'Heladeria & Crackies',
        moneda: 'S/',
        charPerLine: 48,
        paperWidth: 80,
    },

    /**
     * Imprimir venta
     * @param {number} ventaId - ID de la venta
     * @param {string} metodo - 'ip' | 'bluetooth' | 'preview'
     * @param {string} tipo - 'ticket' | '80mm'
     */
    async imprimir(ventaId, metodo = 'preview', tipo = 'ticket') {
        try {
            const response = await fetch('api/print.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    venta_id: ventaId,
                    metodo: metodo,
                    tipo: tipo
                })
            });

            const result = await response.json();

            if (!result.success) {
                ThermalPrint.mostrarError(result.error || 'Error al imprimir');
                return false;
            }

            // Si es Bluetooth, abrir app
            if (result.method === 'bluetooth' && result.data) {
                ThermalPrint.abrirBluetooth(result.data);
                return true;
            }

            // Si es preview, mostrar en modal
            if (result.buffer) {
                ThermalPrint.mostrarPreview(result.buffer);
                return true;
            }

            // Impresion directa por IP
            if (result.bytes) {
                ThermalPrint.mostrarExito(`Enviado a impresora (${result.bytes} bytes)`);
                return true;
            }

            return true;
        } catch (error) {
            ThermalPrint.mostrarError('Error de conexion: ' + error.message);
            return false;
        }
    },

    /**
     * Imprimir directo por IP (sin pasar por el servidor)
     */
    imprimirDirecta(ventaId) {
        const ip = prompt('IP de la impresora:', localStorage.getItem('impresora_ip') || '192.168.1.100');
        if (!ip) return;

        localStorage.setItem('impresora_ip', ip);
        ThermalPrint.imprimir(ventaId, 'ip', 'ticket');
    },

    /**
     * Preparar para Bluetooth (RawBT)
     */
    async imprimirBluetooth(ventaId) {
        const result = await ThermalPrint.imprimir(ventaId, 'bluetooth', 'ticket');
        return result;
    },

    /**
     * Vista previa del ticket
     */
    async verTicket(ventaId) {
        await ThermalPrint.imprimir(ventaId, 'preview', 'ticket');
    },

    /**
     * Mostrar preview en modal
     */
    mostrarPreview(buffer) {
        // Crear modal si no existe
        let modal = document.getElementById('printPreviewModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'printPreviewModal';
            modal.className = 'modal-overlay';
            modal.innerHTML = `
                <div class="modal" style="max-width:400px;">
                    <div class="modal-title">
                        <i class="fas fa-print"></i> Vista Previa del Ticket
                    </div>
                    <div id="printPreviewContent" style="
                        background:#fff;
                        border:1px solid #ddd;
                        border-radius:4px;
                        padding:16px;
                        font-family: 'Courier New', monospace;
                        font-size:11px;
                        line-height:1.4;
                        white-space:pre;
                        overflow-x:auto;
                        max-height:500px;
                        overflow-y:auto;
                    "></div>
                    <div class="modal-footer" style="display:flex; gap:6px; flex-wrap:wrap;">
                        <button class="btn btn-outline" onclick="ThermalPrint.cerrarPreview()">
                            <i class="fas fa-times"></i> Cerrar
                        </button>
                        <button class="btn btn-accent" onclick="ThermalPrint.imprimirDirectaFromPreview()">
                            <i class="fas fa-print"></i> Imprimir por IP
                        </button>
                        <button class="btn btn-success" onclick="ThermalPrint.compartirBluetooth()">
                            <i class="fab fa-bluetooth-b"></i> Bluetooth
                        </button>
                        <button class="btn btn-info" onclick="ThermalPrint.descargarTicket()">
                            <i class="fas fa-download"></i> Descargar
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }

        document.getElementById('printPreviewContent').textContent = buffer;
        modal.classList.add('open');

        // Guardar buffer actual
        ThermalPrint._currentBuffer = buffer;
    },

    cerrarPreview() {
        const modal = document.getElementById('printPreviewModal');
        if (modal) modal.classList.remove('open');
    },

    /**
     * Abrir app Bluetooth (RawBT)
     */
    abrirBluetooth(data) {
        if (data.rawbt_url) {
            // Intentar abrir RawBT directamente
            window.location.href = data.rawbt_url;
        } else if (data.share_text) {
            // Fallback: usar Web Share API
            ThermalPrint.compartirTexto(data.share_text);
        }
    },

    /**
     * Compartir ticket por Bluetooth
     */
    async compartirBluetooth() {
        const buffer = ThermalPrint._currentBuffer;
        if (!buffer) return;

        const base64 = btoa(unescape(encodeURIComponent(buffer)));
        const rawbtUrl = `rawbt:base64,${base64}`;

        // Intentar abrir RawBT
        try {
            window.location.href = rawbtUrl;
        } catch (e) {
            // Fallback: Web Share
            ThermalPrint.compartirTexto(buffer);
        }
    },

    /**
     * Compartir texto (Web Share API o fallback)
     */
    async compartirTexto(texto) {
        if (navigator.share) {
            try {
                await navigator.share({
                    title: 'Ticket de Venta',
                    text: texto,
                });
            } catch (e) {
                // Usuario cancelo
            }
        } else {
            // Fallback: copiar al portapapeles
            try {
                await navigator.clipboard.writeText(texto);
                ThermalPrint.mostrarExito('Ticket copiado al portapapeles');
            } catch (e) {
                // Fallback: textarea
                const ta = document.createElement('textarea');
                ta.value = texto;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                ThermalPrint.mostrarExito('Ticket copiado');
            }
        }
    },

    /**
     * Descargar ticket como archivo
     */
    descargarTicket() {
        const buffer = ThermalPrint._currentBuffer;
        if (!buffer) return;

        const blob = new Blob([buffer], { type: 'text/plain;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `ticket_${new Date().toISOString().slice(0,10)}.txt`;
        a.click();
        URL.revokeObjectURL(url);
    },

    imprimirDirectaFromPreview() {
        const ip = prompt('IP de la impresora:', localStorage.getItem('impresora_ip') || '192.168.1.100');
        if (!ip) return;
        localStorage.setItem('impresora_ip', ip);
        ThermalPrint.imprimir(ThermalPrint._currentVentaId || 0, 'ip', 'ticket');
    },

    // ==================== UI Helpers ====================

    mostrarExito(msg) {
        ThermalPrint.mostrarNotificacion(msg, 'success');
    },

    mostrarError(msg) {
        ThermalPrint.mostrarNotificacion(msg, 'error');
    },

    mostrarNotificacion(msg, tipo) {
        const div = document.createElement('div');
        div.style.cssText = `
            position:fixed; top:20px; right:20px; z-index:10000;
            padding:12px 20px; border-radius:8px; font-size:13px;
            font-weight:500; box-shadow:0 4px 12px rgba(0,0,0,0.15);
            animation: slideIn .3s ease;
            background:${tipo === 'success' ? '#10b981' : '#ef4444'};
            color:#fff;
        `;
        div.textContent = msg;
        document.body.appendChild(div);
        setTimeout(() => div.remove(), 3000);
    },

    // ==================== Configuracion ====================

    async guardarConfig(config) {
        localStorage.setItem('impresora_ip', config.ip || '');
        localStorage.setItem('impresora_puerto', config.puerto || '9100');
        localStorage.setItem('impresora_metodo', config.metodo || 'ip');
    },

    getConfig() {
        return {
            ip: localStorage.getItem('impresora_ip') || '192.168.1.100',
            puerto: localStorage.getItem('impresora_puerto') || '9100',
            metodo: localStorage.getItem('impresora_metodo') || 'ip',
        };
    }
};

// Estilos para animacion
const style = document.createElement('style');
style.textContent = `@keyframes slideIn { from { transform:translateX(100px); opacity:0; } to { transform:translateX(0); opacity:1; } }`;
document.head.appendChild(style);
