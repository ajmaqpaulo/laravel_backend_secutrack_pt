<?php

namespace App\Http\Controllers;

use App\Support\Metrics\Registry;
use Illuminate\Http\Response;
use Prometheus\RenderTextFormat;

class MetricsController
{
    public function __invoke(): Response
    {
        $renderer = new RenderTextFormat();
        $body = $renderer->render(Registry::registry()->getMetricFamilySamples());

        return response($body, 200, [
            'Content-Type' => RenderTextFormat::MIME_TYPE,
        ]);
    }
}
