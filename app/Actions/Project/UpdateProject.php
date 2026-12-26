<?php

namespace App\Actions\Project;

use App\DTOs\ProjectData;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;

class UpdateProject
{
    public function __construct(private readonly ProjectService $service) {}

    public function handle(Project $project, ProjectData $data, UploadedFile|string|null $cover = null, array $gallery = [], UploadedFile|string|null $og = null): Project
    {
        return $this->service->update($project, $data, $cover, $gallery, $og);
    }
}
