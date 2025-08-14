<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Customer\ServiceCategoryResource;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;

class ServiceCategoryController extends Controller
{
    /**
     * Display a listing of all service categories.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $serviceCategories = ServiceCategory::all();

        return ServiceCategoryResource::collection($serviceCategories);
    }
}


