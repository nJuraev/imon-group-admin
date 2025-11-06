<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Integration\Video\Exceptions\InvalidMarzipanoTourException;
use App\Domain\Integration\Video\Exceptions\MarzipanoImportException;
use App\Domain\Integration\Video\Models\VirtualTour;
use App\Domain\Integration\Video\Services\MarzipanoImporterService;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportVirtualTourRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for managing project virtual tours
 */
final class ProjectTourController extends Controller
{
    public function __construct(
        private readonly MarzipanoImporterService $importer,
    ) {
    }

    /**
     * Import Marzipano tour from ZIP file
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(ImportVirtualTourRequest $request)
    {
        try {
            $projectId = (int) $request->input('project_id');
            $tourFile = $request->file('tour_file');

            if (! $tourFile || ! $tourFile->isValid()) {
                Log::warning(__METHOD__ . ' - Invalid file upload', [
                    'project_id' => $projectId,
                    'error' => 'File not valid',
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Файл загружен неправильно',
                ], Response::HTTP_BAD_REQUEST);
            }

            Log::info(__METHOD__ . ' - File received', [
                'project_id' => $projectId,
                'filename' => $tourFile->getClientOriginalName(),
                'size' => $tourFile->getSize(),
                'mime' => $tourFile->getMimeType(),
            ]);

            // Store file temporarily using Storage disk
            $tempPath = $tourFile->store('temp-tours', 'local');
            $fullPath = Storage::disk('local')->path($tempPath);

            Log::info(__METHOD__ . ' - File stored temporarily', [
                'temp_path' => $tempPath,
                'full_path' => $fullPath,
                'file_exists' => file_exists($fullPath),
                'file_size' => file_exists($fullPath) ? filesize($fullPath) : 0,
            ]);

            // Import tour
            $tour = $this->importer->importFromZip($fullPath, $projectId);

            Log::info(__METHOD__ . ' - Tour imported successfully', [
                'project_id' => $projectId,
                'tour_id' => $tour->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Тур успешно импортирован',
                'data' => [
                    'tour_id' => $tour->id,
                    'tour_name' => $tour->tour_name,
                    'scenes_count' => $tour->scenes()->count(),
                    'tour_path' => $tour->tour_path,
                ],
            ], Response::HTTP_CREATED);
        } catch (InvalidMarzipanoTourException $e) {
            Log::warning(__METHOD__ . ' - Invalid tour data', [
                'project_id' => $projectId ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode());
        } catch (MarzipanoImportException $e) {
            Log::error(__METHOD__ . ' - Import failed', [
                'project_id' => $projectId ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode());
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Unexpected error', [
                'project_id' => $projectId ?? null,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Произошла ошибка при импорте тура',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Get project's virtual tour
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $project_id)
    {
        try {
            $tour = VirtualTour::where('project_id', $project_id)->first();

            if (! $tour) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tour not found',
                ], Response::HTTP_NOT_FOUND);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $tour->id,
                    'tour_name' => $tour->tour_name,
                    'tour_path' => $tour->tour_path,
                    'scenes_count' => $tour->scenes()->count(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error fetching tour', [
                'project_id' => $project_id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error fetching tour',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}

