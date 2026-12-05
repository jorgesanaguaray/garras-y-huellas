<?php

namespace App\Services;

use App\Models\Order;
use App\Models\StoreSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class OrderInvoicePdf
{
    public function download(Order $order): Response
    {
        $order->load(['items' => fn ($query) => $query->orderBy('id')]);
        $runtime = storage_path('framework/cache/invoice-pdf');
        File::ensureDirectoryExists($runtime.'/temp');
        File::ensureDirectoryExists($runtime.'/fonts');

        $pdf = Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'storeSettings' => StoreSetting::current(),
        ])->setPaper('a4', 'portrait')->setOptions([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'chroot' => public_path(),
            'tempDir' => $runtime.'/temp',
            'fontDir' => $runtime.'/fonts',
            'fontCache' => $runtime.'/fonts',
        ]);
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $canvas->page_text(440, $canvas->get_height() - 18, 'Página {PAGE_NUM} de {PAGE_COUNT}', $font, 8, [0.37, 0.42, 0.39]);

        $safeNumber = trim(preg_replace('/[^A-Za-z0-9_]+/', '-', Str::ascii($order->number)), '-_');
        $filename = 'Factura-'.($safeNumber ?: 'pedido-'.$order->id).'.pdf';

        return $pdf->download($filename)->withHeaders([
            'Cache-Control' => 'private, no-store, max-age=0, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
