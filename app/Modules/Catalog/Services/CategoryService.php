<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Category;
use App\Modules\Shared\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    private const PER_PAGE = 15;

    /**
     * @param  array{name: string, description?: ?string}  $data
     */
    public function create(array $data): Category
    {
        $category = new Category($data);
        $category->slug = $this->uniqueSlug($data['name']);
        $category->save();

        return $category;
    }

    /**
     * @param  array{name: string, description?: ?string}  $data
     */
    public function update(Category $category, array $data): Category
    {
        $renamed = $data['name'] !== $category->name;
        $category->fill($data);

        if ($renamed) {
            $category->slug = $this->uniqueSlug($data['name'], $category);
        }
        $category->save();

        return $category;
    }

    /**
     * @throws ValidationException kategori masih dipakai desain
     */
    public function delete(Category $category): void
    {
        $usedBy = $category->designs()->count();

        if ($usedBy > 0) {
            throw ValidationException::withMessages([
                'category' => "Kategori \"{$category->name}\" masih dipakai oleh {$usedBy} desain dan tidak bisa dihapus.",
            ]);
        }

        $category->delete();
    }

    /**
     * @return LengthAwarePaginator<int, Category>
     */
    public function paginateForAdmin(?string $search): LengthAwarePaginator
    {
        $escape = LikePattern::ESCAPE_CHAR;

        return Category::query()
            ->withCount('designs')
            ->when(filled($search), fn (Builder $query) => $query
                ->whereRaw("name LIKE ? ESCAPE '{$escape}'", [LikePattern::contains($search)]))
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    private function uniqueSlug(string $name, ?Category $ignore = null): string
    {
        $base = Str::slug($name);
        $slug = $base;

        for ($suffix = 2; $this->slugTaken($slug, $ignore); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }

    private function slugTaken(string $slug, ?Category $ignore): bool
    {
        return Category::query()
            ->where('slug', $slug)
            ->when($ignore, fn (Builder $query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();
    }
}
