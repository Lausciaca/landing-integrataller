<?php

namespace App\Support;

use App\Services\PlanesPublicos;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Launch promo (config `landing.promo`): a lifetime discount for whoever signs
 * up before the deadline, read in the app timezone (Argentina). The percentage
 * is the Pro plan's discount in the SaaS, so every badge matches the prices;
 * `landing.promo.descuento_pct` is only the fallback when the SaaS has no data.
 * Once the deadline passes the promo and its countdown stop showing.
 */
final class Promo
{
    public static function hasta(): ?CarbonImmutable
    {
        $hasta = config('landing.promo.hasta');
        if (blank($hasta)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($hasta, config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    public static function activa(): bool
    {
        $hasta = self::hasta();

        return $hasta !== null && $hasta->isFuture();
    }

    public static function porcentaje(?float $pct = null): ?string
    {
        $pct ??= app(PlanesPublicos::class)->datos()['pro']['descuento_pct'] ?? (float) config('landing.promo.descuento_pct', 0);

        return $pct > 0 ? rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',') : null;
    }

    /** "50% de descuento de por vida", or null when the promo is over or has no discount. */
    public static function texto(?float $pct = null): ?string
    {
        $porcentaje = self::porcentaje($pct);

        return self::activa() && $porcentaje !== null ? "{$porcentaje}% de descuento de por vida" : null;
    }

    /** "31 de diciembre de 2026" */
    public static function fecha(): ?string
    {
        return self::hasta()?->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
    }
}
