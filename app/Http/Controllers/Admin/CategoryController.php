<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = array_filter($request->only(['q', 'type', 'status']), 'is_string');
        $search = mb_strtolower(trim($filters['q'] ?? ''));
        $type = $filters['type'] ?? '';
        $status = $filters['status'] ?? '';

        // Jumlah kategori sedikit, jadi cukup diambil sekali lalu disaring di PHP.
        $all = Category::withCount('reports')->orderBy('object_type')->orderBy('name')->get();

        $categories = $all
            ->when(isset(Category::TYPES[$type]), fn ($list) => $list->where('object_type', $type))
            ->when(in_array($status, ['aktif', 'nonaktif'], true), fn ($list) => $list->where('is_active', $status === 'aktif'))
            ->when($search !== '', fn ($list) => $list->filter(
                fn (Category $category) => str_contains(mb_strtolower($category->name.' '.$category->description), $search),
            ));

        return view('admin.categories.index', [
            'all' => $all,
            'categories' => $categories->values(),
            'filters' => $filters,
        ]);
    }

    public function store(Request $request)
    {
        Category::create($this->validated($request) + ['is_active' => true]);

        return back()->with('success', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validated($request, $category);

        // Jenis objek tidak boleh berubah jika sudah dipakai, agar laporan lama tetap benar.
        if ($data['object_type'] !== $category->object_type && $category->reports()->exists()) {
            return back()->withInput()->withErrors(['object_type' => 'Jenis tidak dapat diubah karena kategori sudah dipakai.']);
        }

        $category->update($data + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->reports()->exists()) {
            $category->update(['is_active' => false]);

            return back()->with('success', 'Kategori sudah dipakai laporan, jadi hanya dinonaktifkan.');
        }

        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')
                ->where('object_type', $request->string('object_type')->toString())
                ->ignore($category?->id)],
            'object_type' => ['required', Rule::in(array_keys(Category::TYPES))],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
    }
}