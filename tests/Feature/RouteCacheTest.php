<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use TCG\Voyager\Models\DataType;
use Tests\TestCase;

class RouteCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_can_be_cached_with_admin_sections(): void
    {
        DataType::create([
            'name' => 'accommodation_pages', 'slug' => 'accommodation-pages',
            'display_name_singular' => 'a', 'display_name_plural' => 'a',
            'model_name' => 'App\\Models\\AccommodationPage',
        ]);
        Route::setRoutes(new RouteCollection);
        require base_path('routes/web.php');

        $compiled = Route::getRoutes()->toCompiledRouteCollection(app('router'), app());
        $route = $compiled->match(Request::create('/admin/accommodation-pages/1/content', 'PUT'));

        $this->assertSame('admin.accommodation-pages.update', $route->getName());
    }
}
