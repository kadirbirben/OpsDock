<?php

namespace App\Services\Printer;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PrinterReportExcelService
{
    /**
     * Yönetim için 3 Sayfalı Detaylı Excel Çalışma Kitabını oluşturur.
     */
    public function buildYearlySpreadsheet(int $year, array $report, Collection $readings): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('OpsDock Enterprise')
            ->setLastModifiedBy('OpsDock Sayaç Takip Modülü')
            ->setTitle("OpsDock Yazıcı Sayaç Takip Raporu - {$year}")
            ->setSubject("Yazıcı / Fotokopi Aylık Sayaç ve Kopya Raporu")
            ->setDescription("OpsDock ENTERPRISE OpsDock Sayaç Takip Modülü tarafından otomatik oluşturulmuştur.");

        // ==========================================
        // SAYFA 1: ÖZET MATRİS
        // ==========================================
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Özet');

        // Başlık
        $sheet1->mergeCells('A1:Q1');
        $sheet1->setCellValue('A1', "OpsDock ENTERPRISE – YAZICI / FOTOKOPİ SAYAÇ TAKİBİ – {$year} YILLIK ÖZET");
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1E3A8A');
        $sheet1->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet1->getRowDimension(1)->setRowHeight(30);

        // Bilgi satırı
        $sheet1->setCellValue('A2', "Rapor Yılı: {$year} | Oluşturulma Tarihi: " . now()->format('d.m.Y H:i'));
        $sheet1->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('6B7280');
        $sheet1->mergeCells('A2:Q2');

