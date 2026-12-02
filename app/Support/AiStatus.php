<?php

namespace App\Support;

use App\Settings\SiteSettings;
use Throwable;

final class AiStatus
{
    public static function configured(): bool
    {
        return (bool) config('obrava.ai.enabled')
            && filled(config('obrava.ai.minimax.api_key'));
    }

    public static function enabled(): bool
    {
        if (! self::configured()) {
            return false;
        }

        try {
            return (bool) app(SiteSettings::class)->ai_assistant_enabled;
        } catch (Throwable) {
            return false;
        }
    }

    public static function provider(): string
    {
        return (string) config('obrava.ai.provider', 'minimax');
    }

    public static function model(): string
    {
        return (string) config('obrava.ai.minimax.model', 'MiniMax-M3.1-Flash');
    }

    public static function label(): string
    {
        return self::enabled() ? 'IA MiniMax activa' : 'Modo determinístico validado';
    }

    public static function shortLabel(): string
    {
        return self::enabled() ? 'IA activa' : 'Sin IA';
    }
}
