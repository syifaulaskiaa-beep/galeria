<?php

namespace App\Console\Commands;

use App\Services\LotCloser;
use App\Services\OrderService;
use Illuminate\Console\Command;

class ProcessLots extends Command
{
    protected $signature = 'galeria:process';

    protected $description = 'Buka lot terjadwal, tutup lot yang habis waktu, dan batalkan pesanan yang lewat batas bayar';

    public function handle(LotCloser $closer, OrderService $orders): int
    {
        $this->info('Dibuka: '.$closer->openDue().' | Ditutup: '.$closer->closeDue().' | Pesanan kedaluwarsa: '.$orders->expireOverdue());

        return self::SUCCESS;
    }
}
