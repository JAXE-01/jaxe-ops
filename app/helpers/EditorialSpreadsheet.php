<?php
class EditorialSpreadsheet {
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const SHEETS = ['contenu' => 'Contenus', 'brief' => 'Briefs et Scripts'];
    private const ID_COLUMNS = ['plan_id', 'livrable_id', 'titre'];

    public static function download(string $format, int $plan, array $rows, array $fields, string $mode): void {
        $name = "editorial-$mode-$plan.$format";
        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::headers($fields), ';', '"', '');
            foreach ($rows as $row) {
                $cells = self::cells($plan, $row, $fields);
                foreach ($cells as &$cell) {
                    if (preg_match("/^(?:[\\x00-\\x20]*[=+@-]|[\\t\\r\\n]|')/", $cell)) {
                        $cell = "'" . $cell;
                    }
                }
                unset($cell);
                fputcsv($out, $cells, ';', '"', '');
            }
            fclose($out);
            return;
        }
        self::requireExcelSupport();
        $path = tempnam(sys_get_temp_dir(), 'editorial-');
        if ($path === false) {
            throw new RuntimeException('Impossible de créer le classeur.');
        }
        try {
            self::writeWorkbook($path, $plan, $rows, $fields);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            readfile($path);
        } finally {
            unlink($path);
        }
    }

    private static function headers(array $fields): array {
        $headers = self::ID_COLUMNS;
        foreach ($fields as $section => $keys) {
            foreach ($keys as $key) {
                $headers[] = $section . '.' . $key;
            }
        }
        return $headers;
    }

    private static function cells(int $plan, array $row, array $fields): array {
        $cells = [(string) $plan, (string) $row['livrable_id'], (string) $row['titre']];
        foreach ($fields as $section => $keys) {
            foreach ($keys as $key) {
                $value = (string) ($row[$section][$key] ?? '');
                $cells[] = preg_match('/^\\\\*\[EFFACER\]$/D', $value) ? '\\' . $value : $value;
            }
        }
        return $cells;
    }

    private static function writeWorkbook(string $path, int $plan, array $rows, array $fields): void {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Impossible d’ouvrir le classeur.');
        }
        $types = '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $rels = '';
        $sheets = '';
        $number = 0;
        foreach (self::SHEETS as $section => $title) {
            ++$number;
            $sheetFields = [$section => $fields[$section]];
            $table = [self::headers($sheetFields)];
            foreach ($rows as $row) {
                $table[] = self::cells($plan, $row, $sheetFields);
            }
            $xml = '<worksheet xmlns="' . self::NS . '"><sheetViews><sheetView workbookViewId="0">'
                . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
                . '</sheetView></sheetViews><cols><col min="1" max="2" width="14" customWidth="1"/>'
                . '<col min="3" max="' . count($table[0]) . '" width="32" customWidth="1"/></cols><sheetData>';
            foreach ($table as $index => $line) {
                $xml .= '<row r="' . ($index + 1) . '">';
                foreach ($line as $column => $value) {
                    $xml .= '<c t="inlineStr"><is>'
                        . self::writeCellText($value, $index > 0 && $table[0][$column] === 'brief.description_publication')
                        . '</is></c>';
                }
                $xml .= '</row>';
            }
            $zip->addFromString("xl/worksheets/sheet$number.xml", $xml . '</sheetData></worksheet>');
            $types .= "<Override PartName=\"/xl/worksheets/sheet$number.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
            $sheets .= "<sheet name=\"$title\" sheetId=\"$number\" r:id=\"rId$number\"/>";
            $rels .= "<Relationship Id=\"rId$number\" Type=\"" . self::REL . "/worksheet\" Target=\"worksheets/sheet$number.xml\"/>";
        }
        $packageTypes = 'http://schemas.openxmlformats.org/package/2006/content-types';
        $packageRels = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $zip->addFromString('[Content_Types].xml', "<Types xmlns=\"$packageTypes\">$types</Types>");
        $zip->addFromString('_rels/.rels', "<Relationships xmlns=\"$packageRels\"><Relationship Id=\"rId1\" Type=\"" . self::REL . '/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', "<Relationships xmlns=\"$packageRels\">$rels</Relationships>");
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="' . self::NS . '" xmlns:r="' . self::REL
            . '"><bookViews><workbookView/></bookViews><sheets>' . $sheets . '</sheets></workbook>');
        if (!$zip->close()) {
            throw new RuntimeException('Impossible d’enregistrer le classeur.');
        }
    }

    private static function writeCellText(string $value, bool $description): string {
        $parts = $description ? preg_split('/\*\*([^*\r\n]+)\*\*/u', $value, -1, PREG_SPLIT_DELIM_CAPTURE) : [$value];
        $xml = '';
        foreach ($parts ?: [$value] as $index => $part) {
            $part = preg_replace('/_(x[0-9a-fA-F]{4}_)/', '_x005F_$1', $part);
            $part = htmlspecialchars($part, ENT_XML1 | ENT_QUOTES | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
            $text = '<t xml:space="preserve">' . str_replace("\r", '&#13;', $part) . '</t>';
            $xml .= count($parts) === 1 ? $text : '<r>' . ($index % 2 ? '<rPr><b/></rPr>' : '') . $text . '</r>';
        }
        return $xml;
    }

    public static function read(string $path, string $format, int $plan, array $fields): array {
        if ($format === 'xlsx') {
            self::requireExcelSupport();
            $tables = self::readWorkbook($path);
        } else {
            $stream = fopen($path, 'rb');
            if ($stream === false) {
                throw new RuntimeException('Fichier CSV illisible.');
            }
            try {
                if (fread($stream, 3) !== "\xEF\xBB\xBF") {
                    rewind($stream);
                }
                $start = ftell($stream);
                $first = (string) fgets($stream);
                $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
                fseek($stream, $start);
                $tables = ['CSV' => []];
                while (($line = fgetcsv($stream, 0, $separator, '"', '')) !== false) {
                    if (count($tables['CSV']) >= 1001) {
                        throw new RuntimeException('Limitez le fichier à 1 000 livrables.');
                    }
                    $tables['CSV'][] = $line;
                }
            } finally {
                fclose($stream);
            }
        }
        $rows = [];
        $errors = [];
        foreach ($tables as $name => $table) {
            $allowed = $name === 'CSV' ? $fields : [array_search($name, self::SHEETS, true) => $fields[array_search($name, self::SHEETS, true)]];
            $headers = array_map(static fn($cell) => trim((string) $cell), array_shift($table) ?? []);
            if (array_diff(self::ID_COLUMNS, $headers) || array_diff($headers, self::headers($allowed))
                || count(array_unique($headers)) !== count($headers)) {
                $errors[] = "$name : en-têtes invalides. Utilisez le modèle fourni.";
                continue;
            }
            $seen = [];
            foreach ($table as $lineNumber => $line) {
                if (count(array_filter($line, static fn($v) => $v !== '' && $v !== null)) === 0) {
                    continue;
                }
                $label = $name . ', ligne ' . ($lineNumber + 2);
                if (count($line) > count($headers)) {
                    $errors[] = "$label : colonnes supplémentaires.";
                    continue;
                }
                $data = array_combine($headers, array_pad($line, count($headers), ''));
                $id = filter_var($data['livrable_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false || (string) $data['plan_id'] !== (string) $plan || isset($seen[$id])) {
                    $errors[] = "$label : identifiant absent, en double ou hors du calendrier.";
                    continue;
                }
                $seen[$id] = true;
                $rows[$id] ??= ['livrable_id' => $id, 'contenu' => [], 'brief' => []];
                foreach ($allowed as $section => $keys) {
                    foreach ($keys as $key) {
                        $value = (string) ($data[$section . '.' . $key] ?? '');
                        if ($value === '') {
                            continue;
                        }
                        if (!mb_check_encoding($value, 'UTF-8') || strlen($value) > 65535 || strpos($value, "\0") !== false) {
                            $errors[] = "$label : contenu invalide ou trop long ($key).";
                            continue;
                        }
                        if ($format === 'csv' && preg_match("/^'(?:[\\x00-\\x20]*[=+@-]|[\\t\\r\\n]|')/", $value)) {
                            $value = substr($value, 1);
                        }
                        if ($value === '[EFFACER]') {
                            $value = '';
                        } elseif (preg_match('/^\\\\+\[EFFACER\]$/D', $value)) {
                            $value = substr($value, 1);
                        }
                        $rows[$id][$section][$key] = $value;
                    }
                }
            }
        }
        return [array_values($rows), $errors];
    }

    private static function readWorkbook(string $path): array {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Classeur Excel illisible.');
        }
        try {
            $book = self::xml($zip, 'xl/workbook.xml');
            $rels = self::xml($zip, 'xl/_rels/workbook.xml.rels');
            $targets = [];
            foreach ($rels->children('http://schemas.openxmlformats.org/package/2006/relationships') as $rel) {
                $attributes = $rel->attributes();
                $targets[(string) $attributes['Id']] = (string) $attributes['Target'];
            }
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach (self::xml($zip, 'xl/sharedStrings.xml')->children(self::NS)->si as $item) {
                    $strings[] = self::cellText($item);
                }
            }
            $tables = [];
            foreach ($book->children(self::NS)->sheets->sheet as $sheet) {
                $name = (string) $sheet->attributes()['name'];
                if (!in_array($name, self::SHEETS, true)) {
                    continue;
                }
                $target = $targets[(string) $sheet->attributes(self::REL)['id']] ?? '';
                if (!preg_match('~^(?:/xl/)?worksheets/[^/]+\.xml$~D', $target)) {
                    throw new RuntimeException("Onglet illisible : $name.");
                }
                $xml = self::xml($zip, $target[0] === '/' ? substr($target, 1) : 'xl/' . $target);
                $tables[$name] = [];
                foreach ($xml->children(self::NS)->sheetData->row as $row) {
                    if (count($tables[$name]) >= 1001) {
                        throw new RuntimeException('Limitez chaque onglet à 1 000 livrables.');
                    }
                    $line = [];
                    $column = 0;
                    foreach ($row->c as $cell) {
                        $attributes = $cell->attributes();
                        $reference = (string) $attributes['r'];
                        if (isset($cell->f)) {
                            throw new RuntimeException("Formule détectée dans $name ($reference). Collez les valeurs.");
                        }
                        if (preg_match('/^([A-Z]{1,2})[0-9]+$/D', $reference, $match)) {
                            $column = 0;
                            foreach (str_split($match[1]) as $letter) {
                                $column = $column * 26 + ord($letter) - 64;
                            }
                            --$column;
                        } elseif ($reference !== '') {
                            throw new RuntimeException("Cellule hors du modèle dans $name.");
                        }
                        $type = (string) $attributes['t'];
                        $line[$column++] = $type === 'inlineStr' ? self::cellText($cell->is)
                            : ($type === 's' ? ($strings[(int) $cell->v] ?? '') : (string) $cell->v);
                    }
                    $tables[$name][] = $line ? array_replace(array_fill(0, max(array_keys($line)) + 1, ''), $line) : [];
                }
            }
            if (count($tables) !== count(self::SHEETS)) {
                throw new RuntimeException('Le classeur doit contenir les onglets Contenus et Briefs et Scripts.');
            }
            return $tables;
        } finally {
            $zip->close();
        }
    }

    private static function xml(ZipArchive $zip, string $entry): SimpleXMLElement {
        $info = $zip->statName($entry);
        if (!$info || $info['size'] > 8 * 1024 * 1024) {
            throw new RuntimeException('Classeur incomplet ou trop volumineux.');
        }
        $raw = $zip->getFromName($entry);
        if ($raw === false || strpos($raw, "\0") !== false || stripos($raw, '<!DOCTYPE') !== false) {
            throw new RuntimeException('Structure XML invalide.');
        }
        $xml = @simplexml_load_string($raw, SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) {
            throw new RuntimeException('Structure XML invalide.');
        }
        return $xml;
    }

    private static function requireExcelSupport(): void {
        if (!class_exists(ZipArchive::class) || !function_exists('simplexml_load_string')) {
            throw new RuntimeException('Excel nécessite les extensions PHP Zip et SimpleXML. Vous pouvez utiliser le CSV.');
        }
    }

    private static function cellText(SimpleXMLElement $item): string {
        $text = (string) $item->t;
        foreach ($item->r as $run) {
            $value = (string) $run->t;
            if (isset($run->rPr->b) && !in_array((string) $run->rPr->b['val'], ['0', 'false'], true)
                && trim($value) !== '' && strpos($value, "\n") === false) {
                $value = '**' . $value . '**';
            }
            $text .= $value;
        }
        return preg_replace_callback('/_x([0-9a-fA-F]{4})_/', static function (array $match): string {
            $code = hexdec($match[1]);
            return $code === 9 || $code === 10 || $code === 13 || $code >= 32
                ? mb_chr($code, 'UTF-8') : '';
        }, $text) ?? $text;
    }
}
