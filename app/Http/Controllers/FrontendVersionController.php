<?php

namespace App\Http\Controllers;

use App\Support\FrontendAssets;
use Illuminate\Http\JsonResponse;

class FrontendVersionController extends Controller
{
    public function __invoke(FrontendAssets $assets): JsonResponse
    {
        return response()->json(['version' => $assets->version()]);
    }
}
