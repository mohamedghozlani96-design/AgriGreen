<?php
declare(strict_types=1);

/**
 * Générateur Excel (.xlsx OpenXML) natif PHP sans librairie externe ni ZipArchive.
 * Produit un classeur multi-onglets mis en forme (bannière AgriGreen, KPI, zébrage,
 * formats numériques, formules =SUM()/=AVERAGE(), filtres automatiques et onglet Statistiques).
 */
final class IrrigationExcelExporter
{
    /**
     * Construit les octets binaires d'un fichier .xlsx valide.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, mixed> $kpis
     * @param array<string, mixed> $filters
     */
    public static function buildXlsx(
        array $rows,
        array $kpis,
        bool $includeOwner = false,
        array $filters = [],
        string $scopeLabel = 'Espace Agriculteur'
    ): string {
        $sheet1 = self::buildHistorySheet($rows, $kpis, $includeOwner, $filters, $scopeLabel);
        $sheet2 = self::buildStatsSheet($kpis, $scopeLabel);

        $files = [
            '[Content_Types].xml' => self::contentTypesXml(),
            '_rels/.rels' => self::rootRelsXml(),
            'xl/workbook.xml' => self::workbookXml(),
            'xl/_rels/workbook.xml.rels' => self::workbookRelsXml(),
            'xl/styles.xml' => self::stylesXml(),
            'xl/worksheets/sheet1.xml' => $sheet1,
            'xl/worksheets/sheet2.xml' => $sheet2,
        ];

        return self::packZip($files);
    }

    /** Envoie la réponse HTTP .xlsx en téléchargement direct. */
    public static function sendXlsxResponse(
        array $rows,
        array $kpis,
        bool $includeOwner,
        string $filename,
        array $filters = [],
        string $scopeLabel = 'Espace Agriculteur'
    ): never {
        $binary = self::buildXlsx($rows, $kpis, $includeOwner, $filters, $scopeLabel);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo $binary;
        exit;
    }

