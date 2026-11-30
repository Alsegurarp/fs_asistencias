<?php
declare(strict_types=1);

// El PDF de las descargas, con FPDF: escribe renglón por renglón, así que no
// tiene tope de renglones ni arma el documento entero en memoria. Las fuentes
// base de FPDF usan Windows-1252, que cubre el español.

final class ReportePdf extends FPDF
{
    private const AZUL = [28, 74, 156];
    private const TINTA = [18, 35, 63];
    private const TENUE = [74, 90, 117];
    private const LINEA = [226, 232, 242];
    private const RAYADO = [243, 246, 251];
    private const ALTO_LINEA = 4.2;

    private array $columnas = [];
    private array $anchos = [];
    private bool $enTabla = false;

    public function __construct()
    {
        // Carta horizontal en todas las páginas, también en las que agrega el salto automático.
        parent::__construct('L', 'mm', 'Letter');
    }

    public static function texto(string $valor): string
    {
        $convertido = iconv('UTF-8', 'windows-1252//TRANSLIT', $valor);
        return $convertido === false ? $valor : $convertido;
    }

    public function Header(): void
    {
        if ($this->enTabla) {
            $this->encabezadoDeTabla();
        }
    }

    public function Footer(): void
    {
        $this->SetY(-10);
        $this->SetFont('Helvetica', '', 7);
        $this->SetTextColor(...self::TENUE);
        $this->Cell(0, 4, self::texto('Generado por Zenit · Página ' . $this->PageNo() . ' de {nb}'));
    }

    /** Título, datos de la auditoría y la tabla completa. */
    public function reporte(string $titulo, array $encabezado, array $columnas, array $filas): void
    {
        $this->AliasNbPages();
        $this->SetMargins(10, 10, 10);
        $this->SetAutoPageBreak(true, 14);
        $this->AddPage();
        $this->SetFont('Helvetica', 'B', 15);
        $this->SetTextColor(...self::AZUL);
        $this->Cell(0, 8, self::texto($titulo), 0, 1);
        $this->Ln(1);
        foreach ($encabezado as $campo => $valor) {
            $this->SetFont('Helvetica', '', 8);
            $this->SetTextColor(...self::TENUE);
            $this->Cell(42, 4.5, self::texto((string) $campo));
            $this->SetFont('Helvetica', 'B', 8);
            $this->SetTextColor(...self::TINTA);
            $this->MultiCell(0, 4.5, self::texto((string) $valor), 0, 'L');
        }
        $this->Ln(3);
        $this->columnas = array_map(self::texto(...), $columnas);
        $this->anchos = $this->anchosDeColumna(array_map(fn ($fila) => array_map(fn ($v) => self::texto((string) $v), $fila), $filas));
        $this->encabezadoDeTabla();
        $this->enTabla = true;
        $this->SetFont('Helvetica', '', 7.5);
        foreach ($filas as $i => $fila) {
            $this->renglon(array_map(fn ($v) => self::texto((string) $v), array_values($fila)), $i % 2 === 1);
        }
    }

    /**
     * El ancho de cada columna sale de su contenido. Ninguna baja de su palabra
     * más larga (así no se parten palabras) y el resto del ancho de la página se
     * reparte según lo que pide cada una. Basta una muestra de renglones.
     */
    private function anchosDeColumna(array $filas): array
    {
        $disponible = $this->GetPageWidth() - $this->lMargin - $this->rMargin;
        $palabraMasLarga = fn (string $texto) => max(array_map(fn ($p) => $this->GetStringWidth($p), explode(' ', $texto)) ?: [0]) + 7;
        $this->SetFont('Helvetica', 'B', 7);
        $minimos = array_map($palabraMasLarga, $this->columnas);
        $deseados = array_map(fn ($c) => $this->GetStringWidth($c) + 7, $this->columnas);
        $this->SetFont('Helvetica', '', 7.5);
        foreach (array_slice($filas, 0, 400) as $fila) {
            foreach ($fila as $i => $valor) {
                $minimos[$i] = max($minimos[$i] ?? 0, min($palabraMasLarga($valor), 40));
                $deseados[$i] = max($deseados[$i] ?? 0, min($this->GetStringWidth($valor) + 7, 80));
            }
        }
        $sobrante = max(0, $disponible - array_sum($minimos));
        $extra = array_map(fn ($d, $m) => max(0, $d - $m), $deseados, $minimos);
        $totalExtra = array_sum($extra) ?: 1;
        $anchos = array_map(fn ($m, $e) => $m + $sobrante * $e / $totalExtra, $minimos, $extra);
        // Si ni los mínimos caben, se reduce todo en proporción.
        $total = array_sum($anchos);
        return array_map(fn ($ancho) => $ancho * $disponible / $total, $anchos);
    }

    private function encabezadoDeTabla(): void
    {
        $this->SetFont('Helvetica', 'B', 7);
        $this->SetFillColor(...self::AZUL);
        $this->SetTextColor(255, 255, 255);
        $alto = max(array_map(fn ($c, $w) => $this->lineas($c, $w), $this->columnas, $this->anchos)) * self::ALTO_LINEA + 2;
        $this->celdas($this->columnas, $alto, true);
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(...self::TINTA);
    }

    private function renglon(array $valores, bool $rayado): void
    {
        $alto = max(array_map(fn ($v, $w) => $this->lineas($v, $w), $valores, $this->anchos)) * self::ALTO_LINEA + 2;
        if ($this->GetY() + $alto > $this->PageBreakTrigger) {
            $this->AddPage($this->CurOrientation, $this->CurPageSize);
        }
        $this->SetFillColor(...($rayado ? self::RAYADO : [255, 255, 255]));
        $this->celdas($valores, $alto, true);
        $this->SetDrawColor(...self::LINEA);
        $this->Line($this->lMargin, $this->GetY(), $this->GetPageWidth() - $this->rMargin, $this->GetY());
    }

    /** Una fila de celdas del mismo alto; el texto largo se acomoda en varias líneas. */
    private function celdas(array $valores, float $alto, bool $relleno): void
    {
        $x = $this->lMargin;
        $y = $this->GetY();
        foreach ($valores as $i => $valor) {
            $ancho = $this->anchos[$i];
            if ($relleno) {
                $this->Rect($x, $y, $ancho, $alto, 'F');
            }
            $this->SetXY($x + 1, $y + 1);
            $this->MultiCell($ancho - 2, self::ALTO_LINEA, $valor, 0, 'L');
            $x += $ancho;
        }
        $this->SetXY($this->lMargin, $y + $alto);
    }

    /** Cuántas líneas ocupa un texto en un ancho dado, con el ajuste de MultiCell. */
    private function lineas(string $texto, float $ancho): int
    {
        $util = ($ancho - 2 - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $anchos = $this->CurrentFont['cw'];
        $lineas = 1;
        $actual = $espacio = 0;
        $ultimoEspacio = -1;
        $largo = strlen($texto);
        for ($i = 0; $i < $largo; $i++) {
            $c = $texto[$i];
            if ($c === "\n") {
                $lineas++;
                $actual = 0;
                $ultimoEspacio = -1;
                continue;
            }
            if ($c === ' ') {
                $ultimoEspacio = $i;
                $espacio = $actual;
            }
            $actual += $anchos[$c] ?? 500;
            if ($actual > $util) {
                $lineas++;
                $actual = $ultimoEspacio >= 0 ? $actual - $espacio - ($anchos[' '] ?? 278) : $anchos[$c] ?? 500;
                $ultimoEspacio = -1;
            }
        }
        return $lineas;
    }
}
