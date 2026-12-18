<?php

namespace App\Services\Printer;

use App\Models\Printer;

interface CounterReaderInterface
{
    /**
     * Verilen yazıcıdan SNMP veya sahte okuyucu üzerinden sayaçları ve seri numarasını okur.
     */
    public function read(Printer $printer): CounterReadingResult;
}