    private static function buildHistorySheet(
        array $rows,
        array $kpis,
        bool $includeOwner,
        array $filters,
        string $scopeLabel
    ): string {
        $lastColIdx = $includeOwner ? 9 : 8; // I ou H
        $lastCol = self::colLetter($lastColIdx);
        $generated = date('d/m/Y à H:i');

        $filterParts = [];
        if (!empty($filters['date_debut'])) {
            $filterParts[] = 'Du ' . $filters['date_debut'];
        }
        if (!empty($filters['date_fin'])) {
            $filterParts[] = 'Au ' . $filters['date_fin'];
        }
        if (!empty($filters['parcelle_id'])) {
            $filterParts[] = 'Parcelle #' . (int)$filters['parcelle_id'];
        }
        if (!empty($filters['plan_id'])) {
            $filterParts[] = 'Plan #' . (int)$filters['plan_id'];
        }
        $filterText = $filterParts ? implode(' · ', $filterParts) : 'Toutes les données';

        // Largeurs de colonnes soignées
        $widths = $includeOwner
            ? [1 => 9, 2 => 16, 3 => 18, 4 => 26, 5 => 22, 6 => 18, 7 => 17, 8 => 14, 9 => 18]
            : [1 => 9, 2 => 16, 3 => 28, 4 => 24, 5 => 19, 6 => 18, 7 => 15, 8 => 19];

        $colsXml = '<cols>';
        foreach ($widths as $i => $w) {
            $colsXml .= '<col min="' . $i . '" max="' . $i . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $merges = [
            'A1:' . $lastCol . '1',
            'A2:' . $lastCol . '2',
        ];

        $rowsXml = '';
        // Row 1 : Bannière titre AgriGreen
        $rowsXml .= '<row r="1" ht="34" customHeight="1">'
            . self::strCell('A1', 'AgriGreen — Rapport d\'Irrigation & Historique des Arrosages', 1);
        for ($c = 2; $c <= $lastColIdx; $c++) {
            $rowsXml .= '<c r="' . self::colLetter($c) . '1" s="1"/>';
        }
        $rowsXml .= '</row>';

        // Row 2 : Sous-titre méta
        $subtitle = $scopeLabel . '   |   Généré le ' . $generated . '   |   Filtre : ' . $filterText;
        $rowsXml .= '<row r="2" ht="22" customHeight="1">'
            . self::strCell('A2', $subtitle, 2);
        for ($c = 2; $c <= $lastColIdx; $c++) {
            $rowsXml .= '<c r="' . self::colLetter($c) . '2" s="2"/>';
        }
        $rowsXml .= '</row>';

        // Row 3 : Espace
        $rowsXml .= '<row r="3" ht="8" customHeight="1"/>';

        // Rows 4 & 5 : Bandeau KPI synthétique
        $topParcel = $kpis['top_parcel'] ?? null;
        $topParcelText = $topParcel ? (string)$topParcel['nom'] : 'Aucune';
        $kpiCards = [
            ['Volume total (m³)', (float)($kpis['total_water'] ?? 0), 12],
            ['Arrosages', (int)($kpis['total_arrosages'] ?? 0), 13],
            ['Durée moy. (min)', round((float)($kpis['avg_duration'] ?? 0), 1), 12],
            ['Débit moy. (m³/min)', round((float)($kpis['avg_flow'] ?? 0), 3), 14],
            ['Parcelle n°1', $topParcelText, 11],
            ['Plans actifs', (int)($kpis['active_plans'] ?? 0) . ' / ' . (int)($kpis['total_plans'] ?? 0), 11],
        ];
        // Remplir les 6 premières colonnes avec les cartes KPI
        $rowsXml .= '<row r="4" ht="19" customHeight="1">';
        foreach ($kpiCards as $idx => $card) {
            $col = self::colLetter($idx + 1);
            $rowsXml .= self::strCell($col . '4', (string)$card[0], 10);
        }
        $rowsXml .= '</row>';

        $rowsXml .= '<row r="5" ht="25" customHeight="1">';
        foreach ($kpiCards as $idx => $card) {
            $col = self::colLetter($idx + 1);
            if (is_int($card[1]) || is_float($card[1])) {
                $rowsXml .= self::numCell($col . '5', (float)$card[1], (int)$card[2]);
            } else {
                $rowsXml .= self::strCell($col . '5', (string)$card[1], (int)$card[2]);
            }
        }
        $rowsXml .= '</row>';

        // Row 6 : Espace
        $rowsXml .= '<row r="6" ht="10" customHeight="1"/>';

        // Row 7 : En-têtes du tableau
        $headers = ['ID', 'Date d\'arrosage'];
        if ($includeOwner) {
            $headers[] = 'Agriculteur';
        }
        $headers = array_merge($headers, [
            'Plan d\'irrigation',
            'Parcelle',
            'Méthode',
            'Quantité (m³)',
            'Durée (min)',
            'Débit (m³/min)',
        ]);
        $rowsXml .= '<row r="7" ht="26" customHeight="1">';
        foreach ($headers as $idx => $label) {
            $rowsXml .= self::strCell(self::colLetter($idx + 1) . '7', $label, 3);
        }
        $rowsXml .= '</row>';

        // Lignes de données
        $startDataRow = 8;
        $qtyCol = self::colLetter($includeOwner ? 7 : 6);
        $durCol = self::colLetter($includeOwner ? 8 : 7);
        $flowCol = self::colLetter($includeOwner ? 9 : 8);

        $totalQty = 0.0;
        $totalDur = 0;
        $sumFlow = 0.0;

        $r = $startDataRow;
        if (!$rows) {
            $merges[] = 'A' . $r . ':' . $lastCol . $r;
            $rowsXml .= '<row r="' . $r . '" ht="24" customHeight="1">'
                . self::strCell('A' . $r, 'Aucun arrosage enregistré pour les critères sélectionnés.', 5);
            for ($c = 2; $c <= $lastColIdx; $c++) {
                $rowsXml .= '<c r="' . self::colLetter($c) . $r . '" s="5"/>';
            }
            $rowsXml .= '</row>';
            $r++;
        } else {
            foreach ($rows as $idx => $row) {
                $alt = ($idx % 2 === 1);
                $textStyle = $alt ? 5 : 4;
                $centerStyle = $alt ? 16 : 15;
                $decStyle = $alt ? 7 : 6;
                $intStyle = $alt ? 18 : 17;
                $flowStyle = $alt ? 19 : 8;

                $qty = (float)($row['quantite_eau'] ?? 0);
                $dur = max(1, (int)($row['duree_minutes'] ?? 1));
                $flow = $qty / $dur;
                $totalQty += $qty;
                $totalDur += $dur;
                $sumFlow += $flow;

                $c = 1;
                $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">';
                $rowsXml .= self::numCell(self::colLetter($c++) . $r, (float)(int)($row['id'] ?? 0), $centerStyle);
                $rowsXml .= self::strCell(self::colLetter($c++) . $r, (string)($row['date_arrosage'] ?? ''), $centerStyle);
                if ($includeOwner) {
                    $rowsXml .= self::strCell(self::colLetter($c++) . $r, (string)($row['proprietaire'] ?? ''), $textStyle);
                }
                $rowsXml .= self::strCell(self::colLetter($c++) . $r, (string)($row['plan_nom'] ?? ''), $textStyle);
                $rowsXml .= self::strCell(self::colLetter($c++) . $r, (string)($row['parcelle_nom'] ?? ''), $textStyle);
                $rowsXml .= self::strCell(self::colLetter($c++) . $r, (string)($row['methode'] ?? ''), $centerStyle);
                $rowsXml .= self::numCell(self::colLetter($c++) . $r, $qty, $decStyle);
                $rowsXml .= self::numCell(self::colLetter($c++) . $r, (float)$dur, $intStyle);
                $rowsXml .= self::formulaCell(
                    self::colLetter($c++) . $r,
                    'IF(' . $durCol . $r . '>0,' . $qtyCol . $r . '/' . $durCol . $r . ',0)',
                    round($flow, 4),
                    $flowStyle
                );
                $rowsXml .= '</row>';
                $r++;
            }

            // Ligne TOTAL / MOYENNE avec vraies formules Excel
            $endDataRow = $r - 1;
            $avgFlow = count($rows) > 0 ? ($sumFlow / count($rows)) : 0.0;
            $labelEndCol = self::colLetter($includeOwner ? 6 : 5);
            $merges[] = 'A' . $r . ':' . $labelEndCol . $r;

            $rowsXml .= '<row r="' . $r . '" ht="25" customHeight="1">';
            $rowsXml .= self::strCell('A' . $r, 'TOTAL / MOYENNE (' . count($rows) . ' arrosage' . (count($rows) > 1 ? 's' : '') . ')', 9);
            $endLabelIdx = $includeOwner ? 6 : 5;
            for ($c = 2; $c <= $endLabelIdx; $c++) {
                $rowsXml .= '<c r="' . self::colLetter($c) . $r . '" s="9"/>';
            }
            $rowsXml .= self::formulaCell($qtyCol . $r, 'SUM(' . $qtyCol . $startDataRow . ':' . $qtyCol . $endDataRow . ')', round($totalQty, 2), 20);
            $rowsXml .= self::formulaCell($durCol . $r, 'SUM(' . $durCol . $startDataRow . ':' . $durCol . $endDataRow . ')', (float)$totalDur, 21);
            $rowsXml .= self::formulaCell($flowCol . $r, 'AVERAGE(' . $flowCol . $startDataRow . ':' . $flowCol . $endDataRow . ')', round($avgFlow, 4), 22);
            $rowsXml .= '</row>';
        }

        $autoFilter = '<autoFilter ref="A7:' . $lastCol . max(7, $r - 1) . '"/>';
        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $ref) {
            $mergeXml .= '<mergeCell ref="' . $ref . '"/>';
        }
        $mergeXml .= '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $autoFilter
            . $mergeXml
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private static function buildStatsSheet(array $kpis, string $scopeLabel): string
    {
        $colsXml = '<cols>'
            . '<col min="1" max="1" width="30" customWidth="1"/>'
            . '<col min="2" max="2" width="18" customWidth="1"/>'
            . '<col min="3" max="3" width="20" customWidth="1"/>'
            . '<col min="4" max="4" width="20" customWidth="1"/>'
            . '<col min="5" max="5" width="16" customWidth="1"/>'
            . '</cols>';

        $merges = ['A1:E1', 'A2:E2'];
        $rowsXml = '';

        // Bannière
        $rowsXml .= '<row r="1" ht="34" customHeight="1">'
            . self::strCell('A1', 'AgriGreen — Statistiques & Analyses d\'Irrigation', 1)
            . '<c r="B1" s="1"/><c r="C1" s="1"/><c r="D1" s="1"/><c r="E1" s="1"/></row>';
        $rowsXml .= '<row r="2" ht="22" customHeight="1">'
            . self::strCell('A2', $scopeLabel . '   |   Synthèse générée le ' . date('d/m/Y à H:i'), 2)
            . '<c r="B2" s="2"/><c r="C2" s="2"/><c r="D2" s="2"/><c r="E2" s="2"/></row>';
        $rowsXml .= '<row r="3" ht="10" customHeight="1"/>';

        // Section 1 : KPI globaux
        $r = 4;
        $merges[] = 'A' . $r . ':E' . $r;
        $rowsXml .= '<row r="' . $r . '" ht="24" customHeight="1">'
            . self::strCell('A' . $r, '1. Indicateurs clés de performance', 3)
            . '<c r="B' . $r . '" s="3"/><c r="C' . $r . '" s="3"/><c r="D' . $r . '" s="3"/><c r="E' . $r . '" s="3"/></row>';
        $r++;

        $topParcel = $kpis['top_parcel'] ?? null;
        $summaryRows = [
            ['Volume total d\'eau consommé (m³)', (float)($kpis['total_water'] ?? 0), 6],
            ['Nombre total d\'arrosages effectués', (float)(int)($kpis['total_arrosages'] ?? 0), 17],
            ['Volume moyen par arrosage (m³)', (float)($kpis['avg_water_per_arrosage'] ?? 0), 6],
            ['Durée moyenne par arrosage (min)', (float)($kpis['avg_duration'] ?? 0), 6],
            ['Durée totale cumulée (min)', (float)(int)($kpis['total_duration'] ?? 0), 17],
            ['Débit moyen global (m³/min)', (float)($kpis['avg_flow'] ?? 0), 8],
            ['Parcelle la plus irriguée', $topParcel ? (string)$topParcel['nom'] : 'Aucune', 4],
            ['Plans d\'irrigation actifs / total', (int)($kpis['active_plans'] ?? 0) . ' / ' . (int)($kpis['total_plans'] ?? 0), 4],
            ['Plans en retard d\'arrosage', (float)(int)($kpis['overdue_plans'] ?? 0), 17],
        ];
        foreach ($summaryRows as $idx => $item) {
            $alt = ($idx % 2 === 1);
            $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">';
            $rowsXml .= self::strCell('A' . $r, (string)$item[0], $alt ? 5 : 4);
            if (is_float($item[1])) {
                $valStyle = match ($item[2]) {
                    6 => $alt ? 7 : 6,
                    8 => $alt ? 19 : 8,
                    default => $alt ? 18 : 17,
                };
                $rowsXml .= self::numCell('B' . $r, $item[1], $valStyle);
            } else {
                $rowsXml .= self::strCell('B' . $r, (string)$item[1], $alt ? 16 : 15);
            }
            $rowsXml .= '</row>';
            $r++;
        }

        $r++;
        // Section 2 : Par parcelle
        $merges[] = 'A' . $r . ':D' . $r;
        $rowsXml .= '<row r="' . $r . '" ht="24" customHeight="1">'
            . self::strCell('A' . $r, '2. Consommation d\'eau par parcelle', 3)
            . '<c r="B' . $r . '" s="3"/><c r="C' . $r . '" s="3"/><c r="D' . $r . '" s="3"/></row>';
        $r++;
        $rowsXml .= '<row r="' . $r . '" ht="22" customHeight="1">'
            . self::strCell('A' . $r, 'Parcelle', 10)
            . self::strCell('B' . $r, 'Arrosages', 10)
            . self::strCell('C' . $r, 'Volume total (m³)', 10)
            . self::strCell('D' . $r, 'Part (%)', 10)
            . '</row>';
        $r++;

        $byParcel = $kpis['by_parcel'] ?? [];
        $totalWater = (float)($kpis['total_water'] ?? 0);
        if (!$byParcel) {
            $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">' . self::strCell('A' . $r, 'Aucune donnée disponible.', 4) . '</row>';
            $r++;
        } else {
            foreach ($byParcel as $idx => $p) {
                $alt = ($idx % 2 === 1);
                $vol = (float)$p['total_eau'];
                $share = $totalWater > 0 ? ($vol / $totalWater) : 0.0;
                $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">'
                    . self::strCell('A' . $r, (string)$p['nom'], $alt ? 5 : 4)
                    . self::numCell('B' . $r, (float)(int)$p['nb_arrosages'], $alt ? 18 : 17)
                    . self::numCell('C' . $r, $vol, $alt ? 7 : 6)
                    . self::numCell('D' . $r, $share, $alt ? 24 : 23)
                    . '</row>';
                $r++;
            }
        }

        $r++;
        // Section 3 : Par méthode d'irrigation
        $merges[] = 'A' . $r . ':E' . $r;
        $rowsXml .= '<row r="' . $r . '" ht="24" customHeight="1">'
            . self::strCell('A' . $r, '3. Répartition par méthode d\'irrigation', 3)
            . '<c r="B' . $r . '" s="3"/><c r="C' . $r . '" s="3"/><c r="D' . $r . '" s="3"/><c r="E' . $r . '" s="3"/></row>';
        $r++;
        $rowsXml .= '<row r="' . $r . '" ht="22" customHeight="1">'
            . self::strCell('A' . $r, 'Méthode', 10)
            . self::strCell('B' . $r, 'Arrosages', 10)
            . self::strCell('C' . $r, 'Volume total (m³)', 10)
            . self::strCell('D' . $r, 'Durée moy. (min)', 10)
            . self::strCell('E' . $r, 'Part (%)', 10)
            . '</row>';
        $r++;

        $byMethod = $kpis['by_method'] ?? [];
        if (!$byMethod) {
            $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">' . self::strCell('A' . $r, 'Aucune donnée disponible.', 4) . '</row>';
            $r++;
        } else {
            foreach ($byMethod as $idx => $m) {
                $alt = ($idx % 2 === 1);
                $vol = (float)$m['total_eau'];
                $share = $totalWater > 0 ? ($vol / $totalWater) : 0.0;
                $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">'
                    . self::strCell('A' . $r, (string)$m['methode'], $alt ? 5 : 4)
                    . self::numCell('B' . $r, (float)(int)$m['nb_arrosages'], $alt ? 18 : 17)
                    . self::numCell('C' . $r, $vol, $alt ? 7 : 6)
                    . self::numCell('D' . $r, (float)$m['avg_duree'], $alt ? 7 : 6)
                    . self::numCell('E' . $r, $share, $alt ? 24 : 23)
                    . '</row>';
                $r++;
            }
        }

        $r++;
        // Section 4 : Évolution mensuelle
        $merges[] = 'A' . $r . ':C' . $r;
        $rowsXml .= '<row r="' . $r . '" ht="24" customHeight="1">'
            . self::strCell('A' . $r, '4. Évolution mensuelle (6 derniers mois)', 3)
            . '<c r="B' . $r . '" s="3"/><c r="C' . $r . '" s="3"/></row>';
        $r++;
        $rowsXml .= '<row r="' . $r . '" ht="22" customHeight="1">'
            . self::strCell('A' . $r, 'Mois', 10)
            . self::strCell('B' . $r, 'Arrosages', 10)
            . self::strCell('C' . $r, 'Volume total (m³)', 10)
            . '</row>';
        $r++;

        foreach (($kpis['monthly'] ?? []) as $idx => $month) {
            $alt = ($idx % 2 === 1);
            $rowsXml .= '<row r="' . $r . '" ht="21" customHeight="1">'
                . self::strCell('A' . $r, (string)$month['label'], $alt ? 5 : 4)
                . self::numCell('B' . $r, (float)(int)$month['nb_arrosages'], $alt ? 18 : 17)
                . self::numCell('C' . $r, (float)$month['total_eau'], $alt ? 7 : 6)
                . '</row>';
            $r++;
        }

        $mergeXml = '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $ref) {
            $mergeXml .= '<mergeCell ref="' . $ref . '"/>';
        }
        $mergeXml .= '</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $mergeXml
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="portrait" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="4">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '<numFmt numFmtId="166" formatCode="0.000"/>'
            . '<numFmt numFmtId="167" formatCode="0.0%"/>'
            . '</numFmts>'
            . '<fonts count="7">'
            . '<font><sz val="10"/><color rgb="FF133320"/><name val="Calibri"/></font>' // 0: normal
            . '<font><b/><sz val="15"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 1: title white
            . '<font><i/><sz val="10"/><color rgb="FF2C4A38"/><name val="Calibri"/></font>' // 2: subtitle italic
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' // 3: table header white
            . '<font><b/><sz val="11"/><color rgb="FF133320"/><name val="Calibri"/></font>' // 4: total bold forest
            . '<font><b/><sz val="9"/><color rgb="FF133320"/><name val="Calibri"/></font>' // 5: kpi label bold
            . '<font><b/><sz val="12"/><color rgb="FF006C49"/><name val="Calibri"/></font>' // 6: kpi value bold emerald
            . '</fonts>'
            . '<fills count="7">'
            . '<fill><patternFill patternType="none"/></fill>' // 0
            . '<fill><patternFill patternType="gray125"/></fill>' // 1
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF133320"/></patternFill></fill>' // 2: forest banner
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEBF0E9"/></patternFill></fill>' // 3: soft sage
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF006C49"/></patternFill></fill>' // 4: emerald header
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF6FAF7"/></patternFill></fill>' // 5: zebra tint
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCE8DF"/></patternFill></fill>' // 6: kpi header tint
            . '</fills>'
            . '<borders count="4">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>' // 0: none
            . '<border>'
            . '<left style="thin"><color rgb="FFD5DFD8"/></left>'
            . '<right style="thin"><color rgb="FFD5DFD8"/></right>'
            . '<top style="thin"><color rgb="FFD5DFD8"/></top>'
            . '<bottom style="thin"><color rgb="FFD5DFD8"/></bottom>'
            . '</border>' // 1: thin grid
            . '<border>'
            . '<left style="thin"><color rgb="FF006C49"/></left>'
            . '<right style="thin"><color rgb="FF006C49"/></right>'
            . '<top style="medium"><color rgb="FF006C49"/></top>'
            . '<bottom style="double"><color rgb="FF133320"/></bottom>'
            . '</border>' // 2: total footer
            . '<border>'
            . '<left style="thin"><color rgb="FF006C49"/></left>'
            . '<right style="thin"><color rgb="FF006C49"/></right>'
            . '<top style="thin"><color rgb="FF006C49"/></top>'
            . '<bottom style="medium"><color rgb="FF006C49"/></bottom>'
            . '</border>' // 3: kpi box
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="25">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0: default
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>' // 1: banner
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>' // 2: subtitle
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 3: table header
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 4: text normal
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>' // 5: text zebra
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 6: dec normal
            . '<xf numFmtId="164" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 7: dec zebra
            . '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 8: flow normal
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>' // 9: total label
            . '<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 10: kpi label
            . '<xf numFmtId="0" fontId="6" fillId="0" borderId="3" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 11: kpi text value
            . '<xf numFmtId="164" fontId="6" fillId="0" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 12: kpi dec value
            . '<xf numFmtId="165" fontId="6" fillId="0" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 13: kpi int value
            . '<xf numFmtId="166" fontId="6" fillId="0" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 14: kpi flow value
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 15: center normal
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 16: center zebra
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 17: int normal
            . '<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 18: int zebra
            . '<xf numFmtId="166" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 19: flow zebra
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 20: total dec
            . '<xf numFmtId="165" fontId="4" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 21: total int
            . '<xf numFmtId="166" fontId="4" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 22: total flow
            . '<xf numFmtId="167" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 23: pct normal
            . '<xf numFmtId="167" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' // 24: pct zebra
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Historique Arrosages" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Statistiques" sheetId="2" r:id="rId2"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private static function strCell(string $ref, string $value, int $style): string
    {
        $safe = IrrigationRules::csvSafeCell($value);
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>'
            . self::xmlEscape($safe) . '</t></is></c>';
    }

    private static function numCell(string $ref, float $value, int $style): string
    {
        $formatted = rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
        if ($formatted === '' || $formatted === '-0') {
            $formatted = '0';
        }
        return '<c r="' . $ref . '" s="' . $style . '"><v>' . $formatted . '</v></c>';
    }

    private static function formulaCell(string $ref, string $formula, float $cachedValue, int $style): string
    {
        $formatted = rtrim(rtrim(sprintf('%.6F', $cachedValue), '0'), '.');
        if ($formatted === '' || $formatted === '-0') {
            $formatted = '0';
        }
        return '<c r="' . $ref . '" s="' . $style . '"><f>' . self::xmlEscape($formula) . '</f><v>' . $formatted . '</v></c>';
    }

    private static function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function colLetter(int $index): string
    {
        $letters = '';
        while ($index > 0) {
            $rem = ($index - 1) % 26;
            $letters = chr(65 + $rem) . $letters;
            $index = intdiv($index - 1, 26);
        }
        return $letters;
    }

    /**
     * Empaquette un tableau [chemin => contenu] en archive ZIP standard (méthode DEFLATE si zlib disponible, sinon STORE).
     *
     * @param array<string, string> $files
     */
    private static function packZip(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;
        $useDeflate = function_exists('gzdeflate');

        foreach ($files as $name => $content) {
            $nameBytes = str_replace('\\', '/', $name);
            $uncompressedSize = strlen($content);
            $crc = crc32($content) & 0xFFFFFFFF;
            $method = 0;
            $compressed = $content;
            if ($useDeflate) {
                $deflated = gzdeflate($content, 6);
                if ($deflated !== false) {
                    $method = 8;
                    $compressed = $deflated;
                }
            }
            $compressedSize = strlen($compressed);
            $nameLen = strlen($nameBytes);

            // Local file header (30 bytes + name + data)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0
            );
            $localData .= $localHeader . $nameBytes . $compressed;

            // Central directory header (46 bytes + name)
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $nameBytes;

            $offset += strlen($localHeader) + $nameLen + $compressedSize;
            $count++;
        }

        // End of central directory record (22 bytes)
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            strlen($centralDir),
            $offset,
            0
        );

        return $localData . $centralDir . $eocd;
    }
}
