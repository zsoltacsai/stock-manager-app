<?php

class CsvImporter
{
    // Egy valós termékkatalógus ennél jóval kisebb szokott lenni — ez a
    // korlát a feldolgozási idő/memória felső határát adja meg egy
    // (a fájlméret-korlátot amúgy betartó, de rendkívül sok rövid sorból
    // álló) szélsőséges bemenetre, mielőtt a sor-soronkénti normalizálás
    // (ProductRowNormalizer, majd az import-preview.php-beli összesítés)
    // egyáltalán elindulna.
    private const MAX_ROWS = 50000;

    public static function ensureCsv(string $path): string
    {
        $handle = fopen($path, 'rb');
        $head = $handle ? fread($handle, 8) : '';
        if ($handle) {
            fclose($handle);
        }

        $isOleXls = str_starts_with($head, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
        $isZipXlsx = str_starts_with($head, "PK\x03\x04");

        if (!$isOleXls && !$isZipXlsx) {
            return $path;
        }

        try {
            if ($isZipXlsx) {
                require_once __DIR__ . '/XlsxReader.php';
                $rows = XlsxReader::readRows($path);
            } else {
                require_once __DIR__ . '/XlsReader.php';
                $rows = XlsReader::readRows($path);
            }
            return self::writeRowsToCsv($rows);
        } catch (Throwable $e) {
            $sofficeResult = self::tryConvertWithSoffice($path);
            if ($sofficeResult !== null) {
                return $sofficeResult;
            }
            throw new RuntimeException(
                'Ez egy Excel fájl (.xls/.xlsx), és a beolvasása nem sikerült (' . $e->getMessage() . '). ' .
                'Nyisd meg Excelben vagy LibreOffice Calc-ban, és mentsd el "CSV UTF-8 (vesszővel ' .
                'elválasztott)" formátumban, majd töltsd fel újra azt a fájlt.'
            );
        }
    }

    private static function writeRowsToCsv(array $rows): string
    {
        if (empty($rows)) {
            throw new RuntimeException('A fájlból nem sikerült egyetlen sort sem beolvasni.');
        }
        $outputDir = sys_get_temp_dir() . '/stockmanager_import_' . bin2hex(random_bytes(6));
        mkdir($outputDir, 0775, true);
        $csvPath = $outputDir . '/import.csv';

        $fh = fopen($csvPath, 'wb');
        fwrite($fh, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($fh, $row, ',', '"', '\\');
        }
        fclose($fh);

        return $csvPath;
    }

    private static function tryConvertWithSoffice(string $path): ?string
    {
        if (!function_exists('exec') || !self::commandExists('soffice')) {
            return null;
        }

        $outputDir = sys_get_temp_dir() . '/stockmanager_import_' . bin2hex(random_bytes(6));
        mkdir($outputDir, 0775, true);

        $cmd = sprintf(
            'soffice --headless --convert-to csv --outdir %s %s 2>&1',
            escapeshellarg($outputDir),
            escapeshellarg($path)
        );
        exec($cmd, $output, $exitCode);

        $csvFiles = glob($outputDir . '/*.csv');
        if ($exitCode !== 0 || empty($csvFiles)) {
            return null;
        }

        return $csvFiles[0];
    }

    private static function commandExists(string $binary): bool
    {
        $which = @shell_exec('command -v ' . escapeshellarg($binary) . ' 2>/dev/null');
        return !empty(trim((string) $which));
    }

    public static function readRows(string $path, array $fieldMap, int $skipLines = 0): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('A fájl nem olvasható.');
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        if (!mb_check_encoding($content, 'UTF-8')) {
            $converted = @iconv('Windows-1250', 'UTF-8//IGNORE', $content);
            if ($converted !== false) {
                $content = $converted;
            }
        }

        $firstLineEnd = strpos($content, "\n");
        $firstLine = $firstLineEnd !== false ? substr($content, 0, $firstLineEnd) : $content;
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        // Néhány forrás program (pl. Jutasoft raktárkészlet-riportja) a
        // tényleges oszlopfejléc ELŐTT több sornyi riport-metaadatot ad ki
        // (riport címe, szűrési feltételek, nyomtatás dátuma stb.) — ezeket
        // a profil `skip_lines` beállítása jelzi előre, hány sort kell
        // figyelmen kívül hagyni, mielőtt a tényleges fejléc-sor jönne.
        for ($i = 0; $i < $skipLines; $i++) {
            if (fgetcsv($stream, 0, $delimiter, '"', '\\') === false) {
                break;
            }
        }

        $header = fgetcsv($stream, 0, $delimiter, '"', '\\');
        if (!$header) {
            fclose($stream);
            return ['header' => [], 'rows' => [], 'matched_fields' => [], 'unmatched_fields' => array_keys($fieldMap)];
        }
        $header = array_map('trim', $header);

        $indexToField = [];
        $matched = [];
        $unmatched = [];
        foreach ($fieldMap as $internal => $sourceHeader) {
            $idx = array_search($sourceHeader, $header, true);
            if ($idx !== false) {
                $indexToField[$idx] = $internal;
                $matched[] = $internal;
            } else {
                $unmatched[] = $internal;
            }
        }

        $rows = [];
        while (($cols = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            if (count($cols) === 1 && trim((string) $cols[0]) === '') {
                continue;
            }
            if (count($rows) >= self::MAX_ROWS) {
                fclose($stream);
                throw new RuntimeException('A fájl túl sok sort tartalmaz (max. ' . number_format(self::MAX_ROWS, 0, '', ' ') . ' sor importálható egyszerre).');
            }
            $row = [];
            foreach ($indexToField as $idx => $internal) {
                $row[$internal] = isset($cols[$idx]) ? trim((string) $cols[$idx]) : '';
            }
            $rows[] = $row;
        }
        fclose($stream);

        return [
            'header'           => $header,
            'rows'             => $rows,
            'matched_fields'   => $matched,
            'unmatched_fields' => $unmatched,
        ];
    }
}
