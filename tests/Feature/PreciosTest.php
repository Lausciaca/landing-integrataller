<?php

namespace Tests\Feature;

use App\Services\PlanesPublicos;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PreciosTest extends TestCase
{
    private const URL = 'https://app.integrataller.test/api/planes-publicos';

    protected function setUp(): void
    {
        parent::setUp();
        config(['landing.saas_url' => 'https://app.integrataller.test', 'landing.pricing_fallback' => []]);
    }

    private function pro(array $extra = []): array
    {
        return $extra + [
            'nombre' => 'Pro', 'precio' => 120000, 'descuento_pct' => 40, 'precio_final' => 72000,
            'ia' => false, 'descripcion' => 'Todo IntegraTaller, sin IA.',
        ];
    }

    private function saasResponde(array $planes, array $extra = []): void
    {
        Http::fake([self::URL => Http::response($extra + ['planes' => $planes, 'moneda' => 'ARS', 'prueba_dias' => 30, 'transferencia_descuento_pct' => 0])]);
    }

    public function test_la_home_muestra_los_precios_del_saas_con_el_descuento_del_plan(): void
    {
        $this->saasResponde([$this->pro()]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="precios"', $html);
        $this->assertStringContainsString('40% de descuento de por vida', $html);
        // La portada y la pregunta frecuente usan el mismo porcentaje que el plan, no el respaldo de la configuración.
        $this->assertStringContainsString('<span class="oferta mt-2 flex w-fit md:mt-3">40% de descuento de por vida</span>', $html);
        $this->assertStringNotContainsString('50% de descuento', $html);
        // Días de la prueba y pago anual (sin precio_anual del SaaS: 10 meses).
        $this->assertStringContainsString('30 días gratis, sin tarjeta', $html);
        $this->assertStringContainsString("el plan Pro sale $\u{00A0}720.000 por año, en vez de $\u{00A0}864.000.", $html);
        $this->assertStringContainsString("$\u{00A0}120.000", $html);
        $this->assertStringContainsString("$\u{00A0}72.000", $html);
        $this->assertStringContainsString('por mes, final', $html);
        // Ahorro de la beta calculado con los precios del plan.
        $this->assertStringContainsString("Ahorrás $\u{00A0}48.000 por mes", $html);
        $this->assertStringContainsString('Empezás al instante', $html);
        // Precio fijo por plan: sin calculadora ni extras.
        $this->assertStringContainsString('Todas tus sucursales y todo tu equipo, sin costo extra.', $html);
        $this->assertStringNotContainsString('¿Cuántas sucursales?', $html);
        $this->assertStringNotContainsString('extra suma', $html);
        $this->assertStringContainsString('Sin permanencia. Cancelás cuando quieras.', $html);
        $this->assertStringContainsString('data-cta="registro"', $html);
        $this->assertStringContainsString('href="https://app.integrataller.test/auth/google/redirect"', $html);
        // Precios entre "Talleres que confían" y "Cómo empezar".
        $this->assertTrue(strpos($html, 'id="clientes"') < strpos($html, 'id="precios"'));
        $this->assertTrue(strpos($html, 'id="precios"') < strpos($html, 'id="como-empezar"'));
        // Menú, pregunta frecuente y datos estructurados.
        $this->assertMatchesRegularExpression('~href="[^"]*#precios"[^>]*>Precios</a>~', $html);
        $this->assertStringContainsString('El plan Pro sale', $html);
        $this->assertStringContainsString('Es un precio fijo', $html);
        $this->assertStringNotContainsString('En la demo te pasamos el precio', $html);
        $this->assertStringContainsString('"offers":{"@type":"Offer","name":"Plan Pro","price":72000', $html);
        $this->assertStringContainsString('"priceCurrency":"ARS"', $html);
        // Sin Corporation no hay segunda tarjeta.
        $this->assertStringNotContainsString('Plan Corporation', $html);
    }

    public function test_el_pago_anual_usa_el_precio_anual_del_saas(): void
    {
        $this->saasResponde([$this->pro(['precio_anual' => 700000])]);

        $this->assertSame(700000.0, app(PlanesPublicos::class)->datos()['pro']['precio_anual']);
        $this->get('/')->assertOk()->assertSee("el plan Pro sale $\u{00A0}700.000 por año, en vez de $\u{00A0}864.000.", false);
    }

    public function test_corporation_y_transferencia_se_muestran_si_el_saas_los_informa(): void
    {
        $this->saasResponde(
            [$this->pro(), $this->pro(['nombre' => 'Corporation', 'precio' => 200000, 'descuento_pct' => 50, 'precio_final' => 100000, 'ia' => true, 'ia_consultas' => 2000])],
            ['transferencia_descuento_pct' => 10],
        );

        $this->get('/')->assertOk()
            ->assertSee('Plan Corporation')
            ->assertSee('Para el taller que quiere sumar inteligencia artificial, con una o varias sucursales.')
            ->assertDontSee('redes de sucursales')
            ->assertSee('2.000 consultas de IA por mes')
            ->assertSee('10% menos pagando por transferencia');
    }

    public function test_campania_pro_60000_con_40_y_corporation_75000_con_50_de_por_vida(): void
    {
        config(['landing.promo.hasta' => '2026-12-31 23:59:59']);
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-20 10:00', 'America/Argentina/Buenos_Aires'));
        $this->saasResponde([
            $this->pro(['precio' => 100000, 'descuento_pct' => 40, 'precio_final' => 60000, 'precio_anual' => 600000]),
            $this->pro(['nombre' => 'Corporation', 'precio' => 150000, 'descuento_pct' => 50, 'precio_final' => 75000, 'precio_anual' => 750000, 'ia' => true, 'ia_consultas' => 1000]),
        ], ['prueba_dias' => 14]);

        $html = $this->get('/')->assertOk()->getContent();
        $pesos = fn (int $n) => "$\u{00A0}".number_format($n, 0, ',', '.');

        // General: "hasta 50%"; cada tarjeta, el suyo.
        $this->assertStringContainsString('>Hasta 50% de descuento de por vida</span>', $html);
        $this->assertStringContainsString('<span class="oferta">40% de descuento de por vida</span>', $html);
        $this->assertStringContainsString('<span class="oferta">50% de descuento de por vida</span>', $html);
        $this->assertStringContainsString($pesos(60000), $html);
        $this->assertStringContainsString($pesos(75000), $html);
        $this->assertStringContainsString('Ahorrás '.$pesos(40000).' por mes', $html);
        $this->assertStringContainsString('Ahorrás '.$pesos(75000).' por mes', $html);
        // La fecha límite cuenta el registro, no el pago.
        $this->assertStringContainsString('Registrate hasta el 31 de diciembre de 2026 inclusive</span> y el descuento queda en tu cuenta para siempre: 40% en el plan Pro y 50% en el plan Corporation.', $html);
        $this->assertStringContainsString('Vale aunque tu primer pago sea en enero', $html);
        // Preguntas frecuentes coherentes con las tarjetas.
        $this->assertStringContainsString('El plan Pro sale '.$pesos(60000).' por mes, final, con 40% de descuento de por vida (lista: '.$pesos(100000).').', $html);
        $this->assertStringContainsString('El plan Corporation, con IA, sale '.$pesos(75000).' por mes, final, con 50% de descuento de por vida (lista: '.$pesos(150000).').', $html);
        $this->assertStringContainsString('el plan Pro sale '.$pesos(600000).' por año', $html);
        $this->assertStringContainsString('el plan Corporation sale '.$pesos(750000).' por año', $html);
        $this->assertStringContainsString('el descuento queda guardado en tu cuenta para siempre: 40% en el plan Pro y 50% en el plan Corporation.', $html);
        // Las dos tarjetas llevan a la prueba gratis.
        $this->assertSame(0, substr_count($html, 'Empezá ahora'));
        $this->assertStringContainsString('En la prueba gratis también usás la IA.', $html);
    }

    public function test_sin_saas_ni_respaldo_la_home_carga_sin_precios(): void
    {
        Http::fake([self::URL => Http::response('caído', 500)]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('id="precios"', $html);
        $this->assertDoesNotMatchRegularExpression('~>Precios</a>~', $html);
        $this->assertStringNotContainsString('"offers"', $html);
        $this->assertStringContainsString('¿Cuánto cuesta?', $html);
    }

    public function test_sin_saas_usa_el_respaldo_de_la_configuracion(): void
    {
        Http::fake([self::URL => Http::response(null, 503)]);
        config(['landing.pricing_fallback' => ['planes' => [$this->pro(['precio' => 90000, 'precio_final' => 45000, 'descuento_pct' => 50])], 'prueba_dias' => 30]]);

        $this->get('/')->assertOk()->assertSee('id="precios"', false)->assertSee("$\u{00A0}45.000");
    }

    public function test_los_precios_quedan_en_cache_una_hora(): void
    {
        $this->saasResponde([$this->pro()]);

        $this->get('/')->assertOk();
        $this->app->forgetScopedInstances();
        $this->get('/servicios')->assertOk();
        $this->app->forgetScopedInstances();
        $this->get('/')->assertOk();
        Http::assertSentCount(1);

        $this->travel(61)->minutes();
        // En producción cada request arma su instancia; en el test se reutiliza la app.
        $this->app->forgetScopedInstances();
        $this->get('/')->assertOk();
        Http::assertSentCount(2);
    }
}
