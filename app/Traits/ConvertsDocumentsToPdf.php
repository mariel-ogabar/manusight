<?php

namespace App\Traits;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

trait ConvertsDocumentsToPdf
{
    public function convertToPdf($docxPath, $destinationFolder = 'manuscripts/previews')
    {
        $fullPath = Storage::disk('public')->path($docxPath);
        $textHtml = "<p>Unable to parse document text.</p>";

        $zip = new ZipArchive;
        if ($zip->open($fullPath) === TRUE) {
            $xmlContent = $zip->getFromName('word/document.xml');
            $zip->close();

            if ($xmlContent) {
                $dom = new \DOMDocument();
                $dom->loadXML($xmlContent);
                $paragraphs = $dom->getElementsByTagName('p');
                
                // Idinagdag natin ang CSS para sa justify, font-family, font-size, at margins
                $textHtml = "<html><head><style>
                    body {
                        font-family: 'Times New Roman', Times, serif;
                        font-size: 12pt;
                        line-height: 1.5;
                        color: #000;
                        padding: 40px;
                        text-align: justify;
                    }
                    p {
                        margin-bottom: 12pt;
                        text-align: justify;
                    }
                    h1, h2, h3 {
                        text-align: center;
                        font-weight: bold;
                    }
                </style></head><body>";

                foreach ($paragraphs as $p) {
                    $textHtml .= "<p>" . htmlspecialchars($p->nodeValue) . "</p>";
                }
                $textHtml .= "</body></html>";
            }
        }

        $pdf = Pdf::loadHtml($textHtml);
        
        $filename = pathinfo($docxPath, PATHINFO_FILENAME) . '-' . uniqid() . '.pdf';
        $destination = $destinationFolder . '/' . $filename;

        Storage::disk('public')->put($destination, $pdf->output());

        return $destination;
    }
}