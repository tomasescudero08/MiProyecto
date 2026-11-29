<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCategoryRequest;
use App\Http\Requests\Api\V1\UpdateCategoryRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use App\Models\Room;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function index()
    {
        return CategoryResource::collection(Category::orderBy('name')->paginate(15));
    }

    public function store(StoreCategoryRequest $request)
    {
        Gate::authorize('create', Category::class);

        $category = Category::create($request->validated());

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Category $category)
    {
        return new CategoryResource($category);
    }

    public function update(UpdateCategoryRequest $request, Category $category)
    {
        Gate::authorize('update', $category);

        $category->update($request->validated());

        return new CategoryResource($category);
    }

    public function destroy(Category $category)
    {

        Gate::authorize('delete', $category);
        // Las habitaciones se borran en cascada con su categoría (y con ellas sus reservas),
        // así que se bloquea el borrado si la categoría tiene habitaciones.
        if (Room::where('category_id', $category->id)->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una categoría que tiene habitaciones asociadas.',
            ], 409);
        }

        $category->delete();

        return response()->noContent();
    }
}