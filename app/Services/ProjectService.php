<?php

namespace App\Services;

use App\DTOs\ProjectData;
use App\Models\Project;
use App\Repositories\ProjectRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    public function __construct(private readonly ProjectRepository $projects) {}

    public function create(ProjectData $data, UploadedFile|string|null $cover = null, array $gallery = [], UploadedFile|string|null $og = null): Project
    {
        return DB::transaction(function () use ($data, $cover, $gallery, $og): Project {
            $project = $this->projects->create($data->toArray());
            $this->syncMedia($project, $cover, $gallery, $og);

            return $project;
        });
    }

    public function update(Project $project, ProjectData $data, UploadedFile|string|null $cover = null, array $gallery = [], UploadedFile|string|null $og = null): Project
    {
        return DB::transaction(function () use ($project, $data, $cover, $gallery, $og): Project {
            $project = $this->projects->update($project, $data->toArray());
            $this->syncMedia($project, $cover, $gallery, $og);

            return $project;
        });
    }

    public function delete(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $project->clearMediaCollection('cover');
            $project->clearMediaCollection('gallery');
            $project->clearMediaCollection('og_image');
            $this->projects->delete($project);
        });
    }

    private function syncMedia(Project $project, UploadedFile|string|null $cover, array $gallery, UploadedFile|string|null $og): void
    {
        if ($cover) {
            $project->addMedia($cover)->toMediaCollection('cover');
        }

        if ($og) {
            $project->addMedia($og)->toMediaCollection('og_image');
        }

        if ($gallery !== []) {
            $project->clearMediaCollection('gallery');

            foreach ($gallery as $file) {
                $project->addMedia($file)->toMediaCollection('gallery');
            }
        }
    }
}
