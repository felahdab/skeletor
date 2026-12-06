<?php

namespace App\Filament\Infolists\Components\Concerns;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

trait ExportsTimelineToPdf
{
    public function downloadPdf()
    {
        $data = $this->getViewData();
        $filename = 'chronologie-' . Str::slug($data['timelineHeading']) . '.pdf';

        $pdf = Pdf::loadView($this->getTimelinePdfView(), $data)
            ->setPaper('a4', 'landscape');

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf->output();
            },
            $filename,
            ['Content-Type' => 'application/pdf'],
        );
    }

    protected function getTimelinePdfView(): string
    {
        return 'filament.infolists.components.timeline-entry-pdf';
    }
}
