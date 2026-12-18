<?php

namespace App\Services\Printer;

use App\Models\Printer;

class FakeCounterReader implements CounterReaderInterface
{
    /**
     * Önceden tanımlı sahte yanıtlar: [printer_id => CounterReadingResult]
     */
    protected array $customResponses = [];

    /**
     * Varsayılan davranış: simüle edilecek sayaç artış miktarı
     */
    protected int $defaultBwIncrement = 1500;
    protected int $defaultColorIncrement = 800;
    protected bool $simulateTimeout = false;
    protected ?string $overrideSerial = null;

    public function setCustomResponse(int $printerId, CounterReadingResult $result): self
    {
        $this->customResponses[$printerId] = $result;
        return $this;
    }

    public function simulateTimeout(bool $simulate = true): self
    {
        $this->simulateTimeout = $simulate;
        return $this;
    }

    public function simulateSerialMismatch(string $wrongSerial): self
    {
        $this->overrideSerial = $wrongSerial;
        return $this;
    }

    public function read(Printer $printer): CounterReadingResult
    {
        if (isset($this->customResponses[$printer->id])) {
            return $this->customResponses[$printer->id];
        }

        if ($this->simulateTimeout) {
            return CounterReadingResult::failure("Yazıcıya ({$printer->ip_address}) ulaşılamadı: SNMP bağlantı zaman aşımı (5000ms).", 5000);
        }

        $serial = $this->overrideSerial ?? $printer->serial_no;

        // Son okumadan biraz daha yüksek bir değer simüle et
        $lastBw = $printer->readings()->where('counter_type', 'bw')->latest('period_year')->latest('period_month')->value('value') ?? 50000;
        $bwCounter = $lastBw + $this->defaultBwIncrement;

        $colorCounter = null;
        if ($printer->has_color) {
            $lastColor = $printer->readings()->where('counter_type', 'color')->latest('period_year')->latest('period_month')->value('value') ?? 25000;
            $colorCounter = $lastColor + $this->defaultColorIncrement;
        }

        return CounterReadingResult::success(
            serial: $serial,
            bwCounter: $bwCounter,
            colorCounter: $colorCounter,
            durationMs: 45,
            modelName: $printer->model?->name
        );
    }
}
