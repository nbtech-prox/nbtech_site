<?php

namespace App\Actions\Project;

use App\DTOs\ProjectData;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;

class CreateProject
{
    public function __construct(private readonly ProjectService $service) {}

    public function handle(ProjectData $data, UploadedFile|string|null $cover = null, array $gallery = [], UploadedFile|string|null $og = null): Project
    {
        return $this->service->create($data, $cover, $gallery, $og);
    }
}
