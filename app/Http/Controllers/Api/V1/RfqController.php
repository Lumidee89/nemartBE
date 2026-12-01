<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\SubmitRfq;
use App\Http\Controllers\Controller;
use App\Http\Resources\RfqResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RfqController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return RfqResource::collection($request->user()->rfqs()->with('items')->latest()->paginate(20));
    }

    public function store(Request $request, SubmitRfq $submit): JsonResponse
    {
        $rfq = $submit($request->validate(SubmitRfq::rules()), $request->user());

        return (new RfqResource($rfq->load('items')))->response()->setStatusCode(201);
    }
}
