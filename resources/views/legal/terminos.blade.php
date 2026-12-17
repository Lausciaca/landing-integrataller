@extends('layouts.app')

@section('title', 'Términos y Condiciones — IntegraTaller')
@section('meta_description', 'Términos y Condiciones de uso de IntegraTaller, software de gestión para talleres mecánicos y de estética vehicular.')
@section('canonical', route('terminos'))

@section('content')
    <x-page-header eyebrow="Legal" title="Términos y Condiciones">
        <p class="t-cuerpo-chico mt-4 text-texto-secundario">Última actualización: 17/12/2026</p>
    </x-page-header>

    <section class="seccion bg-white">
        <div class="contenedor">
            <div class="max-w-[680px] space-y-8 text-texto">
                <div>
                    <h2 class="t-titulo-3">1. Aceptación</h2>
                    <p class="mt-2">Al registrarte y utilizar IntegraTaller aceptás estos Términos y Condiciones. Si no estás de acuerdo, no utilices el servicio.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">2. Descripción del servicio</h2>
                    <p class="mt-2">IntegraTaller es una plataforma de gestión en la nube para talleres mecánicos y de estética vehicular de cualquier tamaño, con una o varias sucursales. Provee módulos de órdenes de trabajo, presupuestos, clientes y vehículos, turnos, stock, caja y finanzas, reportes y avisos a clientes. El plan Corporation suma funciones de inteligencia artificial con un cupo mensual de consultas.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">3. Cuenta y accesos</h2>
                    <p class="mt-2">Te registrás con tu cuenta de Google y la cuenta del taller se crea al instante. El taller es responsable de la veracidad de los datos que carga y de la confidencialidad de los accesos de su equipo. Se admite una prueba gratis por taller (por email y CUIT).</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">4. Prueba gratis</h2>
                    <p class="mt-2">La prueba gratis dura 14 días, incluye todo el sistema y no pide tarjeta. Al terminar, si no pagaste, la cuenta queda en modo solo lectura: podés entrar y ver tu información, pero no cargar datos nuevos. No se borra nada y la cuenta se reactiva al acreditarse el pago.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">5. Precios y pagos</h2>
                    <p class="mt-2">Los precios son fijos por plan, en pesos argentinos (AR$) y finales, y se publican en integrataller.com. No dependen de la cantidad de sucursales ni de usuarios. Se paga por MercadoPago, por mes o por año (12 meses al precio de 10), con débito automático o con un pago único. Los precios de lista pueden actualizarse.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">6. Descuento de lanzamiento de por vida</h2>
                    <p class="mt-2">Quien se registra hasta el 31 de diciembre de 2026 inclusive (hora de Argentina) obtiene un descuento sobre el precio de lista que queda asociado a su cuenta para siempre: 40% en el plan Pro y 50% en el plan Corporation. El descuento se fija al registrarse, no al pagar: rige aunque el primer pago se haga después de esa fecha. Se aplica sobre el precio de lista vigente en cada cobro, se mantiene si la cuenta cambia de plan y se conserva si la cuenta pasa a solo lectura y después se reactiva. No es transferible a otra cuenta.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">7. Cancelación</h2>
                    <p class="mt-2">Podés dejar de pagar cuando quieras: si tenés débito automático, lo cancelás en MercadoPago. La cuenta queda en modo solo lectura al vencer el período pagado.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">8. Uso aceptable</h2>
                    <p class="mt-2">No está permitido utilizar la plataforma para actividades ilícitas, intentar vulnerar su seguridad ni revender el servicio sin autorización expresa.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">9. Disponibilidad y soporte</h2>
                    <p class="mt-2">Realizamos nuestros mejores esfuerzos para mantener el servicio disponible de forma continua, con monitoreo y copias de seguridad automáticas. El soporte se brinda por WhatsApp.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">10. Datos y limitación de responsabilidad</h2>
                    <p class="mt-2">La información que carga el taller es propiedad de cada taller. IntegraTaller no será responsable por daños indirectos derivados del uso del servicio. El tratamiento de los datos personales se rige por nuestra Política de Privacidad.</p>
                </div>

                <div>
                    <h2 class="t-titulo-3">11. Contacto</h2>
                    <p class="mt-2">
                        Para consultas sobre estos términos, escribinos por
                        <a href="{{ route('contacto') }}" class="enlace">nuestra página de contacto</a>.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => 'Términos y Condiciones — IntegraTaller',
            'url' => route('terminos'),
            'inLanguage' => 'es-AR',
            'dateModified' => '2026-12-17',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>
@endpush
