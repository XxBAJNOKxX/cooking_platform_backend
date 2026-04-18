<?php

namespace App\Http\Controllers;

use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Cache::remember('categories.index', 600, function () {
            return Category::orderBy('name')->get();
        });

        return CategoryResource::collection($categories);
    }
}
