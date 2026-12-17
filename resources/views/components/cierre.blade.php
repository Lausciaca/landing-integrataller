{{-- Bloque de cierre en azul-800 con el llamado principal. Máximo uno por página. --}}
@props(['title' => 'Tu taller, en orden.', 'text' => 'Probalo 14 días gratis, sin tarjeta. Sirve para talleres de cualquier tamaño.'])

<section class="bg-azul-800 text-white">
    <div class="contenedor flex flex-col gap-6 py-14 md:flex-row md:items-end md:justify-between md:py-20">
        <div class="max-w-[640px]">
            <h2 class="t-titulo-1 !text-white">{{ $title }}</h2>
            <p class="t-cuerpo-grande mt-3 text-azul-100">{{ $text }}</p>
        </div>
        <div class="flex shrink-0 flex-col gap-3 sm:flex-row">
            <a href="{{ \App\Support\Saas::signupUrl() }}" class="boton boton-claro" data-cta="registro" data-registro>Probar gratis</a>
            <a href="{{ \App\Support\Saas::demoUrl() }}" target="_blank" rel="noopener" class="boton boton-borde-claro" data-cta="demo-publica">Ver la demo</a>
        </div>
    </div>
</section>
