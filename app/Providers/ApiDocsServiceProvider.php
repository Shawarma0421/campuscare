<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ApiDocsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Every endpoint uses a Sanctum Bearer token, so the "Try It" panel asks for one
        Scramble::configure()->withDocumentTransformers(function (OpenApi $openApi) {
            $openApi->secure(SecurityScheme::http('bearer'));
        });

        // The docs are public so the team and the lecturer can open them on the deployed site too
        Gate::define('viewApiDocs', fn ($user = null) => true);
    }
}
