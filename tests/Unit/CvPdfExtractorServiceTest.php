<?php

namespace Tests\Unit;

use App\Services\CvPdfExtractorService;
use App\Services\Evaluation\HarvardResumePdfGenerator;
use PHPUnit\Framework\TestCase;

class CvPdfExtractorServiceTest extends TestCase
{
    public function test_extrae_texto_de_pdf_valido_estilo_harvard(): void
    {
        $generator = new HarvardResumePdfGenerator();
        $extractor = new CvPdfExtractorService();

        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tm_unit_valid_' . uniqid() . '.pdf';
        $generator->generateToFile([
            'nombre' => 'Ana Perez Test',
            'titular' => 'Ingeniera de Software PHP y Laravel',
            'resumen' => 'Cuatro anos desarrollando APIs REST con MySQL y pruebas automatizadas.',
            'habilidades' => ['Backend' => 'PHP, Laravel, MySQL, Docker'],
        ], $tmpFile);

        try {
            $result = $extractor->extractFromFile($tmpFile);
            $this->assertSame('procesado', $result['estado_extraccion']);
            $this->assertNull($result['extraccion_error']);
            $this->assertStringContainsString('Ana Perez Test', (string) $result['texto_extraido']);
            $this->assertStringContainsString('Laravel', (string) $result['texto_extraido']);
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_detecta_pdf_corrupto_o_archivo_inexistente(): void
    {
        $extractor = new CvPdfExtractorService();

        $missing = $extractor->extractFromFile(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'no_existe_tm.pdf');
        $this->assertSame('error', $missing['estado_extraccion']);
        $this->assertNull($missing['texto_extraido']);

        $corruptFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tm_unit_corrupt_' . uniqid() . '.pdf';
        file_put_contents($corruptFile, 'archivo corrupto sin estructura pdf');

        try {
            $corrupt = $extractor->extractFromFile($corruptFile);
            $this->assertSame('error', $corrupt['estado_extraccion']);
            $this->assertNull($corrupt['texto_extraido']);
            $this->assertNotEmpty($corrupt['extraccion_error']);
        } finally {
            @unlink($corruptFile);
        }
    }

    public function test_detecta_pdf_sin_capa_de_texto(): void
    {
        $extractor = new CvPdfExtractorService();
        $emptyPdf = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tm_unit_empty_' . uniqid() . '.pdf';

        $objs = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 4\n0000000000 65535 f \n";
        for ($i = 1; $i <= 3; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
        file_put_contents($emptyPdf, $pdf);

        try {
            $result = $extractor->extractFromFile($emptyPdf);
            $this->assertSame('sin_texto', $result['estado_extraccion']);
            $this->assertNull($result['texto_extraido']);
        } finally {
            @unlink($emptyPdf);
        }
    }
}
