<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SpecialtyRequest;
use App\Http\Resources\SpecialtyResource;
use App\Models\Specialty;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class SpecialtyController extends Controller
{
    use ApiResponse;

    //All specialties.
    public function index(Request $request)
    {
        $query = Specialty::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->input('search').'%');
        }

        $specialties = $query->orderBy('name')->paginate($this->perPage($request));

        return $this->paginated(
            $specialties,
            SpecialtyResource::collection($specialties->getCollection())->resolve(),
            'Specialties list.'
        );
    }

    public function store(SpecialtyRequest $request)
    {
        $specialty = Specialty::create([
            'name' => $request->input('name'),
            'description' => $request->input('description'),
        ]);

        return $this->success((new SpecialtyResource($specialty))->resolve(), 'Specialty created successfully.', 201);
    }

    public function update(SpecialtyRequest $request, Specialty $specialty)
    {
        $specialty->update([
            'name' => $request->input('name'),
            'description' => $request->input('description'),
        ]);

        return $this->success((new SpecialtyResource($specialty))->resolve(), 'Specialty updated successfully.');
    }

    public function destroy(Specialty $specialty)
    {
        // Deleting a specialty used by doctors or appointments would damage the data.
        if ($specialty->doctors()->exists() || $specialty->appointments()->exists()) {
            return $this->error('The specialty is linked to doctors or appointments and cannot be deleted.', 409);
        }

        $specialty->delete();

        return $this->success(null, 'Specialty deleted successfully.');
    }
}
