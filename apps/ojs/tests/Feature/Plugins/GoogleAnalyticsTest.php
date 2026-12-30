<?php

namespace Tests\Feature\Plugins;

use Pkp\Core\Enums\Role;
use Tests\Feature\Site\PageTestCase;

/** Its settings. What readers see is tried in packages/plugins/google-analytics/tests, for every application. */
final class GoogleAnalyticsTest extends PageTestCase
{
    public function test_an_id_cannot_be_code(): void
    {
        $this->enablePlugin('google-analytics', $this->journal);
        $url = '/api/v2/journals/physics/plugins/google-analytics/settings';
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal));

        $this->patchJson($url, ['googleAnalyticsSiteId' => "G-1');alert(1)//"])->assertUnprocessable();
        $this->patchJson($url, ['googleAnalyticsSiteId' => 'G-ABC123', 'consent' => 'none'])->assertOk();
        $this->patchJson($url, ['consent' => 'sometimes'])->assertUnprocessable();
    }
}
