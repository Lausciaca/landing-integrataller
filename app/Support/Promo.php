<?php

namespace App\Support;

use App\Services\PlanesPublicos;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Launch promo (config `landing.promo`): a lifetime discount for whoever signs
 * up until the deadline (inclusive), read in the app timezone (Argentina). Each
 * plan has its own percentage in the SaaS (Pro 40, Corporation 50), so the
 * general badge says "Hasta 50%" and each price card shows its own;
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

    /**
     * Descuento de cada plan (Pro 40, Corporation 50) según el SaaS. Sin
     * datos del SaaS, el de respaldo para todos.
     *
     * @return list<float>
     */
    public static function porcentajes(): array
    {
        $datos = app(PlanesPublicos::class)->datos();
        $pcts = array_values(array_filter([
            $datos['pro']['descuento_pct'] ?? null,
            $datos['corporation']['descuento_pct'] ?? null,
        ], fn ($pct) => $pct > 0));

        return $pcts ?: array_filter([(float) config('landing.promo.descuento_pct', 0)]);
    }

    /** "50": el mayor descuento entre los planes. */
    public static function porcentajeMaximo(): ?string
    {
        $pcts = self::porcentajes();

        return $pcts ? self::porcentaje(max($pcts)) : null;
    }

    /**
     * Con un porcentaje, el de ese plan: "40% de descuento de por vida". Sin
     * él, el general: "Hasta 50% de descuento de por vida" (o "40% …" si
     * todos los planes tienen el mismo). Null si la promo terminó.
     */
    public static function texto(?float $pct = null): ?string
    {
        if (! self::activa()) {
            return null;
        }
        if ($pct !== null) {
            $porcentaje = self::porcentaje($pct);

            return $porcentaje !== null ? "{$porcentaje}% de descuento de por vida" : null;
        }

        $pcts = array_unique(self::porcentajes());
        $maximo = self::porcentajeMaximo();
        if ($maximo === null) {
            return null;
        }

        // Sin datos del SaaS el respaldo es el tope ("hasta"), como cuando los planes difieren.
        return count($pcts) > 1 || app(PlanesPublicos::class)->datos() === null
            ? "Hasta {$maximo}% de descuento de por vida"
            : "{$maximo}% de descuento de por vida";
    }

    /** "31/12" */
    public static function fechaCorta(): ?string
    {
        return self::hasta()?->format('d/m');
    }

    /** "31 de diciembre de 2026" */
    public static function fecha(): ?string
    {
        return self::hasta()?->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
    }
}
