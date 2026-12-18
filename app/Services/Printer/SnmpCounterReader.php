<?php

namespace App\Services\Printer;

use App\Models\Printer;

class SnmpCounterReader implements CounterReaderInterface
{
    /**
     * Zaman aşımı (mikrosaniye cinsinden, 1.5 saniye = 1.500.000 µs)
     */
    protected int $timeoutMicroseconds = 1500000;
    protected int $retries = 1;

    public function read(Printer $printer): CounterReadingResult
    {
        if (empty($printer->ip_address)) {
            return CounterReadingResult::failure('Yazıcıya ait bir IP adresi tanımlı değil.');
        }

        if (!function_exists('snmp2_get')) {
            return CounterReadingResult::failure('PHP SNMP eklentisi (ext-snmp) sistemde yüklü veya aktif değil.');
        }

        $ip = trim($printer->ip_address);
        $community = $printer->snmp_community ?: 'public';
        $startTime = microtime(true);

        @snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
        @snmp_set_quick_print(1);
        @snmp_set_oid_numeric_print(1);

        // 1. Seri Numarasını Oku
        @error_clear_last();
        $serialOid = $printer->model?->oid_serial ?: '1.3.6.1.2.1.43.5.1.1.17.1';
        $readSerialRaw = @snmp2_get($ip, $community, $serialOid, $this->timeoutMicroseconds, $this->retries);

        // Standart MIB'de yoksa ve ağ zaman aşımı değilse Kyocera seri MIB'ini dene
        if (!$readSerialRaw || $readSerialRaw === 'false') {
            $lastErr = error_get_last();
            $isUnreachable = isset($lastErr['message']) && (stripos($lastErr['message'], 'No response') !== false || stripos($lastErr['message'], 'timeout') !== false);
            if (!$isUnreachable) {
                $readSerialRaw = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.43.5.1.1.28.1', $this->timeoutMicroseconds, 1);
            }
        }

        $durationMs = (int)round((microtime(true) - $startTime) * 1000);

        if (!$readSerialRaw || $readSerialRaw === 'false') {
            return CounterReadingResult::failure("Yazıcıya ({$ip}) ulaşılamadı veya SNMP yanıt vermedi (Cihaz kapalı, IP ağdan erişilemiyor veya SNMP pasif).", $durationMs);
        }

        $readSerial = trim($readSerialRaw, " \t\n\r\0\x0B\"");

        // 2. Güvenlik Denetimi: Seri Numarası Eşleşmesi
        if (!empty($printer->serial_no) && strcasecmp($readSerial, trim($printer->serial_no)) !== 0) {
            return CounterReadingResult::failure(
                "GÜVENLİK UYARISI: Seri numarası eşleşmedi! Beklenen: '{$printer->serial_no}', Okunan: '{$readSerial}'. IP adresi ({$ip}) başka bir cihaza geçmiş olabilir. Okuma iptal edildi.",
                $durationMs,
                $readSerial
            );
        }

        // 3. S/B (Monochrome) Sayacını Oku
        $bwCounter = $this->readBwCounter($ip, $community, $printer);

        if ($bwCounter === null) {
            return CounterReadingResult::failure("Siyah-Beyaz sayaç OID'si okunamadı veya cihaz desteklemiyor.", $durationMs, $readSerial);
        }

        // 4. Renkli Sayacını Oku (Cihaz renkliyse)
        $colorCounter = null;
        if ($printer->has_color) {
            $colorCounter = $this->readColorCounter($ip, $community, $printer);
        }

        $totalDurationMs = (int)round((microtime(true) - $startTime) * 1000);

        return CounterReadingResult::success(
            serial: $readSerial,
            bwCounter: $bwCounter,
            colorCounter: $colorCounter,
            durationMs: $totalDurationMs,
            modelName: $printer->model?->name
        );
    }

    /**
     * Siyah-Beyaz sayacı modellerin kurallarına göre okur.
     */
    protected function readBwCounter(string $ip, string $community, Printer $printer): ?int
    {
        $model = $printer->model;

        // Model bazlı özel OID tanımlıysa doğrudan oku
        if ($model && !empty($model->oid_total_bw)) {
            // Eğer model Kyocera 2554Ci ise ve çok fonksiyonluysa: Copier B/W + Printer B/W topla
            if (str_contains($model->name, '2554') || str_contains($model->name, '2501')) {
                $copierBw = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.42.3.1.2.1.1.1.1', $this->timeoutMicroseconds, 1);
                $printerBw = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.42.3.1.2.1.1.2.1', $this->timeoutMicroseconds, 1);
                if (is_numeric($copierBw) && is_numeric($printerBw)) {
                    return (int)$copierBw + (int)$printerBw;
                }
            }

            // MA3500cix modeli için
            if (str_contains($model->name, '3500')) {
                $copierBw = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.42.3.1.2.1.1.1.1', $this->timeoutMicroseconds, 1);
                $printerBw = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.42.3.1.2.1.1.2.1', $this->timeoutMicroseconds, 1);
                if (is_numeric($copierBw) && is_numeric($printerBw)) {
                    return (int)$copierBw + (int)$printerBw;
                }
            }

            // Tek OID sorgusu (örn 3212i veya tanımlı OID)
            $val = @snmp2_get($ip, $community, $model->oid_total_bw, $this->timeoutMicroseconds, 1);
            if (is_numeric($val)) {
                return (int)$val;
            }
        }

        // Standart Kyocera Marker Total Fallback
        $kcVal = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.43.10.1.1.12.1.1', $this->timeoutMicroseconds, 1);
        if (is_numeric($kcVal)) {
            return (int)$kcVal;
        }

        // Standart MIB Fallback (prtMarkerLifeCount)
        $stdVal = @snmp2_get($ip, $community, '1.3.6.1.2.1.43.10.2.1.4.1.1', $this->timeoutMicroseconds, 1);
        return is_numeric($stdVal) ? (int)$stdVal : null;
    }

    /**
     * Renkli sayacı modellerin kurallarına göre okur.
     */
    protected function readColorCounter(string $ip, string $community, Printer $printer): ?int
    {
        $model = $printer->model;

        // Kyocera 2554Ci / MZ2501Ci (Full Color): Copier Color + Printer Color
        if ($model && (str_contains($model->name, '2554') || str_contains($model->name, '2501'))) {
            $copierColor = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.42.3.1.2.1.1.1.3', $this->timeoutMicroseconds, 1);
            $printerColor = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.42.3.1.2.1.1.2.3', $this->timeoutMicroseconds, 1);
            if (is_numeric($copierColor) && is_numeric($printerColor)) {
                return (int)$copierColor + (int)$printerColor;
            }
        }

        // Kyocera MA3500cix: Copier Color (.1.2) + Printer Color (.2.2)
        if ($model && str_contains($model->name, '3500')) {
            $copierColor = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.42.3.1.2.1.1.1.2', $this->timeoutMicroseconds, 1);
            $printerColor = @snmp2_get($ip, $community, '1.3.6.1.4.1.1347.42.3.1.2.1.1.2.2', $this->timeoutMicroseconds, 1);
            if (is_numeric($copierColor) && is_numeric($printerColor)) {
                return (int)$copierColor + (int)$printerColor;
            }
        }

        // Doğrudan tanımlı model OID'si
        if ($model && !empty($model->oid_total_color)) {
            $val = @snmp2_get($ip, $community, $model->oid_total_color, $this->timeoutMicroseconds, 1);
            if (is_numeric($val)) {
                return (int)$val;
            }
        }

        return null;
    }
}
