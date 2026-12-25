<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectImageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProjectCoverImageController extends Controller
{
    public function __invoke(
        Request $request,
        Project $project,
        ProjectImageService $projectImageService
    ): StreamedResponse {
        $this->authorize('view', $project);

        abort_unless($projectImageService->exists($project->cover_image_path), 404);

        $response = $projectImageService->response($project->cover_image_path);

        // 一覧に何枚も並ぶため、変わっていない画像は送り直さない。持ち主の確認は毎回行う。
        $response->isNotModified($request);

        return $response;
    }
}
