<?php

namespace App\Http\Controllers\Frontend;

use Exception;
use App\Models\Feature;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaginateRequest;
use App\Services\FeatureService;
use App\Http\Resources\FeatureResource;

class FeatureController extends Controller
{
    private FeatureService $featureService;

    public function __construct(FeatureService $featureService)
    {
        $this->featureService = $featureService;
    }

    public function index(PaginateRequest $request): \Illuminate\Http\Response | \Illuminate\Http\Resources\Json\AnonymousResourceCollection | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return FeatureResource::collection($this->featureService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(Feature $feature): \Illuminate\Foundation\Application|\Illuminate\Http\Response|FeatureResource|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            return new FeatureResource($this->featureService->show($feature));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
