<?php

namespace Modules\DocumentSystem\Services;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class DownloadStampService
{
    /**
     * Bubuhkan teks informasi unduh (Date & Jam) pada setiap lembar halaman PDF
     * menggunakan script terpisah download_stamp.py (PyMuPDF).
     *
     * @param  string  $sourcePathOrUrl  Local file path atau SAS URL
     * @param  string  $originalFileName Nama file asli
     * @param  string  $timestampText    Teks informasi unduh (misal: 'Diunduh pada: ...')
     * @return string  Absolute path file PDF sementara yang telah dibubuhi teks
     */
    public function stamp(string $sourcePathOrUrl, string $originalFileName, string $timestampText): string
    {
        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $tmpOriginal = $tmpDir . '/stamp_src_' . uniqid() . '_' . basename($originalFileName);
        $tmpOutput   = $tmpDir . '/stamped_' . uniqid() . '_' . basename($originalFileName);

        try {
            if (file_exists($sourcePathOrUrl)) {
                copy($sourcePathOrUrl, $tmpOriginal);
            } else {
                $client = new Client(['timeout' => 60]);
                $client->get($sourcePathOrUrl, ['sink' => $tmpOriginal]);
            }
        } catch (\Throwable $e) {
            @unlink($tmpOriginal);
            throw new \RuntimeException('DownloadStampService: Gagal mengunduh berkas sumber PDF — ' . $e->getMessage());
        }

        $scriptPath = module_path('DocumentSystem', 'scripts/download_stamp.py');
        $pythonBin  = $this->resolvePythonBinary();

        if (!file_exists($scriptPath)) {
            @unlink($tmpOriginal);
            throw new \RuntimeException('DownloadStampService: download_stamp.py tidak ditemukan di ' . $scriptPath);
        }

        $cmd = implode(' ', [
            escapeshellcmd($pythonBin),
            escapeshellarg($scriptPath),
            escapeshellarg($tmpOriginal),
            escapeshellarg($tmpOutput),
            escapeshellarg($timestampText),
        ]);

        $output = [];
        $returnCode = -1;
        exec($cmd . ' 2>&1', $output, $returnCode);

        @unlink($tmpOriginal);

        if ($returnCode !== 0 || !file_exists($tmpOutput)) {
            Log::warning('DownloadStampService: download_stamp.py gagal dengan kode ' . $returnCode . '. Output: ' . implode("\n", $output));
            throw new \RuntimeException('DownloadStampService: pembubuhan cap tanggal dan jam unduh gagal.');
        }

        return $tmpOutput;
    }

    /**
     * Resolusi binary Python 3.
     */
    private function resolvePythonBinary(): string
    {
        $envBin = env('PYTHON_BIN');
        if ($envBin && trim($envBin) !== '') {
            return trim($envBin);
        }

        foreach (['python3', 'python'] as $bin) {
            $path = trim((string) @shell_exec("which {$bin} 2>/dev/null"));
            if ($path !== '') {
                return $path;
            }
        }

        return 'python3';
    }
}
