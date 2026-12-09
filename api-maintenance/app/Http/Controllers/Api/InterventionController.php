<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexInterventionRequest;
use App\Http\Requests\StoreInterventionRequest;
use App\Http\Requests\UpdateInterventionRequest;
use App\Http\Resources\InterventionResource;
use App\Models\Intervention;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

class InterventionController extends Controller
{
    public function index(IndexInterventionRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) ($request->validated('per_page') ?? 10);

        $interventions = Intervention::query()
            ->with(['user', 'equipment', 'tags'])
            ->when(
                $request->validated('equipment'),
                fn (Builder $query, string $slug) => $query->whereHas(
                    'equipment',
                    fn (Builder $q) => $q->where('slug', $slug)
                )
            )
            ->latest('reported_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return InterventionResource::collection($interventions);
    }

    public function store(StoreInterventionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = $request->user()->id;
        $validated['is_urgent'] = $request->boolean('is_urgent');

        $intervention = Intervention::create(Arr::except($validated, ['tags']));
        $intervention->tags()->sync($validated['tags'] ?? []);
        $intervention->load(['user', 'equipment', 'tags']);

        return (new InterventionResource($intervention))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Intervention $intervention): InterventionResource
    {
        $intervention->load(['user', 'equipment', 'tags']);

        return new InterventionResource($intervention);
    }

    public function update(UpdateInterventionRequest $request, Intervention $intervention): InterventionResource
    {
        $validated = $request->validated();

        if ($request->has('is_urgent')) {
            $validated['is_urgent'] = $request->boolean('is_urgent');
        }

        $intervention->update(Arr::except($validated, ['tags']));

        if (array_key_exists('tags', $validated)) {
            $intervention->tags()->sync($validated['tags'] ?? []);
        }

        $intervention->load(['user', 'equipment', 'tags']);

        return new InterventionResource($intervention);
    }

    public function destroy(Intervention $intervention): Response
    {
        Gate::authorize('delete', $intervention);

        $intervention->delete();

        return response()->noContent();
    }
}
