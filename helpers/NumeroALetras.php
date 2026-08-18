<?php
class NumeroALetras {
    public static function convertir($numero) {
        $entero = (int) floor($numero);
        $decimales = (int) round(($numero - $entero) * 100);
        $letras = self::convertirEntero($entero);
        return trim($letras) . ' CON ' . str_pad((string)$decimales, 2, '0', STR_PAD_LEFT) . '/100';
    }

    private static function convertirEntero($n) {
        if ($n === 0) return 'CERO';
        if ($n === 1) return 'UN';

        $unidades = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
        $decenas = ['DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];
        $veintenas = ['VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
        $centenas = ['CIEN', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

        if ($n >= 1000000) {
            $millones = intdiv($n, 1000000);
            $resto = $n % 1000000;
            $prefix = $millones === 1 ? 'UN MILLON' : self::convertirEntero($millones) . ' MILLONES';
            return trim($prefix . ' ' . ($resto > 0 ? self::convertirEntero($resto) : ''));
        }

        if ($n >= 1000) {
            $miles = intdiv($n, 1000);
            $resto = $n % 1000;
            $prefix = $miles === 1 ? 'MIL' : self::convertirEntero($miles) . ' MIL';
            return trim($prefix . ' ' . ($resto > 0 ? self::convertirEntero($resto) : ''));
        }

        if ($n >= 100) {
            if ($n === 100) return 'CIEN';
            $c = intdiv($n, 100);
            $resto = $n % 100;
            $prefix = $c === 1 ? 'CIENTO' : $centenas[$c - 1];
            return trim($prefix . ' ' . ($resto > 0 ? self::convertirEntero($resto) : ''));
        }

        if ($n >= 20) {
            $d = intdiv($n, 10);
            $u = $n % 10;
            if ($u === 0) return $veintenas[$d - 2];
            if ($d === 2) return 'VEINTI' . strtolower($unidades[$u]);
            return $veintenas[$d - 2] . ' Y ' . $unidades[$u];
        }

        if ($n >= 10) return $decenas[$n - 10];
        return $unidades[$n];
    }
}