        // Tablo Başlıkları
        $headers = ['Konum / Cihaz', 'Model', 'Seri No', 'Tür', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık', 'Yıllık Toplam'];
        $sheet1->fromArray($headers, null, 'A4');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
        ];
        $sheet1->getStyle('A4:Q4')->applyFromArray($headerStyle);
        $sheet1->getStyle('A4:C4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet1->getRowDimension(4)->setRowHeight(25);

        $rowIdx = 5;
        foreach ($report['rows'] as $r) {
            $p = $r['printer'];
            $sheet1->setCellValue("A{$rowIdx}", $p->location);
            $sheet1->setCellValue("B{$rowIdx}", $p->model?->name ?? '-');
            $sheet1->setCellValue("C{$rowIdx}", $p->serial_no);
            $sheet1->setCellValue("D{$rowIdx}", $r['label']);

            // Aylık Değerler
            $colLetter = 'E';
            for ($m = 1; $m <= 12; $m++) {
                $val = $r['months'][$m];
                if ($val !== null) {
                    $sheet1->setCellValue("{$colLetter}{$rowIdx}", $val);
                    $sheet1->getStyle("{$colLetter}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sheet1->setCellValue("{$colLetter}{$rowIdx}", '-');
                    $sheet1->getStyle("{$colLetter}{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
                $colLetter++;
            }

            // Yıllık Toplam
            $sheet1->setCellValue("Q{$rowIdx}", $r['year_total']);
            $sheet1->getStyle("Q{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet1->getStyle("Q{$rowIdx}")->getFont()->setBold(true);

            if ($r['label'] === 'Renkli') {
                $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('CBD5E1');
            $sheet1->getRowDimension($rowIdx)->setRowHeight(20);
            $rowIdx++;
        }

        // TOPLAMLAR BÖLÜMÜ
        $sheet1->getStyle("A{$rowIdx}:Q" . ($rowIdx + 2))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('94A3B8');

        // TOPLAM - Siyah/Beyaz
        $sheet1->setCellValue("A{$rowIdx}", 'TOPLAM – Siyah/Beyaz');
        $sheet1->mergeCells("A{$rowIdx}:D{$rowIdx}");
        $colLetter = 'E';
        for ($m = 1; $m <= 12; $m++) {
            $sheet1->setCellValue("{$colLetter}{$rowIdx}", $report['monthly_totals']['bw'][$m]);
            $sheet1->getStyle("{$colLetter}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $colLetter++;
        }
        $sheet1->setCellValue("Q{$rowIdx}", $report['year_bw_total']);
        $sheet1->getStyle("Q{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getFont()->setBold(true);
        $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $rowIdx++;

        // TOPLAM - Renkli
        $sheet1->setCellValue("A{$rowIdx}", 'TOPLAM – Renkli');
        $sheet1->mergeCells("A{$rowIdx}:D{$rowIdx}");
        $colLetter = 'E';
        for ($m = 1; $m <= 12; $m++) {
            $sheet1->setCellValue("{$colLetter}{$rowIdx}", $report['monthly_totals']['color'][$m]);
            $sheet1->getStyle("{$colLetter}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $colLetter++;
        }
        $sheet1->setCellValue("Q{$rowIdx}", $report['year_color_total']);
        $sheet1->getStyle("Q{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getFont()->setBold(true);
        $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $rowIdx++;

        // GENEL TOPLAM
        $sheet1->setCellValue("A{$rowIdx}", 'GENEL TOPLAM');
        $sheet1->mergeCells("A{$rowIdx}:D{$rowIdx}");
        $colLetter = 'E';
        for ($m = 1; $m <= 12; $m++) {
            $sheet1->setCellValue("{$colLetter}{$rowIdx}", $report['monthly_totals']['grand'][$m]);
            $sheet1->getStyle("{$colLetter}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $colLetter++;
        }
        $sheet1->setCellValue("Q{$rowIdx}", $report['year_grand_total']);
        $sheet1->getStyle("Q{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
        $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F172A');
        $rowIdx += 3;

        // CİHAZ BAZINDA TOPLAM (Siyah/Beyaz + Renkli)
        $sheet1->setCellValue("A{$rowIdx}", 'CİHAZ BAZINDA TOPLAM (Siyah/Beyaz + Renkli)');
        $sheet1->getStyle("A{$rowIdx}")->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('1E3A8A');
        $sheet1->mergeCells("A{$rowIdx}:Q{$rowIdx}");
        $rowIdx++;

        $devHeaders = ['Konum / Cihaz', 'Model', 'Seri No', '-', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık', 'Toplam'];
        $sheet1->fromArray($devHeaders, null, "A{$rowIdx}");
        $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->applyFromArray($headerStyle);
        $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('334155');
        $rowIdx++;

        foreach ($report['device_totals'] as $dev) {
            $p = $dev['printer'];
            $sheet1->setCellValue("A{$rowIdx}", $p->location);
            $sheet1->setCellValue("B{$rowIdx}", $p->model?->name ?? '-');
            $sheet1->setCellValue("C{$rowIdx}", $p->serial_no);
            $sheet1->setCellValue("D{$rowIdx}", 'Toplam');

            $colLetter = 'E';
            for ($m = 1; $m <= 12; $m++) {
                $val = $dev['months'][$m];
                if ($val !== null) {
                    $sheet1->setCellValue("{$colLetter}{$rowIdx}", $val);
                    $sheet1->getStyle("{$colLetter}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sheet1->setCellValue("{$colLetter}{$rowIdx}", '-');
                    $sheet1->getStyle("{$colLetter}{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
                $colLetter++;
            }

            $sheet1->setCellValue("Q{$rowIdx}", $dev['year_total']);
            $sheet1->getStyle("Q{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet1->getStyle("Q{$rowIdx}")->getFont()->setBold(true);

            $sheet1->getStyle("A{$rowIdx}:Q{$rowIdx}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('CBD5E1');
            $rowIdx++;
        }

        foreach (range('A', 'Q') as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // ==========================================
        // SAYFA 2: CİHAZ BAZLI TOPLAM
        // ==========================================
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Cihaz Bazlı Toplam');

        $sheet2->mergeCells('A1:P1');
        $sheet2->setCellValue('A1', "OpsDock ENTERPRISE – CİHAZ BAZLI YILLIK KOPYA RAPORU ({$year})");
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('1E3A8A');

        $sheet2Headers = ['Konum / Cihaz', 'Model', 'Seri No', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık', 'Yıllık Toplam'];
        $sheet2->fromArray($sheet2Headers, null, 'A3');
        $sheet2->getStyle('A3:P3')->applyFromArray($headerStyle);
        $sheet2->getRowDimension(3)->setRowHeight(24);

        $s2Row = 4;
        foreach ($report['device_totals'] as $dev) {
            $p = $dev['printer'];
            $sheet2->setCellValue("A{$s2Row}", $p->location);
            $sheet2->setCellValue("B{$s2Row}", $p->model?->name ?? '-');
            $sheet2->setCellValue("C{$s2Row}", $p->serial_no);

            $colLetter = 'D';
            for ($m = 1; $m <= 12; $m++) {
                $val = $dev['months'][$m];
                if ($val !== null) {
                    $sheet2->setCellValue("{$colLetter}{$s2Row}", $val);
                    $sheet2->getStyle("{$colLetter}{$s2Row}")->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sheet2->setCellValue("{$colLetter}{$s2Row}", '-');
                    $sheet2->getStyle("{$colLetter}{$s2Row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
                $colLetter++;
            }

            $sheet2->setCellValue("P{$s2Row}", $dev['year_total']);
            $sheet2->getStyle("P{$s2Row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet2->getStyle("P{$s2Row}")->getFont()->setBold(true);

            $sheet2->getStyle("A{$s2Row}:P{$s2Row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('CBD5E1');
            $s2Row++;
        }

        // Genel Toplam Satırı
        $sheet2->setCellValue("A{$s2Row}", 'GENEL TOPLAM');
        $sheet2->mergeCells("A{$s2Row}:C{$s2Row}");
        $colLetter = 'D';
        for ($m = 1; $m <= 12; $m++) {
            $sheet2->setCellValue("{$colLetter}{$s2Row}", $report['monthly_totals']['grand'][$m]);
            $sheet2->getStyle("{$colLetter}{$s2Row}")->getNumberFormat()->setFormatCode('#,##0');
            $colLetter++;
        }
        $sheet2->setCellValue("P{$s2Row}", $report['year_grand_total']);
        $sheet2->getStyle("P{$s2Row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet2->getStyle("A{$s2Row}:P{$s2Row}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet2->getStyle("A{$s2Row}:P{$s2Row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F172A');

        foreach (range('A', 'P') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        // ==========================================
        // SAYFA 3: OKUMA GEÇMİŞİ
        // ==========================================
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Okuma Geçmişi');

        $s3Headers = ['Konum / Cihaz', 'Model', 'Seri No', 'Sayaç Türü', 'Dönem Yılı', 'Dönem Ayı', 'Okuma Tarihi', 'İlk Numaratör', 'Son Numaratör', 'Kopya', 'Kaynak', 'Not'];
        $sheet3->fromArray($s3Headers, null, 'A1');
        $sheet3->getStyle('A1:L1')->applyFromArray($headerStyle);
        $sheet3->getRowDimension(1)->setRowHeight(24);

        $s3Row = 2;
        foreach ($readings as $r) {
            $p = $r->printer;
            $sheet3->setCellValue("A{$s3Row}", $p?->location ?? '-');
            $sheet3->setCellValue("B{$s3Row}", $p?->model?->name ?? '-');
            $sheet3->setCellValue("C{$s3Row}", $p?->serial_no ?? '-');
            $sheet3->setCellValue("D{$s3Row}", $r->isBw() ? 'Siyah-Beyaz' : 'Renkli');
            $sheet3->setCellValue("E{$s3Row}", $r->period_year);
            $sheet3->setCellValue("F{$s3Row}", $r->period_month);
            $sheet3->setCellValue("G{$s3Row}", $r->read_at ? $r->read_at->format('d.m.Y H:i') : '-');

            if ($r->initial_value !== null) {
                $sheet3->setCellValue("H{$s3Row}", $r->initial_value);
                $sheet3->getStyle("H{$s3Row}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet3->setCellValue("H{$s3Row}", '-');
            }

            $sheet3->setCellValue("I{$s3Row}", $r->value);
            $sheet3->getStyle("I{$s3Row}")->getNumberFormat()->setFormatCode('#,##0');

            if ($r->copies !== null) {
                $sheet3->setCellValue("J{$s3Row}", $r->copies);
                $sheet3->getStyle("J{$s3Row}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet3->setCellValue("J{$s3Row}", '-');
            }

            $sourceLabel = match ($r->source) {
                'snmp' => 'SNMP (Otomatik)',
                'manual' => 'Elle Giriş',
                'import' => 'İçe Aktarma',
                default => $r->source,
            };
            $sheet3->setCellValue("K{$s3Row}", $sourceLabel);
            $sheet3->setCellValue("L{$s3Row}", $r->note ?? '-');

            $sheet3->getStyle("A{$s3Row}:L{$s3Row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('CBD5E1');
            $s3Row++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet3->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Tarih Aralığı (Günlük / Haftalık / Aylık Kesim / Özel Aralık) Excel Raporu.
     */
    public function buildPeriodSpreadsheet(string $title, array $report): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('OpsDock Enterprise')
            ->setLastModifiedBy('OpsDock Sayaç Takip Modülü')
            ->setTitle($title)
            ->setSubject("Yazıcı Sayaç ve Kopya Raporu")
            ->setDescription("OpsDock ENTERPRISE OpsDock Sayaç Takip Modülü tarafından otomatik oluşturulmuştur.");

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sayaç Raporu');

        // Başlık
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', "OpsDock ENTERPRISE – " . mb_strtoupper($title, 'UTF-8'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('1E3A8A');
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Bilgi satırı
        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', "Dönem: {$report['start_date']} – {$report['end_date']} ({$report['days_count']} Gün) | Oluşturulma: " . now()->format('d.m.Y H:i'));
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('6B7280');

        // Sütun Başlıkları
        $headers = [
            'Konum / Cihaz', 'Model', 'Seri No', 'IP Adresi',
            'S/B İlk Sayaç', 'S/B Son Sayaç', 'S/B Kopya',
            'Renkli İlk Sayaç', 'Renkli Son Sayaç', 'Renkli Kopya',
            'Toplam Kopya', 'Günlük Ort.'
        ];
        $sheet->fromArray($headers, null, 'A4');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']]],
        ];
        $sheet->getStyle('A4:L4')->applyFromArray($headerStyle);
        $sheet->getStyle('A4:D4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $rowIdx = 5;
        foreach ($report['devices'] as $d) {
            $p = $d['printer'];
            $sheet->setCellValue("A{$rowIdx}", $p->location);
            $sheet->setCellValue("B{$rowIdx}", $p->model?->name ?? '-');
            $sheet->setCellValue("C{$rowIdx}", $p->serial_no);
            $sheet->setCellValue("D{$rowIdx}", $p->ip_address ?? '-');

            $sheet->setCellValue("E{$rowIdx}", $d['bw_start'] !== null ? $d['bw_start'] : '-');
            $sheet->setCellValue("F{$rowIdx}", $d['bw_end'] !== null ? $d['bw_end'] : '-');
            $sheet->setCellValue("G{$rowIdx}", $d['bw_copies']);

            $sheet->setCellValue("H{$rowIdx}", $d['color_start'] !== null ? $d['color_start'] : '-');
            $sheet->setCellValue("I{$rowIdx}", $d['color_end'] !== null ? $d['color_end'] : '-');
            $sheet->setCellValue("J{$rowIdx}", $d['color_copies']);

            $sheet->setCellValue("K{$rowIdx}", $d['total_copies']);
            $sheet->setCellValue("L{$rowIdx}", $d['daily_avg']);

            // Sayı formatları
            foreach (['E', 'F', 'G', 'H', 'I', 'J', 'K'] as $col) {
                if (is_numeric($sheet->getCell("{$col}{$rowIdx}")->getValue())) {
                    $sheet->getStyle("{$col}{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
                }
            }
            $sheet->getStyle("L{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.0');

            // Hizalama
            $sheet->getStyle("E{$rowIdx}:L{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A{$rowIdx}:L{$rowIdx}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('E2E8F0');

            if ($rowIdx % 2 === 0) {
                $sheet->getStyle("A{$rowIdx}:L{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $rowIdx++;
        }

        // Genel Toplam Satırı
        $sheet->mergeCells("A{$rowIdx}:D{$rowIdx}");
        $sheet->setCellValue("A{$rowIdx}", 'GENEL TOPLAM');
        $sheet->setCellValue("G{$rowIdx}", $report['total_bw']);
        $sheet->setCellValue("J{$rowIdx}", $report['total_color']);
        $sheet->setCellValue("K{$rowIdx}", $report['grand_total']);
        $sheet->setCellValue("L{$rowIdx}", $report['daily_avg_total']);

        $totalStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '0F172A'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '64748B']]],
        ];
        $sheet->getStyle("A{$rowIdx}:L{$rowIdx}")->applyFromArray($totalStyle);
        $sheet->getStyle("G{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("J{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("K{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("L{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0.0');
        $sheet->getRowDimension($rowIdx)->setRowHeight(22);

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Yıllık Kıyaslama (YoY) ve Denetim Excel Raporu oluşturur.
     */
    public function buildYoYSpreadsheet(array $yoyReport): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $currYear = $yoyReport['current_year'];
        $prevYear = $yoyReport['previous_year'];

        $spreadsheet->getProperties()
            ->setCreator('OpsDock Enterprise')
            ->setLastModifiedBy('OpsDock Sayaç Takip Modülü')
            ->setTitle("OpsDock Yıllık Kıyaslama Raporu - {$prevYear} vs {$currYear}")
            ->setSubject("Yıllık Kıyaslamalı Hizmet ve Performans Analizi")
            ->setDescription("OpsDock OpsDock Sayaç Takip Modülü tarafından otomatik oluşturulmuştur.");

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Yıllık Kıyaslama');

        // Başlık
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', "OpsDock — YILLIK KIYASLAMALI (YoY) HİZMET VE PERFORMANS ANALİZİ");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1E3A8A');
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // Alt Bilgi
        $sheet->mergeCells('A2:L2');
        $sheet->setCellValue('A2', "Cari Yıl: {$currYear} | Kıyaslanan Yıl: {$prevYear} | Oluşturulma: " . now()->format('d.m.Y H:i'));
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('6B7280');

        // Yönetici & Denetçi Notu
        $sheet->mergeCells('A4:L5');
        $sheet->setCellValue('A4', $yoyReport['summary_text']);
        $sheet->getStyle('A4')->getFont()->setSize(9)->getColor()->setRGB('1E293B');
        $sheet->getStyle('A4')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $sheet->getStyle('A4:L5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
        $sheet->getStyle('A4:L5')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // TABLO 1: AYLIK RENKLİ BASKI ORANI VE HACİM KIYASLAMASI
        $sheet->setCellValue('A7', '1. AYLIK RENKLİ BASKI ORANI VE HACİM KIYASLAMASI');
        $sheet->getStyle('A7')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('0F172A');

        $headers1 = [
            'Ay',
            "{$prevYear} S/B",
            "{$prevYear} Renkli",
            "{$prevYear} Toplam",
            "{$prevYear} Renkli %",
            "{$currYear} S/B",
            "{$currYear} Renkli",
            "{$currYear} Toplam",
            "{$currYear} Renkli %",
            'Renkli Değişim (Puan)',
            'Hacim Değişimi',
            'Hacim Değişimi (%)'
        ];

        $sheet->fromArray($headers1, null, 'A8');
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ];
        $sheet->getStyle('A8:L8')->applyFromArray($headerStyle);
        $sheet->getRowDimension(8)->setRowHeight(25);

        $rowIdx = 9;
        foreach ($yoyReport['months'] as $m) {
            $sheet->setCellValue("A{$rowIdx}", $m['name']);
            $sheet->setCellValue("B{$rowIdx}", $m['prev_bw']);
            $sheet->setCellValue("C{$rowIdx}", $m['prev_color']);
            $sheet->setCellValue("D{$rowIdx}", $m['prev_total']);
            $sheet->setCellValue("E{$rowIdx}", "%" . number_format($m['prev_color_ratio'], 1));
            $sheet->setCellValue("F{$rowIdx}", $m['curr_bw']);
            $sheet->setCellValue("G{$rowIdx}", $m['curr_color']);
            $sheet->setCellValue("H{$rowIdx}", $m['curr_total']);
            $sheet->setCellValue("I{$rowIdx}", "%" . number_format($m['curr_color_ratio'], 1));
            $sheet->setCellValue("J{$rowIdx}", $m['diff_color_ratio'] !== null ? ($m['diff_color_ratio'] > 0 ? "+{$m['diff_color_ratio']}%" : "{$m['diff_color_ratio']}%") : '-');
            $sheet->setCellValue("K{$rowIdx}", $m['diff_copies']);
            $sheet->setCellValue("L{$rowIdx}", $m['diff_pct'] !== null ? ($m['diff_pct'] > 0 ? "+{$m['diff_pct']}%" : "{$m['diff_pct']}%") : '-');

            $sheet->getStyle("B{$rowIdx}:D{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("F{$rowIdx}:H{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("K{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');

            $sheet->getStyle("B{$rowIdx}:L{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("A{$rowIdx}:L{$rowIdx}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('E2E8F0');

            if ($rowIdx % 2 === 0) {
                $sheet->getStyle("A{$rowIdx}:L{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $rowIdx++;
        }

        // Toplam Satırı
        $tot = $yoyReport['totals'];
        $sheet->setCellValue("A{$rowIdx}", 'YILLIK TOPLAM');
        $sheet->setCellValue("B{$rowIdx}", $tot['prev_bw']);
        $sheet->setCellValue("C{$rowIdx}", $tot['prev_color']);
        $sheet->setCellValue("D{$rowIdx}", $tot['prev_total']);
        $sheet->setCellValue("E{$rowIdx}", "%" . number_format($tot['prev_color_ratio'], 1));
        $sheet->setCellValue("F{$rowIdx}", $tot['curr_bw']);
        $sheet->setCellValue("G{$rowIdx}", $tot['curr_color']);
        $sheet->setCellValue("H{$rowIdx}", $tot['curr_total']);
        $sheet->setCellValue("I{$rowIdx}", "%" . number_format($tot['curr_color_ratio'], 1));
        $sheet->setCellValue("J{$rowIdx}", ($tot['diff_color_ratio'] > 0 ? "+{$tot['diff_color_ratio']}%" : "{$tot['diff_color_ratio']}%"));
        $sheet->setCellValue("K{$rowIdx}", $tot['diff_copies']);
        $sheet->setCellValue("L{$rowIdx}", $tot['diff_pct'] !== null ? ($tot['diff_pct'] > 0 ? "+{$tot['diff_pct']}%" : "{$tot['diff_pct']}%") : '-');

        $totalStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '0F172A'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_RIGHT],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '64748B']]],
        ];
        $sheet->getStyle("A{$rowIdx}:L{$rowIdx}")->applyFromArray($totalStyle);
        $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("B{$rowIdx}:D{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("F{$rowIdx}:H{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("K{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getRowDimension($rowIdx)->setRowHeight(24);

        // TABLO 2: CİHAZ / LOKASYON BAZLI KIYASLAMA
        $rowIdx += 3;
        $sheet->setCellValue("A{$rowIdx}", '2. CİHAZ VE LOKASYON BAZLI KIYASLAMA');
        $sheet->getStyle("A{$rowIdx}")->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('0F172A');
        $rowIdx++;

        $headers2 = [
            'Cihaz / Lokasyon',
            'Model',
            'Seri No',
            "{$prevYear} Toplam",
            "{$prevYear} Renkli %",
            "{$currYear} Toplam",
            "{$currYear} Renkli %",
            'Renkli Değişim (Puan)',
            'Hacim Değişimi',
            '', '', ''
        ];
        $sheet->fromArray($headers2, null, "A{$rowIdx}");
        $sheet->getStyle("A{$rowIdx}:I{$rowIdx}")->applyFromArray($headerStyle);
        $sheet->getRowDimension($rowIdx)->setRowHeight(25);
        $rowIdx++;

        foreach ($yoyReport['devices'] as $d) {
            $sheet->setCellValue("A{$rowIdx}", $d['printer']->location ?: $d['printer']->name);
            $sheet->setCellValue("B{$rowIdx}", $d['printer']->model?->name ?: '-');
            $sheet->setCellValue("C{$rowIdx}", $d['printer']->serial_no);
            $sheet->setCellValue("D{$rowIdx}", $d['prev_total']);
            $sheet->setCellValue("E{$rowIdx}", "%" . number_format($d['prev_color_ratio'], 1));
            $sheet->setCellValue("F{$rowIdx}", $d['curr_total']);
            $sheet->setCellValue("G{$rowIdx}", "%" . number_format($d['curr_color_ratio'], 1));
            $sheet->setCellValue("H{$rowIdx}", $d['diff_color_ratio'] !== null ? ($d['diff_color_ratio'] > 0 ? "+{$d['diff_color_ratio']}%" : "{$d['diff_color_ratio']}%") : '-');
            $sheet->setCellValue("I{$rowIdx}", $d['diff_copies']);

            $sheet->getStyle("D{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("F{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("I{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');

            $sheet->getStyle("D{$rowIdx}:I{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A{$rowIdx}:C{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("A{$rowIdx}:I{$rowIdx}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('E2E8F0');

            if ($rowIdx % 2 === 0) {
                $sheet->getStyle("A{$rowIdx}:I{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $rowIdx++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /**
     * Kurumsal %30 Renkli Baskı Hedefi ve Gerçekleşme Excel Raporu
     */
    public function buildTargetAnalysisSpreadsheet(array $targetReport): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Hedef Analizi (%30)');
        $sheet->setShowGridLines(true);

        $year = $targetReport['year'];
        $targetRatio = $targetReport['target_color_ratio'];
        $totals = $targetReport['totals'];

        // BAŞLIK
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', "OpsDock • KURUMSAL RENKLİ BASKI HEDEFİ VE GERÇEKLEŞME RAPORU ({$year})");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1E3A8A');
        $sheet->getRowDimension(1)->setRowHeight(25);

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', "Hedef Kuralı: Toplam Çıktı İçinde En Fazla %{$targetRatio} Renkli Tavanı • Oluşturulma: " . now()->format('d.m.Y H:i'));
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true)->getColor()->setRGB('64748B');

        // YÖNETİCİ AÇIKLAMA PARAGRAFI
        $sheet->mergeCells('A4:J5');
        $sheet->setCellValue('A4', "YÖNETİCİ & BİLGİLENDİRME NOTU: " . $targetReport['summary_text']);
        $sheet->getStyle('A4')->getFont()->setSize(9)->getColor()->setRGB('1E293B');
        $sheet->getStyle('A4:J5')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A4:J5')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F0FDF4');
        $sheet->getStyle('A4:J5')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('86EFAC');

        // KPI ÖZET KUTULARI
        $sheet->setCellValue('A7', 'Toplam Baskı');
        $sheet->setCellValue('A8', $totals['total']);
        $sheet->setCellValue('C7', 'Gerçekleşen Renkli');
        $sheet->setCellValue('C8', $totals['color'] . " (%{$totals['color_ratio']})");
        $sheet->setCellValue('E7', "%{$targetRatio} Hedef Tavan");
        $sheet->setCellValue('E8', $totals['target_color_copies']);
        $sheet->setCellValue('G7', 'Net Sapma');
        $sheet->setCellValue('G8', ($totals['copy_deviation'] >= 0 ? '+' : '') . number_format($totals['copy_deviation']) . " sayfa");
        $sheet->setCellValue('I7', 'Hedef Uyumu');
        $sheet->setCellValue('I8', "{$totals['compliant_months']} / {$totals['active_months']} Ay");

        $sheet->getStyle('A7:J7')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('64748B');
        $sheet->getStyle('A8:J8')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('0F172A');
        $sheet->getStyle('A7:J8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // TABLO 1: AYLIK HEDEF MATRİSİ
        $sheet->setCellValue('A10', '1. AYLIK HEDEF GERÇEKLEŞME VE SAPMA MATRİSİ');
        $sheet->getStyle('A10')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('1E3A8A');

        $headers = [
            'A11' => 'Ay',
            'B11' => 'S/B Baskı',
            'C11' => 'Renkli Baskı',
            'D11' => 'Toplam Baskı',
            'E11' => 'Renkli Oranı (%)',
            'F11' => "Hedef Tavan (%{$targetRatio})",
            'G11' => 'Sayfa Sapması',
            'H11' => 'Puan Sapması',
            'I11' => 'Uyum Durumu',
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }
        $sheet->getStyle('A11:I11')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A11:I11')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
        $sheet->getStyle('A11:I11')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $rowIdx = 12;
        foreach ($targetReport['months'] as $m) {
            $sheet->setCellValue("A{$rowIdx}", $m['name']);
            $sheet->setCellValue("B{$rowIdx}", $m['bw']);
            $sheet->setCellValue("C{$rowIdx}", $m['color']);
            $sheet->setCellValue("D{$rowIdx}", $m['total']);
            $sheet->setCellValue("E{$rowIdx}", '%' . number_format($m['color_ratio'], 1));
            $sheet->setCellValue("F{$rowIdx}", $m['target_color_copies']);
            $sheet->setCellValue("G{$rowIdx}", ($m['copy_deviation'] >= 0 ? '+' : '') . number_format($m['copy_deviation']));
            $sheet->setCellValue("H{$rowIdx}", ($m['ratio_deviation'] >= 0 ? '+' : '') . number_format($m['ratio_deviation'], 1) . ' puan');
            $sheet->setCellValue("I{$rowIdx}", $m['total'] == 0 ? '-' : ($m['is_compliant'] ? 'Uyumlu (Hedef İçi)' : 'Hedef Aşımı'));

            $sheet->getStyle("B{$rowIdx}:D{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("F{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("B{$rowIdx}:H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("I{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Renklendirme
            if ($m['total'] > 0) {
                if ($m['is_compliant']) {
                    $sheet->getStyle("I{$rowIdx}")->getFont()->getColor()->setRGB('059669');
                    $sheet->getStyle("I{$rowIdx}")->getFont()->setBold(true);
                } else {
                    $sheet->getStyle("I{$rowIdx}")->getFont()->getColor()->setRGB('DC2626');
                    $sheet->getStyle("I{$rowIdx}")->getFont()->setBold(true);
                    $sheet->getStyle("G{$rowIdx}")->getFont()->getColor()->setRGB('DC2626');
                    $sheet->getStyle("G{$rowIdx}")->getFont()->setBold(true);
                }
            }

            if ($rowIdx % 2 === 0) {
                $sheet->getStyle("A{$rowIdx}:I{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $rowIdx++;
        }

        // TOPLAM SATIRI
        $sheet->setCellValue("A{$rowIdx}", 'GENEL TOPLAM');
        $sheet->setCellValue("B{$rowIdx}", $totals['bw']);
        $sheet->setCellValue("C{$rowIdx}", $totals['color']);
        $sheet->setCellValue("D{$rowIdx}", $totals['total']);
        $sheet->setCellValue("E{$rowIdx}", '%' . number_format($totals['color_ratio'], 1));
        $sheet->setCellValue("F{$rowIdx}", $totals['target_color_copies']);
        $sheet->setCellValue("G{$rowIdx}", ($totals['copy_deviation'] >= 0 ? '+' : '') . number_format($totals['copy_deviation']));
        $sheet->setCellValue("H{$rowIdx}", ($totals['ratio_deviation'] >= 0 ? '+' : '') . number_format($totals['ratio_deviation'], 1) . ' puan');
        $sheet->setCellValue("I{$rowIdx}", $totals['is_compliant'] ? 'Hedefe Uyumlu' : 'Hedef Aşımı');

        $sheet->getStyle("A{$rowIdx}:I{$rowIdx}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$rowIdx}:I{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F172A');
        $sheet->getStyle("B{$rowIdx}:D{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("F{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("B{$rowIdx}:H{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("A{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("I{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $rowIdx += 3;

        // TABLO 2: CİHAZ BAZLI HEDEF KARNESİ
        $sheet->setCellValue("A{$rowIdx}", '2. CİHAZ VE LOKASYON BAZLI HEDEF VE SAPMA KARNESİ');
        $sheet->getStyle("A{$rowIdx}")->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('1E3A8A');

        $rowIdx++;
        $devHeaders = [
            "A{$rowIdx}" => 'Lokasyon / Birim',
            "B{$rowIdx}" => 'Model',
            "C{$rowIdx}" => 'Seri No',
            "D{$rowIdx}" => 'S/B Baskı',
            "E{$rowIdx}" => 'Renkli Baskı',
            "F{$rowIdx}" => 'Toplam',
            "G{$rowIdx}" => 'Renkli %',
            "H{$rowIdx}" => "%{$targetRatio} Hedef Tavan",
            "I{$rowIdx}" => 'Sayfa Sapması',
            "J{$rowIdx}" => 'Hedef Uyumu',
        ];

        foreach ($devHeaders as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }
        $sheet->getStyle("A{$rowIdx}:J{$rowIdx}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$rowIdx}:J{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('334155');

        $rowIdx++;
        foreach ($targetReport['devices'] as $d) {
            $p = $d['printer'];
            $sheet->setCellValue("A{$rowIdx}", $p->location);
            $sheet->setCellValue("B{$rowIdx}", $p->model?->name ?? '-');
            $sheet->setCellValue("C{$rowIdx}", $p->serial_no);
            $sheet->setCellValue("D{$rowIdx}", $d['bw']);
            $sheet->setCellValue("E{$rowIdx}", $p->has_color ? $d['color'] : '-');
            $sheet->setCellValue("F{$rowIdx}", $d['total']);
            $sheet->setCellValue("G{$rowIdx}", $p->has_color && $d['total'] > 0 ? '%' . number_format($d['color_ratio'], 1) : '-');
            $sheet->setCellValue("H{$rowIdx}", $p->has_color ? $d['target_color_copies'] : '-');
            $sheet->setCellValue("I{$rowIdx}", $p->has_color ? ($d['copy_deviation'] >= 0 ? '+' : '') . number_format($d['copy_deviation']) : '-');
            $sheet->setCellValue("J{$rowIdx}", !$p->has_color ? 'S/B Mono Cihaz' : ($d['total'] == 0 ? '-' : ($d['is_compliant'] ? 'Uyumlu' : 'Hedef Aşımı')));

            $sheet->getStyle("D{$rowIdx}:F{$rowIdx}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("D{$rowIdx}:I{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("A{$rowIdx}:C{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("J{$rowIdx}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if ($p->has_color && $d['total'] > 0) {
                if ($d['is_compliant']) {
                    $sheet->getStyle("J{$rowIdx}")->getFont()->getColor()->setRGB('059669');
                    $sheet->getStyle("J{$rowIdx}")->getFont()->setBold(true);
                } else {
                    $sheet->getStyle("J{$rowIdx}")->getFont()->getColor()->setRGB('DC2626');
                    $sheet->getStyle("J{$rowIdx}")->getFont()->setBold(true);
                }
            }

            if ($rowIdx % 2 === 0) {
                $sheet->getStyle("A{$rowIdx}:J{$rowIdx}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $rowIdx++;
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }
}
