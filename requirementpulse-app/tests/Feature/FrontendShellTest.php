<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendShellTest extends TestCase
{
    public function test_application_home_serves_the_requirementpulse_frontend_shell(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSeeText('RequirementPulse')
            ->assertSee('id="app"', false)
            ->assertSee('/file/assets/css/bootstrap.min.css')
            ->assertSee('/file/assets/css/app.min.css')
            ->assertSee('/file/assets/libs/bootstrap/js/bootstrap.bundle.min.js');

        $this->assertFileExists(public_path('file/assets/css/bootstrap.min.css'));
        $this->assertFileExists(public_path('file/assets/css/icons.min.css'));
        $this->assertFileExists(public_path('file/assets/css/app.min.css'));
        $this->assertFileExists(public_path('file/assets/fonts/materialdesignicons-webfont3e71.woff'));
        $this->assertFileExists(public_path('file/assets/libs/bootstrap/js/bootstrap.bundle.min.js'));

        if (! file_exists(public_path('build/manifest.json'))) {
            $response->assertSee('/css/app.css')->assertSee('/js/app.js');
            $this->assertFileExists(public_path('css/app.css'));
            $this->assertFileExists(public_path('js/app.js'));
            $this->assertFileExists(public_path('js/requirementpulse/api.js'));
        }
    }
}
