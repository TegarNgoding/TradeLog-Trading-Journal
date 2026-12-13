<?php

namespace App\Notifications;

use App\Models\TradingAccount;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class NewTradeNeedsJournalingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public TradingAccount $account,
        public Collection $trades
    ) {}

    public function via(object $notifiable): array
    {
        $channels = [];
        if ($notifiable->notify_email_new_trade ?? false) {
            $channels[] = 'mail';
        }
        if (($notifiable->notify_telegram_new_trade ?? false) && filled($notifiable->telegram_chat_id ?? null)) {
            $channels[] = TelegramChannel::class;
        }
        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $count = $this->trades->count();
        $first = $this->trades->first();
        $totalPnl = number_format((float) $this->trades->sum('pnl_net'), 2);

        return (new MailMessage)
            ->subject("TradeLog: {$count} Trade Baru di {$this->account->name} Perlu Dijurnal")
            ->greeting("Halo {$notifiable->name},")
            ->line("{$count} trade baru dari akun **{$this->account->name}** baru saja tersinkronisasi (contoh: {$first?->symbol}, Total PnL: {$totalPnl} {$this->account->currency}).")
            ->line('Lengkapi alasan entry, psikologi, dan strategi selagi ingatan masih segar.')
            ->action('Buka Quick Fill Sekarang', route('journal.quick-fill'))
            ->line('Disiplin jurnal adalah kunci konsistensi trading Anda.');
    }

    public function toTelegram(object $notifiable): string
    {
        $count = $this->trades->count();
        $lines = $this->trades->take(5)->map(function ($t) {
            $pnl = number_format((float) $t->pnl_net, 2);
            $sign = (float) $t->pnl_net >= 0 ? '+' : '';
            return "• <b>{$t->symbol}</b> (" . strtoupper($t->direction) . ") : {$sign}{$pnl}";
        })->implode("\n");

        $url = route('journal.quick-fill');

        return "<b>TradeLog — {$count} Trade Baru Tersinkronisasi</b>\n"
            ."Akun: <b>{$this->account->name}</b>\n\n"
            ."{$lines}\n\n"
            ."Lengkapi catatan jurnal di: {$url}";
    }
}