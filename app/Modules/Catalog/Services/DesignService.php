<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Architect\Models\ArchitectProfile;
use App\Modules\Catalog\Enums\DesignStatus;
use App\Modules\Catalog\Models\Design;
use App\Modules\Catalog\Support\DesignImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class DesignService
{
    public function __construct(private readonly DesignImageStorage $imageStorage) {}

    /**
     * @param  array<string, mixed>  $data  10 kolom fillable + status (DesignStatus::architectChoices())
     * @param  list<UploadedFile>  $images
     * @param  array<int, ?string>  $captions  caption untuk $images[$i]
     *
     * @throws ValidationException jumlah foto kurang dari 1 atau melebihi batas
     */
    public function create(ArchitectProfile $owner, array $data, array $images, array $captions = []): Design
    {
        $this->ensureImageCount(count($images));
        $paths = $this->storeMany($images);
        $status = $data['status'] ?? DesignStatus::Draft;
        unset($data['status']);

        try {
            return DB::transaction(function () use ($owner, $data, $status, $paths, $captions) {
                $design = new Design($data);
                $design->forceFill([
                    'architect_id' => $owner->id,
                    'status' => $status,
                    'published_at' => $status === DesignStatus::Published ? now() : null,
                ])->save();
                $this->attachImages($design, $paths, $captions, 0);

                return $design->load('images');
            });
        } catch (Throwable $e) {
            $this->imageStorage->deleteMany($paths);
            throw $e;
        }
    }

    /**
     * Desain berstatus Hidden tetap Hidden (hanya admin yang mengubahnya).
     *
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $newImages
     * @param  array<int, ?string>  $captions  caption untuk $newImages[$i]
     * @param  list<int>  $removeImageIds  ID bukan milik desain ini diabaikan
     *
     * @throws ValidationException jumlah foto akhir kurang dari 1 atau melebihi batas
     */
    public function update(Design $design, array $data, array $newImages = [], array $captions = [], array $removeImageIds = []): Design
    {
        $removed = $design->images()->whereIn('id', $removeImageIds)->get();
        $this->ensureImageCount($design->images()->count() - $removed->count() + count($newImages));

        $nextOrder = ((int) $design->images()->max('sort_order')) + 1;
        $paths = $this->storeMany($newImages);
        $status = $this->resolveStatus($design, $data['status'] ?? null);
        unset($data['status']);

        try {
            DB::transaction(function () use ($design, $data, $status, $removed, $paths, $captions, $nextOrder) {
                $wasPublished = $design->published_at !== null;
                $design->fill($data)->forceFill(['status' => $status]);
                if ($status === DesignStatus::Published && ! $wasPublished) {
                    $design->published_at = now();
                }
                $design->save();
                $design->images()->whereIn('id', $removed->modelKeys())->delete();
                $this->attachImages($design, $paths, $captions, $nextOrder);
            });
        } catch (Throwable $e) {
            $this->imageStorage->deleteMany($paths);
            $design->refresh();
            throw $e;
        }

        $this->imageStorage->deleteMany($removed->pluck('image_url')->all());

        return $design->refresh()->load('images');
    }

    public function delete(Design $design): void
    {
        $paths = $design->images()->pluck('image_url')->all();

        DB::transaction(fn () => $design->delete());

        $this->imageStorage->deleteMany($paths);
    }

    /**
     * @return LengthAwarePaginator<int, Design>
     */
    public function paginateForOwner(ArchitectProfile $owner, ?DesignStatus $status): LengthAwarePaginator
    {
        return Design::query()
            ->where('architect_id', $owner->id)
            ->when($status !== null, fn ($query) => $query->withStatus($status))
            ->with(['category', 'coverImage'])
            ->withCount('images')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(config('teman_arsitek.pagination.per_page'))
            ->withQueryString();
    }

    /**
     * Jumlah desain per status (satu query GROUP BY) + "all", untuk tab filter.
     *
     * @return array<string, int>
     */
    public function countForOwner(ArchitectProfile $owner): array
    {
        $counts = Design::query()
            ->where('architect_id', $owner->id)
            ->toBase()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];
        foreach (DesignStatus::cases() as $case) {
            $result[$case->value] = (int) ($counts[$case->value] ?? 0);
        }
        $result['all'] = array_sum($result);

        return $result;
    }

    private function resolveStatus(Design $design, ?DesignStatus $requested): DesignStatus
    {
        if ($design->status === DesignStatus::Hidden) {
            return DesignStatus::Hidden;
        }

        return $requested ?? $design->status;
    }

    /**
     * @throws ValidationException
     */
    private function ensureImageCount(int $finalCount): void
    {
        $max = config('teman_arsitek.catalog.max_design_images');

        if ($finalCount < 1) {
            throw ValidationException::withMessages(['images' => 'Desain harus memiliki minimal 1 foto.']);
        }

        if ($finalCount > $max) {
            throw ValidationException::withMessages(['images' => "Maksimal {$max} foto per desain."]);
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
    private function attachImages(Design $design, array $paths, array $captions, int $startOrder): void
    {
        foreach ($paths as $index => $path) {
            $image = $design->images()->make(['caption' => $captions[$index] ?? null]);
            $image->forceFill(['image_url' => $path, 'sort_order' => $startOrder + $index])->save();
        }
    }
}
