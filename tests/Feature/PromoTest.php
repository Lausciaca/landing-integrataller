<?php

namespace Tests\Feature;

use App\Support\Promo;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PromoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'landing.saas_url' => 'https://app.integrataller.test',
            'landing.pricing_fallback' => [],
            'landing.promo.hasta' => '2026-12-31 23:59:59',
        ]);
        Http::fake(['https://app.integrataller.test/*' => Http::response(null, 503)]);
    }

    public function test_la_fecha_limite_es_el_31_de_diciembre_a_la_noche_en_argentina(): void
    {
        $this->assertSame('2026-12-31T23:59:59-03:00', Promo::hasta()->toIso8601String());
        $this->assertSame('31 de diciembre de 2026', Promo::fecha());
    }

    public function test_antes_de_la_fecha_muestra_la_promo_y_la_cuenta_regresiva(): void
    {
        $this->travelTo(Promo::hasta()->subDays(17)->subHours(3)->subMinutes(5)->subSeconds(9));

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<span class="oferta mt-2 flex w-fit md:mt-3">Hasta 50% de descuento de por vida</span>', $html);
        $this->assertStringContainsString('data-hasta="2026-12-31T23:59:59-03:00"', $html);
        $this->assertStringContainsString('La promo termina el 31 de diciembre de 2026.', $html);
        // Valores del servidor, para que se vea bien aunque el JS no cargue.
        $this->assertStringContainsString('<span data-dias>17</span>d', $html);
        $this->assertStringContainsString('<span data-horas>03</span>h', $html);
        $this->assertStringContainsString('<span data-minutos>05</span>m', $html);
        $this->assertStringContainsString('<span data-segundos>09</span>s', $html);
        $this->assertStringContainsString('¿Cómo funciona el descuento de por vida?', $html);

        $this->get('/contacto')->assertOk()->assertSee('50% de descuento de por vida')->assertSee('data-cuenta-regresiva', false);
    }

    public function test_pasada_la_fecha_la_promo_desaparece(): void
    {
        $this->travelTo(Promo::hasta()->addSecond());

        $this->get('/')->assertOk()
            ->assertDontSee('de por vida')
            ->assertDontSee('data-cuenta-regresiva', false)
            ->assertSee('data-registro>Probar gratis</a>', false);
        $this->get('/contacto')->assertOk()->assertDontSee('de por vida')->assertDontSee('data-cuenta-regresiva', false);
    }
}
