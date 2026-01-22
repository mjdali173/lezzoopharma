<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Models\Feature;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaginateRequest;
use App\Services\FeatureService;
use App\Http\Resources\FeatureResource;
use App\Http\Requests\FeatureRequest;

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

    public function store(FeatureRequest $request): \Illuminate\Http\Response | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $this->featureService->store($request);
            return response(['status' => true, 'message' => trans('all.message.store')], 201);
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

    public function update(FeatureRequest $request, Feature $feature): \Illuminate\Http\Response | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $this->featureService->update($request, $feature);
            return response(['status' => true, 'message' => trans('all.message.update')], 200);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(Feature $feature): \Illuminate\Http\Response | \Illuminate\Contracts\Foundation\Application | \Illuminate\Contracts\Routing\ResponseFactory
    {
        try {
            $this->featureService->destroy($feature);
            return response(['status' => true, 'message' => trans('all.message.delete')], 200);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
