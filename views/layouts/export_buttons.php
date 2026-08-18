<?php
$modulo = $modulo ?? '';
?>
<div class="export-group" style="display:flex; gap:3px; flex-wrap:nowrap;">
    <a href="index.php?page=reportes&tipo=<?= $modulo ?>&formato=excel" class="btn-export btn-export-excel" style="padding:4px 8px;font-size:11px;white-space:nowrap;"><i class="fas fa-file-excel"></i> Excel</a>
    <a href="index.php?page=reportes&tipo=<?= $modulo ?>&formato=pdf" class="btn-export btn-export-pdf" style="padding:4px 8px;font-size:11px;white-space:nowrap;"><i class="fas fa-file-pdf"></i> PDF</a>
    <a href="index.php?page=reportes&tipo=<?= $modulo ?>&formato=print" class="btn-export btn-export-print" style="padding:4px 8px;font-size:11px;white-space:nowrap;"><i class="fas fa-print"></i> Imprimir</a>
</div>
