<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

trait ConvertsDocumentsToPdf
{
    public function convertToPdf(string $filePath, $outputDirectory = 'manuscripts/previews')
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        if ($extension === 'pdf') {
            return $filePath;
        }

        $pdfPreviewPath = null;

        if (in_array($extension, ['docx', 'doc'])) {
            $filenameWithoutExt = pathinfo($filePath, PATHINFO_FILENAME);
            $uniqueString = Str::random(10);
            $pdfFileName = $filenameWithoutExt . '-' . $uniqueString . '.pdf';
            
            $outputDir = Storage::disk('public')->path($outputDirectory);
            
            if (!file_exists($outputDir)) {
                mkdir($outputDir, 0777, true);
            }

            $cleanRelativePath = ltrim(str_replace('public/', '', $filePath), '/');
            $inputFullPath = Storage::disk('public')->path($cleanRelativePath);

            $sofficePath = env('LIBREOFFICE_PATH', '/usr/bin/soffice');

            if (file_exists($sofficePath)) {
                @exec("$sofficePath --headless --convert-to pdf " . escapeshellarg($inputFullPath) . " --outdir " . escapeshellarg($outputDir));
                
                $defaultConvertedName = $filenameWithoutExt . '.pdf';
                $defaultGeneratedPath = $outputDir . '/' . $defaultConvertedName;
                $targetUniquePath = $outputDir . '/' . $pdfFileName;

                if (file_exists($defaultGeneratedPath)) {
                    rename($defaultGeneratedPath, $targetUniquePath);
                }

                $relativePdfPath = $outputDirectory . '/' . $pdfFileName;

                if (Storage::disk('public')->exists($relativePdfPath)) {
                    $pdfPreviewPath = $relativePdfPath;
                }
            }
        }

        return $pdfPreviewPath ?? $filePath;
    }
}