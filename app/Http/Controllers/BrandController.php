<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Brand;
use App\Models\SystemLog;
use App\Helpers\ImageHelper;

class BrandController extends Controller
{
    public function index(Request $request)
    {
        $query = Brand::withCount('products')->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status === 'active');
        }

        $brands = $query->paginate(15)->withQueryString();
        return view('admin.brands.index', compact('brands'));
    }

    public function create()
    {
        return view('admin.brands.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'status' => 'nullable|boolean',
        ]);

        $validated['status'] = $request->has('status') ? $request->boolean('status') : true;

        if ($request->hasFile('logo')) {
            $validated['logo'] = 'uploads/brands/' . ImageHelper::compressAndSave($request->file('logo'), 'uploads/brands');
        }

        $brand = Brand::create($validated);

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created',
            'model_type' => 'Brand',
            'description' => "Created Brand: {$brand->name}"
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'brand' => $brand,
                'message' => __('Brand created successfully.')
            ]);
        }

        return redirect()->route('brands.index')->with('success', __('Brand created successfully.'));
    }

    public function edit(Brand $brand)
    {
        return view('admin.brands.edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpeg,jpg,png,webp,gif|max:5120',
            'status' => 'nullable|boolean',
        ]);

        $validated['status'] = $request->has('status') ? $request->boolean('status') : false;

        if ($request->hasFile('logo')) {
            if (!empty($brand->logo) && file_exists(public_path($brand->logo))) {
                @unlink(public_path($brand->logo));
            }
            $validated['logo'] = 'uploads/brands/' . ImageHelper::compressAndSave($request->file('logo'), 'uploads/brands');
        }

        $brand->update($validated);

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated',
            'model_type' => 'Brand',
            'description' => "Updated Brand: {$brand->name}"
        ]);

        return redirect()->route('brands.index')->with('success', __('Brand updated successfully.'));
    }

    public function destroy(Brand $brand)
    {
        $name = $brand->name;

        if (!empty($brand->logo) && file_exists(public_path($brand->logo))) {
            @unlink(public_path($brand->logo));
        }

        $brand->delete();

        SystemLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted',
            'model_type' => 'Brand',
            'description' => "Deleted Brand: {$name}"
        ]);

        return redirect()->route('brands.index')->with('success', __('Brand deleted successfully.'));
    }
}
