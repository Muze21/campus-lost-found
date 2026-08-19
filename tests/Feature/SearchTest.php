<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_by_keyword(): void
    {
        Report::factory()->create(['title' => 'Red Backpack Item', 'description' => 'Lost near library']);
        Report::factory()->create(['title' => 'Blue Phone Device', 'description' => 'Found in cafeteria']);

        $response = $this->get(route('reports.index', ['keyword' => 'Backpack']));
        $response->assertOk();
        $response->assertSee('Red Backpack Item');
        $response->assertDontSee('Blue Phone Device');
    }

    public function test_search_by_category(): void
    {
        Report::factory()->create(['category' => 'electronics', 'title' => 'UniquePhoneDevice']);
        Report::factory()->create(['category' => 'clothing', 'title' => 'UniqueJacketApparel']);

        $response = $this->get(route('reports.index', ['category' => 'electronics']));
        $response->assertOk();
        $response->assertSee('UniquePhoneDevice');
        $response->assertDontSee('UniqueJacketApparel');
    }

    public function test_search_by_type(): void
    {
        Report::factory()->lost()->create(['title' => 'Lost Item Title']);
        Report::factory()->found()->create(['title' => 'Found Item Title']);

        $response = $this->get(route('reports.index', ['type' => 'lost']));
        $response->assertOk();
        $response->assertSee('Lost Item Title');
        $response->assertDontSee('Found Item Title');
    }

    public function test_search_by_date_range(): void
    {
        Report::factory()->create(['title' => 'January Item Unique', 'date_occurred' => '2024-01-15']);
        Report::factory()->create(['title' => 'March Item Unique', 'date_occurred' => '2024-03-15']);

        $response = $this->get(route('reports.index', [
            'date_from' => '2024-01-01',
            'date_to' => '2024-01-31',
        ]));

        $response->assertOk();
        $response->assertSee('January Item Unique');
        $response->assertDontSee('March Item Unique');
    }

    public function test_search_by_location(): void
    {
        Report::factory()->create(['title' => 'Library Item Unique', 'location' => 'Library Building']);
        Report::factory()->create(['title' => 'Gym Item Unique', 'location' => 'Gymnasium']);

        $response = $this->get(route('reports.index', ['location' => 'Library']));
        $response->assertOk();
        $response->assertSee('Library Item Unique');
        $response->assertDontSee('Gym Item Unique');
    }

    public function test_combined_filters(): void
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

        $response = $this->get(route('reports.index', [
            'type' => 'lost',
            'category' => 'electronics',
            'location' => 'Library',
        ]));

        $response->assertOk();
        $response->assertSee('TargetReportAlpha');
        $response->assertDontSee('OtherReportBeta');
        $response->assertDontSee('FoundReportGamma');
    }

    public function test_pagination_works(): void
    {
        Report::factory()->count(25)->create();

        $response = $this->get(route('reports.index'));
        $response->assertOk();

        // Should only show 20 per page
        $response = $this->get(route('reports.index', ['page' => 2]));
        $response->assertOk();
    }

    public function test_empty_search_returns_all(): void
    {
        Report::factory()->count(5)->create();

        $response = $this->get(route('reports.index'));
        $response->assertOk();
    }

    public function test_search_excludes_expired_anonymous_reports(): void
    {
        Report::factory()->anonymous()->expired()->create(['title' => 'Expired One Unique']);
        Report::factory()->create(['title' => 'Active One Unique']);

        $response = $this->get(route('reports.index'));
        $response->assertOk();
        $response->assertDontSee('Expired One Unique');
        $response->assertSee('Active One Unique');
    }
}
