<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomeContentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['landing.saas_url' => 'https://app.integrataller.test', 'landing.pricing_fallback' => [], 'landing.video_url' => null]);
        Http::fake(['https://app.integrataller.test/*' => Http::response(null, 503)]);
    }

    public function test_preguntas_nuevas_desplegables_y_en_el_json_ld(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach ([
            '¿Cómo funciona la prueba gratis?',
            '¿Qué incluye la preparación inicial?',
            '¿Cómo puedo pagar?',
            '¿Puedo pagar el año por adelantado?',
            '¿Tengo que firmar un contrato o hay permanencia?',
            '¿Emite factura electrónica de ARCA?',
            '¿Qué pasa con mis datos? ¿Puedo exportarlos?',
            '¿Qué pasa si se corta internet?',
            '¿Cómo funciona el descuento de por vida?',
        ] as $pregunta) {
            $this->assertSame(2, substr_count($html, $pregunta), "Falta en la página o en el FAQPage: {$pregunta}");
        }
        $this->assertGreaterThan(8, substr_count($html, '<details data-revelar class="pregunta'));
        // Sin datos del SaaS: "hasta 50%" y la fecha límite inclusive, aunque el primer pago sea en enero.
        $this->assertStringContainsString(' inclusive, el descuento queda guardado en tu cuenta para siempre', $html);
        $this->assertStringContainsString('Vale aunque tu primer pago sea después de esa fecha (por ejemplo, en enero', $html);
        $this->assertStringContainsString('¿Sirve para un taller chico?', $html);
        // Sin datos del SaaS, la prueba es de 14 días y el pago anual se explica sin montos.
        $this->assertStringContainsString('Son 14 días con todo el sistema y sin tarjeta', $html);
        $this->assertStringContainsString('Incluye hasta 1.000 filas de la planilla', $html);
        $this->assertStringContainsString('Por MercadoPago, con tarjeta de crédito, de débito o dinero en cuenta.', $html);
        $this->assertStringContainsString('Sí. Pagás 10 meses y usás 12. Lo pagás de una vez', $html);
        $this->assertStringNotContainsString('¿Qué voy a ver en la demo?', $html);
    }

    public function test_beneficios_en_plata_y_reversion_de_riesgo(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Ninguna orden se te pasa sin cobrar.', $html);
        $this->assertStringContainsString('Presupuestos por WhatsApp', $html);
        $this->assertStringContainsString('Con recuperar un trabajo sin cobrar por mes, el sistema se paga solo.', $html);
        // Portada y cierre (precios no se muestra sin datos del SaaS).
        $this->assertSame(2, substr_count($html, 'Empezás al instante con tu cuenta de Google. Sin permanencia.'));
    }

    public function test_capturas_reales_con_dimensiones_y_carga_diferida_fuera_de_la_portada(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('img/producto/panel-sucursales-celular.webp', $html);
        foreach (['orden-de-trabajo', 'historial-patente', 'caja-del-dia', 'presupuesto-whatsapp'] as $captura) {
            $this->assertMatchesRegularExpression('~img/producto/'.$captura.'\.webp" alt="[^"]+" width="\d+" height="\d+" loading="lazy"~', $html);
            $this->assertFileExists(public_path("img/producto/{$captura}.webp"));
            $this->assertLessThan(200 * 1024, filesize(public_path("img/producto/{$captura}.webp")));
        }
        $this->assertStringNotContainsString('<x-nodos', $html);
    }

    public function test_el_menu_ya_no_lleva_a_clientes(): void
    {
        $this->get('/')->assertOk()->assertDontSee('#clientes"', false);
    }

    public function test_el_video_solo_aparece_si_esta_configurado(): void
    {
        $this->get('/')->assertDontSee('data-video-youtube', false);

        config(['landing.video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);
        $this->get('/')->assertSee('data-video-youtube="dQw4w9WgXcQ"', false)->assertSee('loading="lazy"', false);

        config(['landing.video_url' => 'https://integrataller.com/video/recorrido.mp4']);
        $this->get('/')->assertSee('preload="none"', false)->assertSee('poster=', false)->assertSee('recorrido.mp4', false);
    }

    public function test_por_defecto_muestra_el_recorrido_propio(): void
    {
        config(['landing.video_url' => 'video/como-funciona.mp4', 'landing.video_poster' => 'video/como-funciona.jpg', 'landing.video_title' => 'Mirá cómo funciona en poco más de un minuto']);

        $this->get('/')->assertOk()
            ->assertSee('<source src="'.asset('video/como-funciona.mp4').'" type="video/mp4">', false)
            ->assertSee('poster="'.asset('video/como-funciona.jpg').'"', false)
            ->assertSee('Mirá cómo funciona en poco más de un minuto');
        $this->assertFileExists(public_path('video/como-funciona.jpg'));
        $this->assertLessThan(5 * 1024 * 1024, filesize(public_path('video/como-funciona.mp4')));
    }

    public function test_testimonio_muestra_los_datos_nuevos_cuando_estan_cargados(): void
    {
        $this->get('/')->assertSee('Taller Sciaca')->assertSee('Servicios para automotores');

        config(['landing.testimonials.0.name' => 'Nombre Apellido', 'landing.testimonials.0.role' => 'Dueño', 'landing.testimonials.0.size' => '2 sucursales']);
        $this->get('/')->assertSee('Nombre Apellido')->assertSee('Dueño, Taller Sciaca')->assertSee('2 sucursales');
    }
}
