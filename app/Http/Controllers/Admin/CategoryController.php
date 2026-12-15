<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $categories = Category::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('admin/Categories/Index', [
            'categories' => $categories,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['name'] = trim($validated['name']);
        $normalizedName = mb_strtolower($validated['name']);
        $this->ensureNameIsAvailable($normalizedName);

        try {
            Category::create($validated);
        } catch (QueryException $exception) {
            $this->throwIfNormalizedNameConflict($exception);
            throw $exception;
        }

        return back()->with('success', 'Category created successfully.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['name'] = trim($validated['name']);
        $normalizedName = mb_strtolower($validated['name']);
        $this->ensureNameIsAvailable($normalizedName, $category);

        try {
            $category->update($validated);
        } catch (QueryException $exception) {
            $this->throwIfNormalizedNameConflict($exception);
            throw $exception;
        }

        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->hasBooks()) {
            return back()->withErrors([
                'delete' => 'Cannot delete a category that is assigned to existing books.',
            ]);
        }

        $category->delete();

        return back()->with('success', 'Category deleted successfully.');
    }

    private function ensureNameIsAvailable(string $normalizedName, ?Category $ignore = null): void
    {
        $duplicateExists = Category::query()
            ->where('normalized_name', $normalizedName)
            ->when($ignore, fn ($query) => $query->where('id', '<>', $ignore->id))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'name' => 'A category with this name already exists.',
            ]);
        }
    }

    private function throwIfNormalizedNameConflict(QueryException $exception): void
    {
        $message = mb_strtolower($exception->getMessage());
        $isNameConflict = str_contains($message, 'categories.normalized_name')
            || str_contains($message, 'categories_normalized_name_unique');

        if ($exception->getCode() === '23000' && $isNameConflict) {
            throw ValidationException::withMessages([
                'name' => 'A category with this name already exists.',
            ]);
        }
    }
}
