<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_guest_cannot_search_inventory(): void
    {
        Report::factory()->create(['title' => 'Private Inventory Item']);

        $this->get(route('admin.reports', ['keyword' => 'Private']))->assertRedirect(route('login'));
        $this->get(route('reports.index', ['keyword' => 'Private']))->assertRedirect(route('login'));
    }

    public function test_admin_search_by_keyword(): void
    {
        Report::factory()->create(['title' => 'Red Backpack Item', 'description' => 'Lost near library']);
        Report::factory()->create(['title' => 'Blue Phone Device', 'description' => 'Found in cafeteria']);

        $response = $this->actingAs($this->admin)->get(route('admin.reports', ['keyword' => 'Backpack']));
        $response->assertOk();
        $response->assertSee('Red Backpack Item');
        $response->assertDontSee('Blue Phone Device');
    }

    public function test_admin_search_by_category(): void
    {
        Report::factory()->create(['category' => 'electronics', 'title' => 'UniquePhoneDevice']);
        Report::factory()->create(['category' => 'clothing', 'title' => 'UniqueJacketApparel']);

        $response = $this->actingAs($this->admin)->get(route('admin.reports', ['category' => 'electronics']));
        $response->assertOk();
        $response->assertSee('UniquePhoneDevice');
        $response->assertDontSee('UniqueJacketApparel');
    }

    public function test_admin_search_by_type(): void
    {
        Report::factory()->lost()->create(['title' => 'Lost Item Title']);
        Report::factory()->found()->create(['title' => 'Found Item Title']);

        $response = $this->actingAs($this->admin)->get(route('admin.reports', ['type' => 'lost']));
        $response->assertOk();
        $response->assertSee('Lost Item Title');
        $response->assertDontSee('Found Item Title');
    }

    public function test_admin_search_by_date_range(): void
    {
        Report::factory()->create(['title' => 'January Item Unique', 'date_occurred' => '2024-01-15']);
        Report::factory()->create(['title' => 'March Item Unique', 'date_occurred' => '2024-03-15']);

        $response = $this->actingAs($this->admin)->get(route('admin.reports', [
            'date_from' => '2024-01-01',
            'date_to' => '2024-01-31',
        ]));

        $response->assertOk();
        $response->assertSee('January Item Unique');
        $response->assertDontSee('March Item Unique');
    }

    public function test_admin_search_by_location(): void
    {
        Report::factory()->create(['title' => 'Library Item Unique', 'location' => 'Library Building']);
        Report::factory()->create(['title' => 'Gym Item Unique', 'location' => 'Gymnasium']);

        $response = $this->actingAs($this->admin)->get(route('admin.reports', ['location' => 'Library']));
        $response->assertOk();
        $response->assertSee('Library Item Unique');
        $response->assertDontSee('Gym Item Unique');
    }

    public function test_admin_combined_filters(): void
    {
        Report::factory()->lost()->create([
            'title' => 'TargetReportAlpha',
            'category' => 'electronics',
            'location' => 'Library',
        ]);
        Report::factory()->lost()->create([
            'title' => 'OtherReportBeta',
            'category' => 'clothing',
            'location' => 'Library',
        ]);
        Report::factory()->found()->create([
            'title' => 'FoundReportGamma',
            'category' => 'electronics',
            'location' => 'Library',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports', [
            'type' => 'lost',
            'category' => 'electronics',
            'location' => 'Library',
        ]));

        $response->assertOk();
        $response->assertSee('TargetReportAlpha');
        $response->assertDontSee('OtherReportBeta');
        $response->assertDontSee('FoundReportGamma');
    }

    public function test_admin_pagination_works(): void
    {
        Report::factory()->count(30)->create();

        $this->actingAs($this->admin)->get(route('admin.reports'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.reports', ['page' => 2]))->assertOk();
    }
}
