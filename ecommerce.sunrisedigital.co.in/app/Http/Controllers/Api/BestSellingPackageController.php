<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BestSellingPackageResource;
use App\Models\Service;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BestSellingPackageController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $packages = Service::bestSellers()
            ->with('category:id,name,slug')
            ->get();

        return BestSellingPackageResource::collection($packages);
    }
}
