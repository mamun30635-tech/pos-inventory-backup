<?php

/**
 * প্রজেক্ট ফাইল তালিকা — UTF-8 PDF (tFPDF + DejaVu).
 */
function ame_project_file_list_pdf_bytes(string $root): string
{
    if (!function_exists('ame_easy_update_project_file_index')) {
        require_once __DIR__ . '/easy_update_functions.php';
    }
    require_once __DIR__ . '/tfpdf/tFPDF.php';

    $index = ame_easy_update_project_file_index($root, 8000);
    $lines = explode("\n", ame_easy_update_project_file_index_text($index, true));
    $fontLatin = $root . '/assets/fonts/DejaVuSans.ttf';
    $fontBn = $root . '/assets/fonts/NotoSansBengali-Regular.ttf';
    if (!is_file($fontLatin)) {
        throw new RuntimeException('DejaVuSans.ttf নেই।');
    }
    if (!is_file($fontBn)) {
        $fontBn = $fontLatin;
    }

    $pickFont = static function (string $line) use ($fontBn): string {
        if (preg_match('/[\x{0980}-\x{09FF}]/u', $line)) {
            return 'NotoBn';
        }
        return 'DejaVu';
    };

    $pdf = new tFPDF('P', 'mm', 'A4');
    $pdf->SetMargins(12, 12, 12);
    $pdf->SetAutoPageBreak(true, 12);
    $pdf->AddPage();
    $pdf->AddFont('DejaVu', '', $fontLatin, true);
    $pdf->AddFont('NotoBn', '', $fontBn, true);
    $pdf->SetFont('DejaVu', '', 9);

    foreach ($lines as $line) {
        if ($line === '') {
            $pdf->Ln(2);
            continue;
        }
        $fam = $pickFont($line);
        if (str_starts_with($line, '【') || str_starts_with($line, 'অপনশপ') || str_starts_with($line, 'ভার্সন')
            || str_starts_with($line, 'তৈরি') || str_starts_with($line, 'মোট')) {
            $pdf->SetFont($fam, '', 10);
            $h = 5.2;
        } elseif (str_starts_with($line, '  •')) {
            $pdf->SetFont($fam, '', 8);
            $h = 4;
        } elseif (str_starts_with($line, '=')) {
            $pdf->SetFont($fam, '', 9);
            $h = 4;
        } else {
            $pdf->SetFont($fam, '', 9);
            $h = 4.5;
        }
        $pdf->MultiCell(0, $h, $line);
    }

    return (string)$pdf->Output('S');
}

function ame_project_file_list_pdf_write(string $root, string $destPath): bool
{
    try {
        $bin = ame_project_file_list_pdf_bytes($root);
    } catch (Throwable $e) {
        return false;
    }
    if (strlen($bin) < 500 || substr($bin, 0, 4) !== '%PDF') {
        return false;
    }
    $dir = dirname($destPath);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return file_put_contents($destPath, $bin) !== false;
}