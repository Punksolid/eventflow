<?php

use App\Http\Controllers\Api\MockEnrichmentController;
use App\Http\Controllers\Api\WebhookIngestionController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/{source}', WebhookIngestionController::class);

Route::post('/enrichment/mock', MockEnrichmentController::class)
    ->middleware('throttle:100,1');
