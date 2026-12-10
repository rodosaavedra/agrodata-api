<?php

namespace Tests\Feature;

use App\Models\Department;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceReportFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function token(): string
    {
        $res = $this->postJson('/api/auth/register', [
            'name' => 'Productor Prueba',
            'email' => 'prueba@example.com',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
            'participant_type' => 'productor',
            'consent' => true,
        ])->assertCreated();

        return $res->json('data.token');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'product' => 'soya',
            'price' => 100,
            'unit' => 'quintal',
            'price_type' => 'compra',
            'department_id' => Department::first()->id,
            'participant_type' => 'productor',
        ], $override);
    }

    public function test_normaliza_quintal_a_tonelada_y_queda_activo(): void
    {
        $this->withToken($this->token())
            ->postJson('/api/reports', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.price_normalized', 2173.91)
            ->assertJsonPath('data.status', 'active');
    }

    public function test_precio_fuera_de_rango_pasa_a_revision(): void
    {
        $this->withToken($this->token())
            ->postJson('/api/reports', $this->payload(['price' => 1, 'unit' => 'tonelada']))
            ->assertCreated()
            ->assertJsonPath('data.status', 'review')
            ->assertJsonPath('data.is_outlier', true);
    }

    public function test_rechaza_duplicado_en_24_horas(): void
    {
        $token = $this->token();
        $this->withToken($token)->postJson('/api/reports', $this->payload())->assertCreated();
        $this->withToken($token)->postJson('/api/reports', $this->payload())->assertUnprocessable();
    }

    public function test_unidad_no_permitida_para_el_producto(): void
    {
        $this->withToken($this->token())
            ->postJson('/api/reports', $this->payload(['product' => 'avicola', 'unit' => 'tonelada']))
            ->assertUnprocessable();
    }

    public function test_el_indice_se_calcula_con_reportes_activos(): void
    {
        $this->withToken($this->token())->postJson('/api/reports', $this->payload(['price' => 2500, 'unit' => 'tonelada']));

        $this->getJson('/api/indices')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'soya')
            ->assertJsonPath('data.0.compra.reports', 1);
    }
}
