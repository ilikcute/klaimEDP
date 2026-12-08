<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationService
{
    public function notify(
        User $user,
        string $type,
        string $title,
        string $message,
        ?string $refType = null,
        ?int $refId = null
    ): Notification {
        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'reference_type' => $refType,
            'reference_id' => $refId,
        ]);

        $this->dispatchExternalChannels($user, $title, $message);

        return $notification;
    }

    public function notifyRole(
        string $roleName,
        string $type,
        string $title,
        string $message,
        ?string $refType = null,
        ?int $refId = null
    ): void {
        $role = Role::where('name', $roleName)->first();
        if (!$role) return;

        $users = $role->users()->where('is_active', true)->get();
        foreach ($users as $user) {
            $this->notify($user, $type, $title, $message, $refType, $refId);
        }
    }

    protected function dispatchExternalChannels(User $user, string $title, string $message): void
    {
        $text = "[KlaimEDP] {$title}\n{$message}";

        // shortcut: synchronous 5s HTTP dispatch; move to queued Job when notification volume exceeds ~100/min
        $waToken = config('services.whatsapp.token');
        if (!empty($waToken) && !empty($user->phone)) {
            $target = $this->normalizePhone($user->phone);
            if ($target !== '') {
                try {
                    Http::timeout(5)
                        ->withHeaders(['Authorization' => $waToken])
                        ->post(config('services.whatsapp.endpoint', 'https://api.fonnte.com/send'), [
                            'target' => $target,
                            'message' => $text,
                        ]);
                } catch (Throwable $e) {
                    Log::warning('WhatsApp notification dispatch failed', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $tgToken = config('services.telegram.bot_token');
        if (!empty($tgToken) && !empty($user->telegram_chat_id)) {
            try {
                Http::timeout(5)
                    ->post("https://api.telegram.org/bot{$tgToken}/sendMessage", [
                        'chat_id' => $user->telegram_chat_id,
                        'text' => $text,
                    ]);
            } catch (Throwable $e) {
                Log::warning('Telegram notification dispatch failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }
}
