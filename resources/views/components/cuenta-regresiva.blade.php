{{--
    Cuenta regresiva de la promo de por vida (App\Support\Promo, config landing.promo).
    Sale con los valores del servidor y resources/js/app.js la actualiza cada segundo;
    al llegar a cero se oculta. Pasada la fecha no se muestra.
    compacto: una línea, para la portada. fondo: oscuro (sobre azul) o claro.
--}}
@props(['compacto' => false, 'fondo' => 'oscuro'])

@php
    use App\Support\Promo;

    $hasta = Promo::activa() ? Promo::hasta() : null;
    if ($hasta) {
        $resto = max(0, $hasta->getTimestamp() - now()->getTimestamp());
        $partes = [
            'dias' => intdiv($resto, 86400),
            'horas' => intdiv($resto % 86400, 3600),
            'minutos' => intdiv($resto % 3600, 60),
            'segundos' => $resto % 60,
        ];
        $dosCifras = fn (int $n) => str_pad((string) $n, 2, '0', STR_PAD_LEFT);
        $oscuro = $fondo === 'oscuro';
    }
@endphp

@if ($hasta)
    <div {{ $attributes->merge(['class' => 'cuenta-regresiva']) }} data-cuenta-regresiva data-hasta="{{ $hasta->toIso8601String() }}">
        <p class="sr-only">La promo termina el {{ Promo::fecha() }}.</p>
        @if ($compacto)
            <p aria-hidden="true" @class(['t-cuerpo-chico flex flex-wrap items-center gap-x-1.5 font-medium', 'text-azul-100' => $oscuro, 'text-texto-secundario' => ! $oscuro])>
                <x-icon name="clock" @class(['h-4 w-4 shrink-0', 'text-celeste-400' => $oscuro, 'text-celeste-700' => ! $oscuro]) />
                <span>Termina en</span>
                <span @class(['tabular-nums font-bold', 'text-white' => $oscuro, 'text-azul-800' => ! $oscuro])>
                    <span data-dias>{{ $partes['dias'] }}</span>d
                    <span data-horas>{{ $dosCifras($partes['horas']) }}</span>h
                    <span data-minutos>{{ $dosCifras($partes['minutos']) }}</span>m
                    <span data-segundos>{{ $dosCifras($partes['segundos']) }}</span>s
                </span>
            </p>
        @else
            <p aria-hidden="true" @class(['t-cuerpo-chico font-medium', 'text-azul-100' => $oscuro, 'text-texto-secundario' => ! $oscuro])>La promo termina el {{ Promo::fecha() }}</p>
            <dl aria-hidden="true" class="mt-2 grid max-w-[22rem] grid-cols-4 gap-2">
                @foreach (['dias' => 'días', 'horas' => 'horas', 'minutos' => 'min', 'segundos' => 'seg'] as $clave => $etiqueta)
                    <div @class(['cuenta-regresiva-bloque', 'cuenta-regresiva-bloque-claro' => ! $oscuro])>
                        <dt class="text-[12px] leading-4">{{ $etiqueta }}</dt>
                        <dd class="text-[24px] font-bold leading-8 tabular-nums md:text-[28px] md:leading-9" data-{{ $clave }}>{{ $clave === 'dias' ? $partes[$clave] : $dosCifras($partes[$clave]) }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
@endif
