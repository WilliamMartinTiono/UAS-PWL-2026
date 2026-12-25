<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\EventLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();

        return view('master.categories', [
            'categories' => Category::query()->withCount('products')
                ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
                ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = Category::create($this->validated($request));
        EventLog::record('info', 'create', "Kategori {$category->name} ditambah");

        return back()->with('success', __('Data disimpan.'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));
        EventLog::record('info', 'update', "Kategori {$category->name} diubah");

        return back()->with('success', __('Data disimpan.'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();
        EventLog::record('warning', 'delete', "Kategori {$category->name} dihapus");

        return back()->with('success', __('Data dihapus.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('categories')->ignore($category)],
            'name' => ['required', 'string', 'max:255'],
        ]);
    }
}
