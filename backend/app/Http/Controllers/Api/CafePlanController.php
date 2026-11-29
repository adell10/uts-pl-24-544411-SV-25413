<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CafePlanRequest;
use App\Http\Resources\CafePlanResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CafePlanController extends Controller
{
    /** GET /api/plans → rencana aktif milik sendiri, tanggal terdekat dulu (AC8) */
    public function index(Request $request): AnonymousResourceCollection
    {
        $plans = $request->user()->plans()
            ->active()
            ->with('cafe')
            ->orderBy('planned_on')
            ->get();

        return CafePlanResource::collection($plans);
    }

    /** POST /api/plans → 201 (AC1, AC5); 422 diurus CafePlanRequest */
    public function store(CafePlanRequest $request): JsonResponse
    {
        $plan = $request->user()->plans()->create($request->validated());

        return (new CafePlanResource($plan->load('cafe')))
            ->additional(['message' => 'Rencana mampir tersimpan.'])
            ->response()
            ->setStatusCode(201);
    }

    /** DELETE /api/plans/{id} → 200, 404 kalau tidak ada / milik orang lain (AC9) */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $request->user()->plans()->findOrFail($id)->delete();

        return response()->json(['message' => 'Rencana dihapus.']);
    }
}
