<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Jalankan setiap tanggal 1 jam 00:00 WIB (arsipkan booking bulan lalu ke E-Statement & bersihkan dari Dashboard/List Booking)
        $schedule->command('booking:recap-monthly')->monthlyOn(1, '00:00')->timezone('Asia/Jakarta');

        // Rekap otomatis registrasi photobooth + laba bersih ke email jam 02:00 WIB setelah event selesai, lalu hapus CSV & list tiket
        $schedule->command('photobooth:recap-events')->dailyAt('02:00')->timezone('Asia/Jakarta');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}