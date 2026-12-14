<?php

namespace Tests\Feature;

use App\Services\VotingPeriodService;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(VotingPeriodService::class)->shouldReceive('current')->andReturnNull();
    }

    public function test_home_renders_the_inertia_page(): void
    {
        $this->withoutVite()
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Home'));
    }

    public function test_home_returns_the_page_for_an_inertia_visit(): void
    {
        $url = route('home');
        $page = $this->withoutVite()->get($url)->viewData('page');

        $this->get($url, ['X-Inertia' => 'true', 'X-Inertia-Version' => $page['version']])
            ->assertOk()
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Home');
    }
}
