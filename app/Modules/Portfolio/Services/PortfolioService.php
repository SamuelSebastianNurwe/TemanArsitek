<?php

namespace App\Modules\Portfolio\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Portfolio\Enums\PortfolioStatus;
use App\Modules\Portfolio\Models\Portfolio;
use App\Modules\Portfolio\Support\PortfolioImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PortfolioService
{
    public function __construct(private readonly PortfolioImageStorage $imageStorage) {}

    /**
     * @param  array{title: string, description: string, building_type: string, year: int, location: string}  $data
     * @param  list<UploadedFile>  $images
     * @param  array<int, ?string>  $captions  caption untuk $images[$i]
     */
    public function create(ArchitectProfile $owner, array $data, array $images, array $captions = []): Portfolio
    {
        $this->ensureImageCount(count($images));
        $paths = $this->storeMany($images);

        try {
            return DB::transaction(function () use ($owner, $data, $paths, $captions) {
                $portfolio = new Portfolio($data);
                $portfolio->forceFill(['architect_id' => $owner->id, 'submitted_at' => now()])->save();
                $this->attachImages($portfolio, $paths, $captions, 0);

                return $portfolio->load('images');
            });
        } catch (Throwable $e) {
            $this->imageStorage->deleteMany($paths);
            throw $e;
        }
    }

    /**
     * Ubah portofolio; status kembali ke pending dan hasil tinjauan dihapus.
     *
     * @param  array{title: string, description: string, building_type: string, year: int, location: string}  $data
     * @param  list<UploadedFile>  $newImages
     * @param  array<int, ?string>  $captions  caption untuk $newImages[$i]
     * @param  list<int>  $removeImageIds  ID bukan milik portofolio ini diabaikan
     *
     * @throws ValidationException jumlah foto akhir kurang dari 1 atau melebihi batas
     */
    public function update(Portfolio $portfolio, array $data, array $newImages = [], array $captions = [], array $removeImageIds = []): Portfolio
    {
        $removed = $portfolio->images()->whereIn('id', $removeImageIds)->get();
        $this->ensureImageCount($portfolio->images()->count() - $removed->count() + count($newImages));

        $nextOrder = ((int) $portfolio->images()->max('sort_order')) + 1;
        $paths = $this->storeMany($newImages);

        try {
            DB::transaction(function () use ($portfolio, $data, $removed, $paths, $captions, $nextOrder) {
                $portfolio->fill($data)->forceFill([
                    'status' => PortfolioStatus::Pending,
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                    'reviewed_by' => null,
                    'submitted_at' => now(),
                ])->save();
                $portfolio->images()->whereIn('id', $removed->modelKeys())->delete();
                $this->attachImages($portfolio, $paths, $captions, $nextOrder);
            });
        } catch (Throwable $e) {
            $this->imageStorage->deleteMany($paths);
            $portfolio->refresh();
            throw $e;
        }

        $this->imageStorage->deleteMany($removed->pluck('image_url')->all());

        return $portfolio->refresh()->load('images');
    }

    public function delete(Portfolio $portfolio): void
    {
        $paths = $portfolio->images()->pluck('image_url')->all();

        DB::transaction(fn () => $portfolio->delete());

        $this->imageStorage->deleteMany($paths);
    }

    /**
     * @return LengthAwarePaginator<int, Portfolio>
     */
    public function paginateForOwner(ArchitectProfile $owner, ?PortfolioStatus $status): LengthAwarePaginator
    {
        return Portfolio::query()
            ->where('architect_id', $owner->id)
            ->when($status !== null, fn ($query) => $query->withStatus($status))
            ->with('coverImage')
            ->withCount('images')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * Jumlah portofolio per status (satu query GROUP BY) + "all", untuk tab filter.
     *
     * @return array<string, int>
     */
    public function countForOwner(ArchitectProfile $owner): array
    {
        $counts = Portfolio::query()
            ->where('architect_id', $owner->id)
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];
        foreach (PortfolioStatus::cases() as $case) {
            $result[$case->value] = (int) ($counts[$case->value] ?? 0);
        }
        $result['all'] = array_sum($result);

        return $result;
    }

    /**
     * @throws ValidationException
     */
    private function ensureImageCount(int $finalCount): void
    {
        $max = config('teman_arsitek.portfolio.max_images');

        if ($finalCount < 1) {
            throw ValidationException::withMessages(['images' => 'Portofolio harus memiliki minimal 1 foto.']);
        }

        if ($finalCount > $max) {
            throw ValidationException::withMessages(['images' => "Maksimal {$max} foto per portofolio."]);
        }
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<string>
     */
    private function storeMany(array $files): array
    {
        $paths = [];

        try {
            foreach ($files as $file) {
                $paths[] = $this->imageStorage->store($file);
            }
        } catch (Throwable $e) {
            $this->imageStorage->deleteMany($paths);
            throw $e;
        }

        return $paths;
    }

    /**
     * @param  list<string>  $paths
     * @param  array<int, ?string>  $captions
     */
    private function attachImages(Portfolio $portfolio, array $paths, array $captions, int $startOrder): void
    {
        foreach ($paths as $index => $path) {
            $image = $portfolio->images()->make(['caption' => $captions[$index] ?? null]);
            $image->forceFill(['image_url' => $path, 'sort_order' => $startOrder + $index])->save();
        }
    }
}
