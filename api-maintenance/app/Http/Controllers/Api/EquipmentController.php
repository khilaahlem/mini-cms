<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EquipmentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $equipment = Equipment::query()
            ->withCount('interventions')
            ->orderBy('name')
            ->get();

        return EquipmentResource::collection($equipment);
    }

    public function show(Equipment $equipment): EquipmentResource
    {
        $equipment->loadCount('interventions');

        return new EquipmentResource($equipment);
    }
}
