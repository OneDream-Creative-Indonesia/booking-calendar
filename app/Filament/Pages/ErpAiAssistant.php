<?php

namespace App\Filament\Pages;

use App\Services\SnapFunAiService;
use Carbon\Carbon;
use Filament\Pages\Page;

class ErpAiAssistant extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-sparkles';
    protected static ?string $navigationLabel = 'Asisten AI';
    protected static ?string $title = 'Asisten AI — Snap Fun ERP & Studio';
    protected static ?string $navigationGroup = 'Keuangan';
    protected static ?int $navigationSort = 0;
    protected static string $view = 'filament.pages.erp-ai-assistant';

    public string $question = '';
    public array $messages = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function mount(): void
    {
        $this->messages = [
            [
                'role' => 'assistant',
                'text' => "Halo! Tanyakan apa saja tentang **background favorit**, **paket terlaris**, **jam ramai**, **pendapatan/laba**, **booking hari ini/besok**, **ruangan**, **izin konten**, **voucher**, **aset**, **stok**, atau **PO**.",
                'time' => Carbon::now('Asia/Jakarta')->format('H:i'),
            ],
        ];
    }

    public function askQuick(string $prompt): void
    {
        $this->question = $prompt;
        $this->send();
    }

    public function clearChat(): void
    {
        $this->mount();
    }

    public function send(): void
    {
        $q = trim($this->question);
        if ($q === '') {
            return;
        }

        $this->messages[] = [
            'role' => 'user',
            'text' => $q,
            'time' => Carbon::now('Asia/Jakarta')->format('H:i'),
        ];

        $this->question = '';
        $answer = app(SnapFunAiService::class)->answer($q);

        $this->messages[] = [
            'role' => 'assistant',
            'text' => $answer,
            'time' => Carbon::now('Asia/Jakarta')->format('H:i'),
        ];
    }
}
