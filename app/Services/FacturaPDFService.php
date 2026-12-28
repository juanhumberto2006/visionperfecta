<?php

namespace App\Services;

use App\Models\Compra;
use Barryvdh\DomPDF\Facade\Pdf;

class FacturaPDFService
{
    private function pdf(Compra $compra)
    {
        return Pdf::loadView('pdf.factura', [
            'compra' => $compra,
            'detalles' => $compra->detallesAgrupados(),
        ]);
    }

    public function generarFactura(Compra $compra)
    {
        return $this->pdf($compra)->download($this->nombre($compra));
    }

    public function generarFacturaString(Compra $compra): string
    {
        return $this->pdf($compra)->output();
    }

    public function nombre(Compra $compra): string
    {
        return 'pedido-'.$compra->referencia.'.pdf';
    }
}
