<?php

namespace App\Modules\ProjectProgress\Http\Resources;

use App\Modules\ProjectProgress\Models\ProjectProgress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ProjectProgress
 */
class ProjectProgressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'percent' => $this->percent,
            'attachments' => $this->attachmentList(),
            'author' => $this->whenLoaded('author', fn () => $this->author?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<array{index: int, name: string, mime: string, url: string}>
     */
    private function attachmentList(): array
    {
        return array_map(fn (array $attachment, int $index) => [
            'index' => $index,
            'name' => $attachment['name'],
            'mime' => $attachment['mime'],
            'url' => url("/api/v1/project-progress/updates/{$this->id}/attachments/{$index}"),
        ], $this->attachments ?? [], array_keys($this->attachments ?? []));
    }
}
