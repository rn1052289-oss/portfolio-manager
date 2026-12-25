<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\Csv\TaskCsvExport;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectTaskCsvExportController extends Controller
{
    public function __invoke(
        Project $project,
        TaskCsvExport $csvExport
    ): StreamedResponse {
        $this->authorize(
            'view',
            $project
        );

        return $csvExport->download($project);
    }
}
