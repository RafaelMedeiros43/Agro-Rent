<?php

namespace Tests\Feature\Web;

use App\Enums\MachineStatus;
use App\Enums\RentalStatus;
use App\Models\Category;
use App\Models\EquipmentModel;
use App\Models\Location;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use App\Models\Rental;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * Catálogo público de máquinas (Elemento B): listagem, filtros, paginação e detalhe (RF08, RF09, RNF03).
 */
class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Datas fixas: "hoje" é 01/01/2027
        $this->travelTo('2027-01-01');
    }

    // Ids das máquinas que aparecem na página
    private function idsOnPage($response): array
    {
        return $response->viewData('machines')->pluck('id')->sort()->values()->all();
    }

    // Pedaço do HTML desde $start até ao primeiro $end que vem a seguir ('' se $start não existir)
    private function htmlBetween(string $html, string $start, string $end): string
    {
        $from = strpos($html, $start);
        if ($from === false) {
            return '';
        }

        $to = strpos($html, $end, $from);

        return $to === false ? substr($html, $from) : substr($html, $from, $to - $from);
    }

    // O link com este texto está marcado como o ativo (aria-current="page")? Pode ter um ícone antes do texto.
    private function assertActiveLink(string $html, string $text): void
    {
        $this->assertMatchesRegularExpression('/<a[^>]*aria-current="page"[^>]*>(?:(?!<\/a>).)*?'.preg_quote($text, '/').'\s*<\/a>/su', $html);
    }

    public function test_catalog_paginates_12(): void
    {
        Machine::factory()->count(15)->create();

        $response = $this->get(route('catalog.index'))->assertOk();

        $machines = $response->viewData('machines');
        $this->assertInstanceOf(LengthAwarePaginator::class, $machines);
        $this->assertCount(12, $machines->items());
        $this->assertSame(15, $machines->total());

        // A 2.ª página tem as restantes 3
        $this->assertCount(3, $this->get(route('catalog.index', ['page' => 2]))->viewData('machines')->items());
    }

    public function test_catalog_shows_name_price_and_location(): void
    {
        $machine = Machine::factory()->create(['daily_price' => 1234.5]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee($machine->display_name)
            ->assertSee('1 234,50 €')
            ->assertSee($machine->location->name);
    }

    public function test_filter_by_category(): void
    {
        $tratores = Category::factory()->create(['type' => 'Tratores']);
        $trator = Machine::factory()->for(EquipmentModel::factory()->for($tratores))->create();
        Machine::factory()->create(); // outra categoria

        $response = $this->get(route('catalog.index', ['category_id' => $tratores->id]));

        $this->assertSame([$trator->id], $this->idsOnPage($response));
    }

    public function test_filter_by_group_machines_or_accessories(): void
    {
        $trator = Machine::factory()->for(EquipmentModel::factory()->for(Category::factory()))->create();
        $reboque = Machine::factory()->for(EquipmentModel::factory()->for(Category::factory()->accessory()))->create();

        $this->assertSame([$trator->id], $this->idsOnPage($this->get(route('catalog.index', ['group' => 'maquinas']))));
        $this->assertSame([$reboque->id], $this->idsOnPage($this->get(route('catalog.index', ['group' => 'acessorios']))));
        $this->get(route('catalog.index', ['group' => 'acessorios']))->assertSee('Acessórios e alfaias');
    }

    public function test_invalid_group_shows_error(): void
    {
        $this->get(route('catalog.index', ['group' => 'tudo']))->assertSessionHasErrors('group');
    }

    public function test_filter_by_brand_and_model(): void
    {
        $model = EquipmentModel::factory()->create(['brand' => 'Kubota']);
        $kubota = Machine::factory()->for($model)->create();
        Machine::factory()->for(EquipmentModel::factory()->create(['brand' => 'Fendt']))->create();

        $this->assertSame([$kubota->id], $this->idsOnPage($this->get(route('catalog.index', ['brand' => 'Kubota']))));
        $this->assertSame([$kubota->id], $this->idsOnPage($this->get(route('catalog.index', ['equipment_model_id' => $model->id]))));
    }

    public function test_filter_by_price_range(): void
    {
        Machine::factory()->create(['daily_price' => 30]);
        $middle = Machine::factory()->create(['daily_price' => 100]);
        Machine::factory()->create(['daily_price' => 500]);

        $response = $this->get(route('catalog.index', ['min_price' => 50, 'max_price' => 200]));

        $this->assertSame([$middle->id], $this->idsOnPage($response));
    }

    public function test_filter_by_island(): void
    {
        // Ponta Delgada e Lagoa são ambas em São Miguel; Horta é no Faial
        $pontaDelgada = Machine::factory()->for(Location::factory()->create(['name' => 'Ponta Delgada']))->create();
        $lagoa = Machine::factory()->for(Location::factory()->create(['name' => 'Lagoa']))->create();
        Machine::factory()->for(Location::factory()->create(['name' => 'Horta']))->create();

        $this->assertSame(
            collect([$pontaDelgada->id, $lagoa->id])->sort()->values()->all(),
            $this->idsOnPage($this->get(route('catalog.index', ['island' => 'São Miguel'])))
        );
        $this->get(route('catalog.index', ['island' => 'Madeira']))->assertSessionHasErrors('island');
    }

    public function test_empty_result_suggests_which_filter_to_remove(): void
    {
        Machine::factory()->create(['daily_price' => 100]);

        $this->get(route('catalog.index', ['min_price' => 5000]))
            ->assertSee('Tirar «desde 5 000,00 €/dia»');
    }

    public function test_filter_by_location(): void
    {
        $horta = Location::factory()->create(['name' => 'Horta']);
        $inHorta = Machine::factory()->for($horta)->create();
        Machine::factory()->create();

        $this->assertSame([$inHorta->id], $this->idsOnPage($this->get(route('catalog.index', ['location_id' => $horta->id]))));
    }

    public function test_unavailable_machine_is_listed_with_badge_without_dates(): void
    {
        Machine::factory()->status(MachineStatus::Indisponivel)->create();

        $this->get(route('catalog.index'))->assertOk()->assertSee('Indisponível');
    }

    public function test_filter_by_dates_hides_rented_machine(): void
    {
        $free = Machine::factory()->create();
        $rented = Machine::factory()->create();
        Rental::factory()->for($rented)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();

        $response = $this->get(route('catalog.index', ['start_date' => '2027-01-12', 'end_date' => '2027-01-14']));

        $this->assertSame([$free->id], $this->idsOnPage($response));
    }

    public function test_filter_by_dates_hides_machines_in_maintenance_or_unavailable(): void
    {
        $free = Machine::factory()->create();
        $inMaintenance = Machine::factory()->create();
        MaintenanceLog::factory()->for($inMaintenance)->create(['start_date' => '2027-01-11', 'end_date' => '2027-01-11']);
        Machine::factory()->status(MachineStatus::Indisponivel)->create();

        $response = $this->get(route('catalog.index', ['start_date' => '2027-01-10', 'end_date' => '2027-01-12']));

        $this->assertSame([$free->id], $this->idsOnPage($response));
    }

    public function test_invalid_date_range_shows_error(): void
    {
        $this->get(route('catalog.index', ['start_date' => '2027-01-12', 'end_date' => '2027-01-10']))
            ->assertRedirect(route('catalog.index'))
            ->assertSessionHasErrors('end_date');
    }

    public function test_invalid_dates_keep_the_other_filters(): void
    {
        $location = Location::factory()->create();

        // Datas trocadas: volta ao catálogo com a localização, mas sem as datas erradas
        $this->get(route('catalog.index', ['location_id' => $location->id, 'start_date' => '2027-01-12', 'end_date' => '2027-01-10']))
            ->assertRedirect(route('catalog.index', ['location_id' => $location->id]))
            ->assertSessionHasErrors('end_date')
            ->assertSessionHasInput('start_date', '2027-01-12');
    }

    public function test_cards_show_total_and_carry_the_dates_to_the_detail(): void
    {
        $machine = Machine::factory()->create(['daily_price' => 100]);

        // 10 a 12 de janeiro = 3 dias × 100,00 € = 300,00 €
        $this->get(route('catalog.index', ['start_date' => '2027-01-10', 'end_date' => '2027-01-12']))
            ->assertOk()
            ->assertSee('3 dias')
            ->assertSee('300,00 €')
            ->assertSee(route('catalog.show', [$machine, 'start_date' => '2027-01-10', 'end_date' => '2027-01-12']));
    }

    public function test_empty_result_offers_to_clear_the_filters(): void
    {
        Machine::factory()->create(['daily_price' => 100]);

        $this->get(route('catalog.index', ['min_price' => 5000]))
            ->assertOk()
            ->assertSee('Não há máquinas que correspondam à pesquisa.')
            ->assertSee('Limpar filtros');
    }

    public function test_show_page_shows_total_for_the_dates_in_the_link(): void
    {
        $machine = Machine::factory()->create(['daily_price' => 100]);

        $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-10', 'end_date' => '2027-01-14']))
            ->assertOk()
            ->assertSee('5 dias')
            ->assertSee('500,00 €');
    }

    public function test_show_page_ignores_invalid_dates_in_the_link(): void
    {
        $machine = Machine::factory()->create(['daily_price' => 100]);

        // Fim antes do início, ou datas no passado: não mostra total nem dá erro
        $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-14', 'end_date' => '2027-01-10']))
            ->assertOk()
            ->assertDontSee('500,00 €');
        $this->get(route('catalog.show', [$machine, 'start_date' => '2026-12-01', 'end_date' => 'abc']))
            ->assertOk();
    }

    public function test_show_page_says_until_when_the_machine_is_in_maintenance(): void
    {
        $machine = Machine::factory()->status(MachineStatus::Manutencao)->create();
        MaintenanceLog::factory()->for($machine)->create(['start_date' => '2026-12-30', 'end_date' => '2027-01-05']);

        // Pode ser pedida para depois da manutenção; o cliente vê até quando dura
        $this->get(route('catalog.show', $machine))
            ->assertOk()
            ->assertSee('Em manutenção até 05/01/2027.');
    }

    public function test_show_page_has_no_maintenance_warning_without_a_current_log(): void
    {
        $machine = Machine::factory()->status(MachineStatus::Manutencao)->create();

        $this->get(route('catalog.show', $machine))->assertOk()->assertDontSee('Em manutenção até');
    }

    public function test_show_page_refuses_dates_that_are_already_taken(): void
    {
        $machine = Machine::factory()->create(['daily_price' => 100]);
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-12', '2027-01-20')->create();

        // 10 a 14 sobrepõe-se ao aluguer de 12 a 20: não mostra total e explica porquê
        $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-10', 'end_date' => '2027-01-14']))
            ->assertOk()
            ->assertSee('A máquina já está alugada entre 12/01/2027 e 20/01/2027.')
            ->assertSee('Ocupada nestas datas')
            ->assertDontSee('500,00 €');

        // Datas livres: mostra o total e "Livre nestas datas"
        $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-21', 'end_date' => '2027-01-25']))
            ->assertSee('Livre nestas datas')
            ->assertSee('500,00 €');
    }

    public function test_unavailable_machines_come_last(): void
    {
        $unavailable = Machine::factory()->status(MachineStatus::Indisponivel)->create(['daily_price' => 10]);
        $available = Machine::factory()->create(['daily_price' => 300]);

        $ids = $this->get(route('catalog.index'))->viewData('machines')->pluck('id')->all();
        $this->assertSame([$available->id, $unavailable->id], $ids);
    }

    public function test_invalid_dates_show_a_single_notice_above_the_results(): void
    {
        $this->followingRedirects()
            ->get(route('catalog.index', ['start_date' => '2027-01-12', 'end_date' => '2027-01-10']))
            ->assertSee('As datas não foram aplicadas')
            ->assertDontSee('Verifique os dados introduzidos');
    }

    public function test_catalog_is_sorted_by_price_by_default_and_can_be_reversed(): void
    {
        $expensive = Machine::factory()->create(['daily_price' => 300]);
        $cheap = Machine::factory()->create(['daily_price' => 50]);

        $ids = fn ($response) => $response->viewData('machines')->pluck('id')->all();

        $this->assertSame([$cheap->id, $expensive->id], $ids($this->get(route('catalog.index'))));
        $this->assertSame([$expensive->id, $cheap->id], $ids($this->get(route('catalog.index', ['sort' => 'preco_desc']))));
        $this->get(route('catalog.index', ['sort' => 'outra']))->assertSessionHasErrors('sort');
    }

    public function test_model_filter_only_lists_models_of_the_chosen_brand(): void
    {
        $deere = EquipmentModel::factory()->create(['brand' => 'John Deere', 'model_name' => '6120M']);
        $kubota = EquipmentModel::factory()->create(['brand' => 'Kubota', 'model_name' => 'M5-111']);

        $models = $this->get(route('catalog.index', ['brand' => 'Kubota']))->viewData('equipmentModels');

        $this->assertTrue($models->contains($kubota));
        $this->assertFalse($models->contains($deere));
    }

    public function test_locations_show_the_island(): void
    {
        $location = Location::factory()->create(['name' => 'Vila do Porto']);
        Machine::factory()->create(['location_id' => $location->id]);

        $this->assertSame('Vila do Porto (Santa Maria)', $location->label);
        $this->get(route('catalog.index'))->assertSee('Vila do Porto (Santa Maria)');
    }

    public function test_dates_must_come_in_pairs_and_not_in_the_past(): void
    {
        $this->get(route('catalog.index', ['start_date' => '2027-01-12']))->assertSessionHasErrors('end_date');
        $this->get(route('catalog.index', ['start_date' => '2026-12-20', 'end_date' => '2026-12-22']))
            ->assertSessionHasErrors('start_date');
    }

    public function test_show_page_lists_blocked_periods(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();
        MaintenanceLog::factory()->for($machine)->create(['start_date' => '2027-02-01', 'end_date' => '2027-02-03']);
        // Não aparecem: aluguer só pendente e manutenção que já acabou
        Rental::factory()->for($machine)->status(RentalStatus::Pendente)->between('2027-03-01', '2027-03-02')->create();
        MaintenanceLog::factory()->for($machine)->create(['start_date' => '2026-11-01', 'end_date' => '2026-11-02']);

        $this->get(route('catalog.show', $machine))
            ->assertOk()
            ->assertSee($machine->display_name)
            ->assertSeeInOrder(['10/01/2027', '12/01/2027', '01/02/2027', '03/02/2027'])
            ->assertDontSee('01/03/2027')
            ->assertDontSee('01/11/2026');
    }

    public function test_show_page_returns_404_for_unknown_machine(): void
    {
        $this->get('/maquinas/999999')->assertNotFound();
    }

    public function test_catalog_query_count_is_bounded(): void
    {
        Machine::factory()->count(30)->create();

        DB::enableQueryLog();
        $this->get(route('catalog.index', ['start_date' => '2027-01-10', 'end_date' => '2027-01-12']))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Sem o problema N+1: o número de queries não cresce com o número de máquinas.
        // (9 = as 8 de antes + 1 COUNT para a etiqueta das datas dizer quantos resultados há sem elas)
        $this->assertLessThanOrEqual(9, $count, "Foram feitas {$count} queries");
    }

    public function test_header_has_no_links_to_machines_or_accessories(): void
    {
        $html = $this->get(route('catalog.index'))->assertOk()->getContent();

        // Na navbar só ficam "Catálogo" e "Como funciona"; Máquinas/Acessórios passam a ser abas do catálogo
        $navbar = $this->htmlBetween($html, 'agro-navbar__center', '</ul>');
        $this->assertNotSame('', $navbar);
        $this->assertStringNotContainsString('group=maquinas', $navbar);
        $this->assertStringNotContainsString('group=acessorios', $navbar);
    }

    public function test_catalog_has_type_tabs_with_the_active_one_marked(): void
    {
        // Sem grupo: a aba ativa é "Tudo"
        $html = $this->get(route('catalog.index'))->assertOk()->getContent();
        $tabs = $this->htmlBetween($html, 'aria-label="Tipo de equipamento"', '</nav>');
        $this->assertStringContainsString('group=maquinas', $tabs);
        $this->assertStringContainsString('group=acessorios', $tabs);
        $this->assertActiveLink($tabs, 'Tudo');

        // Com "acessorios": a aba ativa é "Acessórios"
        $html = $this->get(route('catalog.index', ['group' => 'acessorios']))->getContent();
        $this->assertActiveLink($this->htmlBetween($html, 'aria-label="Tipo de equipamento"', '</nav>'), 'Acessórios');
    }

    public function test_subcategory_tabs_only_appear_with_a_group_and_only_list_that_group(): void
    {
        $tratores = Category::factory()->create(['type' => 'Tratores']);
        Category::factory()->accessory()->create(['type' => 'Reboques']);

        // Sem grupo: não há abas de subcategoria
        $this->get(route('catalog.index'))->assertDontSee('aria-label="Subcategoria"', false);

        // Em "Máquinas": "Todas" + Tratores, sem Reboques
        $response = $this->get(route('catalog.index', ['group' => 'maquinas']));
        $this->assertEquals([$tratores->id], $response->viewData('categories')->pluck('id')->all());
        $subtabs = $this->htmlBetween($response->getContent(), 'aria-label="Subcategoria"', '</nav>');
        $this->assertStringContainsString('Tratores', $subtabs);
        $this->assertStringNotContainsString('Reboques', $subtabs);
        $this->assertActiveLink($subtabs, 'Todas');

        // Com a subcategoria escolhida, é essa a ativa
        $response = $this->get(route('catalog.index', ['group' => 'maquinas', 'category_id' => $tratores->id]));
        $this->assertActiveLink($this->htmlBetween($response->getContent(), 'aria-label="Subcategoria"', '</nav>'), 'Tratores');
    }

    public function test_category_without_group_infers_the_group(): void
    {
        $reboques = Category::factory()->accessory()->create(['type' => 'Reboques']);
        $reboque = Machine::factory()->for(EquipmentModel::factory()->for($reboques))->create();
        Category::factory()->create(['type' => 'Tratores']);

        $response = $this->get(route('catalog.index', ['category_id' => $reboques->id]))->assertOk();

        // O grupo vem da categoria, para as abas mostrarem "Acessórios" > "Reboques"
        $this->assertSame('acessorios', $response->viewData('filters')['group']);
        $this->assertEquals([$reboques->id], $response->viewData('categories')->pluck('id')->all());
        $this->assertSame([$reboque->id], $this->idsOnPage($response));
    }

    public function test_category_of_the_other_group_is_ignored(): void
    {
        $reboques = Category::factory()->accessory()->create(['type' => 'Reboques']);
        $trator = Machine::factory()->for(EquipmentModel::factory()->for(Category::factory()))->create();
        Machine::factory()->for(EquipmentModel::factory()->for($reboques))->create();

        // "Máquinas" com uma categoria de acessórios: fica só o grupo (em vez de zero resultados)
        $response = $this->get(route('catalog.index', ['group' => 'maquinas', 'category_id' => $reboques->id]))->assertOk();

        $this->assertArrayNotHasKey('category_id', $response->viewData('filters'));
        $this->assertSame('maquinas', $response->viewData('filters')['group']);
        $this->assertSame([$trator->id], $this->idsOnPage($response));
    }

    public function test_active_filters_have_no_group_or_category_chips(): void
    {
        $tratores = Category::factory()->create(['type' => 'Tratores']);

        $response = $this->get(route('catalog.index', ['group' => 'maquinas', 'category_id' => $tratores->id, 'min_price' => 10]));

        // O grupo e a subcategoria já se veem nas abas; só fica a etiqueta do preço
        $labels = collect($response->viewData('activeFilters'))->pluck('label')->all();
        $this->assertSame(['desde 10,00 €/dia'], $labels);
    }

    public function test_show_page_without_dates_says_busy_until_when_rented_today(): void
    {
        $machine = Machine::factory()->create();
        // Dois alugueres seguidos (31/12–03/01 e 04/01–06/01): só fica livre a 07/01
        Rental::factory()->for($machine)->status(RentalStatus::Ativo)->between('2026-12-31', '2027-01-03')->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-04', '2027-01-06')->create();

        $response = $this->get(route('catalog.show', $machine))->assertOk();

        // O badge não diz "Disponível" quando há um aluguer a decorrer hoje
        $response->assertSee('Ocupada até 06/01/2027')
            ->assertDontSee('>Disponível<', false)
            ->assertSeeText('Próxima data livre: 07/01/2027');
        $this->assertSame('2027-01-07', $response->viewData('nextFreeDate')->toDateString());
    }

    public function test_show_page_without_dates_shows_status_when_free_today(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();

        $this->get(route('catalog.show', $machine))
            ->assertOk()
            ->assertSee('>Disponível<', false)
            ->assertDontSee('Ocupada até')
            ->assertDontSee('Próxima data livre');
    }

    public function test_show_page_keeps_unavailable_badge(): void
    {
        $machine = Machine::factory()->status(MachineStatus::Indisponivel)->create();
        Rental::factory()->for($machine)->status(RentalStatus::Ativo)->between('2026-12-31', '2027-01-03')->create();

        $this->get(route('catalog.show', $machine))->assertOk()->assertSee('>Indisponível<', false)->assertDontSee('Ocupada até');
    }

    public function test_conflict_shows_first_free_date_and_link_to_other_machines(): void
    {
        $category = Category::factory()->accessory()->create();
        $machine = Machine::factory()->for(EquipmentModel::factory()->for($category))->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-12', '2027-01-20')->create();
        MaintenanceLog::factory()->for($machine)->create(['start_date' => '2027-01-22', 'end_date' => '2027-01-22']);

        // 3 dias a partir de 10/01: o dia 21/01 sozinho não chega, por isso a primeira data que serve é 23/01
        $response = $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-10', 'end_date' => '2027-01-12']))
            ->assertOk()
            ->assertSeeText('Primeira data livre: 23/01/2027')
            ->assertSee('Ver outras máquinas livres nestas datas');

        $link = route('catalog.index', ['start_date' => '2027-01-10', 'end_date' => '2027-01-12', 'category_id' => $category->id, 'group' => 'acessorios']);
        $response->assertSee(e($link), false);
    }

    public function test_conflict_message_for_a_single_day(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-17', '2027-01-17')->create();

        $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-15', 'end_date' => '2027-01-18']))
            ->assertSee('A máquina já está alugada no dia 17/01/2027.');
    }

    public function test_date_inputs_start_after_current_maintenance(): void
    {
        $machine = Machine::factory()->status(MachineStatus::Manutencao)->create();
        MaintenanceLog::factory()->for($machine)->create(['start_date' => '2026-12-30', 'end_date' => '2027-01-05']);

        $this->get(route('catalog.show', $machine))
            ->assertSee('min="2027-01-06"', false)
            ->assertDontSee('min="2027-01-01"', false);
    }

    public function test_show_page_hides_the_license_plate(): void
    {
        $machine = Machine::factory()->create(['license_plate' => 'ZZ-99-ZZ']);

        $this->get(route('catalog.show', $machine))->assertDontSee('Matrícula')->assertDontSee('ZZ-99-ZZ');
    }

    public function test_show_page_offers_to_clear_the_dates(): void
    {
        $machine = Machine::factory()->create();

        $this->get(route('catalog.show', $machine))->assertDontSee('Limpar datas');
        $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-10', 'end_date' => '2027-01-12']))
            ->assertSee('Limpar datas')
            ->assertSee('href="'.route('catalog.show', $machine).'"', false);
    }

    public function test_date_inputs_with_errors_are_marked_invalid(): void
    {
        $machine = Machine::factory()->create();
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['start_date' => 'Data inválida.']));

        $this->withSession(['errors' => $errors])
            ->get(route('catalog.show', $machine))
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_machines_in_maintenance_come_after_available_ones(): void
    {
        $unavailable = Machine::factory()->status(MachineStatus::Indisponivel)->create(['daily_price' => 5]);
        $maintenance = Machine::factory()->status(MachineStatus::Manutencao)->create(['daily_price' => 10]);
        $available = Machine::factory()->create(['daily_price' => 300]);

        $ids = $this->get(route('catalog.index'))->viewData('machines')->pluck('id')->all();
        $this->assertSame([$available->id, $maintenance->id, $unavailable->id], $ids);
    }

    public function test_active_filters_say_how_many_results_without_them(): void
    {
        $kubota = EquipmentModel::factory()->create(['brand' => 'Kubota']);
        Machine::factory()->for($kubota)->create(['daily_price' => 50]);
        Machine::factory()->for($kubota)->create(['daily_price' => 500]);
        Machine::factory()->for(EquipmentModel::factory()->create(['brand' => 'Fendt']))->create(['daily_price' => 40]);
        Machine::factory()->for(EquipmentModel::factory()->create(['brand' => 'Fendt']))->create(['daily_price' => 400]);

        $filters = collect($this->get(route('catalog.index', ['brand' => 'Kubota', 'max_price' => 100]))->viewData('activeFilters'))
            ->keyBy('label');

        // Sem a marca: as duas baratas; sem o preço máximo: as duas Kubota
        $this->assertSame(2, $filters['Kubota']['count']);
        $this->assertSame(2, $filters['até 100,00 €/dia']['count']);
    }

    public function test_show_page_has_a_calendar_with_busy_days_blocked(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();

        $html = $this->get(route('catalog.show', $machine))->assertOk()->getContent();

        // Só o mês atual, com os dias ocupados desativados e o motivo em texto
        $this->assertStringContainsString('Janeiro de 2027', $html);
        $this->assertStringNotContainsString('Fevereiro de 2027', $html);
        $this->assertMatchesRegularExpression('/data-date="2027-01-11"[^>]*disabled/', $html);
        $this->assertStringContainsString('11 de janeiro, ocupado', $html);
        $this->assertDoesNotMatchRegularExpression('/data-date="2027-01-13"[^>]*disabled/', $html);
        // Lista dos dias ocupados para o JavaScript (não deixa escolher um intervalo que os atravesse)
        $this->assertStringContainsString('2027-01-11', $html);
    }

    public function test_calendar_can_move_between_months_but_not_to_the_past(): void
    {
        $machine = Machine::factory()->create();

        $this->get(route('catalog.show', [$machine, 'mes' => '2027-03']))
            ->assertSee('Março de 2027')
            ->assertDontSee('Abril de 2027')
            ->assertDontSee('Janeiro de 2027');

        // Meses passados ou inválidos voltam ao mês atual
        $this->get(route('catalog.show', [$machine, 'mes' => '2026-05']))->assertSee('Janeiro de 2027');
        $this->get(route('catalog.show', [$machine, 'mes' => 'abc']))->assertOk()->assertSee('Janeiro de 2027');
    }

    public function test_calendar_marks_the_chosen_dates(): void
    {
        $machine = Machine::factory()->create();

        $html = $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-05', 'end_date' => '2027-01-07']))->getContent();

        $this->assertMatchesRegularExpression('/data-date="2027-01-06"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/data-date="2027-01-08"[^>]*aria-pressed="false"/', $html);
    }

    public function test_busy_periods_list_is_still_available_but_folded(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();

        // A lista continua lá (leitores de ecrã, sem JavaScript), dentro de um <details> fechado
        $this->get(route('catalog.show', $machine))
            ->assertSee('Ver as datas ocupadas em lista')
            ->assertSee('10/01/2027');
    }

    public function test_calendar_keeps_a_start_date_without_end_when_changing_month(): void
    {
        $machine = Machine::factory()->create();

        // Só o "De" (escolhido num mês, antes de passar para o seguinte)
        $html = $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-30']))->getContent();

        $this->assertMatchesRegularExpression('/data-date="2027-01-30"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/id="start_date"[^>]*value="2027-01-30"/', $html);
        // A seta do mês seguinte leva o "De" consigo
        $this->assertStringContainsString(e(route('catalog.show', [$machine, 'start_date' => '2027-01-30', 'mes' => '2027-02'])), $html);

        // No mês seguinte o "De" continua no campo, à espera do "Até"
        $this->get(route('catalog.show', [$machine, 'start_date' => '2027-01-30', 'mes' => '2027-02']))
            ->assertSee('Fevereiro de 2027')
            ->assertSee('value="2027-01-30"', false)
            ->assertSee('Início: 30/01/2027. Agora toque no último dia.');

        // Um "De" inválido ou no passado é ignorado
        $this->get(route('catalog.show', [$machine, 'start_date' => '2026-12-01']))
            ->assertDontSee('mes=2027-02&amp;start_date', false)
            ->assertOk();
    }

    public function test_breadcrumb_only_returns_to_the_catalog_list(): void
    {
        [$first, $second] = Machine::factory()->count(2)->create();

        // Vindo de outra página de detalhe, "Catálogo" leva à lista, não à máquina anterior
        $this->from(route('catalog.show', $first))
            ->get(route('catalog.show', $second))
            ->assertSee('<a href="'.e(route('catalog.index')).'">Catálogo</a>', false);

        // Vindo da lista com filtros, volta à mesma pesquisa
        $this->from(route('catalog.index', ['group' => 'maquinas']))
            ->get(route('catalog.show', $second))
            ->assertSee(e(route('catalog.index', ['group' => 'maquinas'])), false);
    }
}
