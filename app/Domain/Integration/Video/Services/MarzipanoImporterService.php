<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Services;

use App\Domain\Construction\Models\Project;
use App\Domain\Integration\Video\DTOs\MarzipanoSceneDTO;
use App\Domain\Integration\Video\Enums\HotspotType;
use App\Domain\Integration\Video\Enums\SceneType;
use App\Domain\Integration\Video\Exceptions\InvalidMarzipanoTourException;
use App\Domain\Integration\Video\Exceptions\MarzipanoImportException;
use App\Domain\Integration\Video\Models\TourHotspot;
use App\Domain\Integration\Video\Models\TourScene;
use App\Domain\Integration\Video\Models\VirtualTour;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Service for importing Marzipano tours from ZIP archives
 * Handles extraction, file organization, and database persistence
 */
final class MarzipanoImporterService
{
    public function __construct(
        private readonly MarzipanoParserService $parser,
    ) {
    }

    /**
     * Import Marzipano tour from ZIP file
     *
     * @throws MarzipanoImportException
     * @throws InvalidMarzipanoTourException
     */
    public function importFromZip(string $zipPath, int $projectId): VirtualTour
    {
        // Validate project exists
        $project = Project::find($projectId);
        if (! $project) {
            throw MarzipanoImportException::projectNotFound($projectId);
        }

        // Check if project already has a tour
        if ($project->virtualTours()->exists()) {
            throw MarzipanoImportException::tourAlreadyExists($projectId);
        }

        // Validate ZIP file
        if (! $this->isValidZipFile($zipPath)) {
            throw MarzipanoImportException::invalidZipFile();
        }

        $tempDir = null;
        $tourDir = null;

        try {
            // Extract ZIP to temporary directory
            $tempDir = $this->extractZip($zipPath);

            // Find and parse data.js
            $dataJsPath = $this->findDataJs($tempDir);
            
            // Get the directory containing data.js (in case it's nested)
            $sourceDir = dirname($dataJsPath);
            
            Log::info(__METHOD__ . ' - Found data.js', [
                'data_js_path' => $dataJsPath,
                'source_dir' => $sourceDir,
            ]);
            
            $scenes = $this->parser->parseDataJs($dataJsPath);

            if (empty($scenes)) {
                throw InvalidMarzipanoTourException::missingScenes();
            }

            // Get tour metadata
            $appDataContent = file_get_contents($dataJsPath);
            $pattern = '/var\s+APP_DATA\s*=\s*({.*?});/s';
            preg_match($pattern, $appDataContent, $matches);
            $appData = json_decode($matches[1] ?? '{}', true) ?: [];
            $tourMetadata = $this->parser->getTourMetadata($appData);

            // Generate tour ID
            $tourId = $this->generateTourId($tourMetadata['name']);
            $tourPath = "tours/{$projectId}/{$tourId}";

            // Create tour directory in storage
            $tourDir = storage_path($tourPath);
            if (! $this->createDirectory($tourDir)) {
                throw MarzipanoImportException::directoryCreationFailed($tourDir);
            }

            // Copy all files from temp to tour directory
            $this->copyDirectory($sourceDir, $tourDir);

            // Create tour record in database within transaction
            $tour = DB::transaction(function () use ($project, $tourId, $tourPath, $tourMetadata, $scenes, $tempDir) {
                return $this->createTourInDatabase(
                    $project,
                    $tourId,
                    $tourPath,
                    $tourMetadata,
                    $scenes,
                    $tempDir,
                );
            });

            // Clean up original ZIP
            if (file_exists($zipPath)) {
                @unlink($zipPath);
            }

            Log::info(__METHOD__ . ' - Marzipano tour imported successfully', [
                'project_id' => $project->id,
                'tour_id' => $tour->id,
                'scenes_count' => count($scenes),
                'tour_path' => $tourPath,
            ]);

            return $tour;
        } catch (\Exception $e) {
            // Clean up on failure
            if ($tourDir && is_dir($tourDir)) {
                $this->deleteDirectory($tourDir);
            }

            if ($e instanceof MarzipanoImportException || $e instanceof InvalidMarzipanoTourException) {
                throw $e;
            }

            Log::error(__METHOD__ . ' - Import failed', [
                'project_id' => $projectId,
                'error' => $e->getMessage(),
            ]);

            throw MarzipanoImportException::databaseOperationFailed($e->getMessage());
        } finally {
            // Clean up temporary directory
            if ($tempDir && is_dir($tempDir)) {
                $this->deleteDirectory($tempDir);
            }
        }
    }

    /**
     * Check if file is valid ZIP archive
     */
    private function isValidZipFile(string $zipPath): bool
    {
        if (! file_exists($zipPath) || ! is_file($zipPath)) {
            Log::warning(__METHOD__ . ' - File does not exist or is not a file', [
                'zip_path' => $zipPath,
                'exists' => file_exists($zipPath),
                'is_file' => is_file($zipPath),
            ]);
            return false;
        }

        $fileSize = filesize($zipPath);
        Log::info(__METHOD__ . ' - Checking ZIP file', [
            'zip_path' => $zipPath,
            'file_size' => $fileSize,
            'readable' => is_readable($zipPath),
        ]);

        $zip = new ZipArchive();
        $result = $zip->open($zipPath);
        
        Log::info(__METHOD__ . ' - ZIP open result', [
            'result' => $result,
            'is_valid' => $result === true,
            'zip_status' => $result === true ? 'valid' : $this->getZipErrorMessage($result),
        ]);
        
        $zip->close();

        return $result === true;
    }

    /**
     * Get human-readable ZIP error message
     */
    private function getZipErrorMessage(int $errorCode): string
    {
        $errors = [
            ZipArchive::ER_OK => 'No error',
            ZipArchive::ER_MULTIDISK => 'Multi-disk zip archives not supported',
            ZipArchive::ER_RENAME => 'Renaming temporary file failed',
            ZipArchive::ER_CLOSE => 'Closing zip archive failed',
            ZipArchive::ER_SEEK => 'Seek error',
            ZipArchive::ER_READ => 'Read error',
            ZipArchive::ER_WRITE => 'Write error',
            ZipArchive::ER_CRC => 'CRC error',
            ZipArchive::ER_ZIPCLOSED => 'Containing zip archive was closed',
            ZipArchive::ER_NOENT => 'No such file or directory',
            ZipArchive::ER_EXISTS => 'File already exists',
            ZipArchive::ER_OPEN => 'Can\'t open file',
            ZipArchive::ER_TMPOPEN => 'Failure to create temporary file',
            ZipArchive::ER_ZLIB => 'Zlib error',
            ZipArchive::ER_MEMORY => 'Memory allocation failure',
            ZipArchive::ER_CHANGED => 'Entry has been changed',
            ZipArchive::ER_COMPNOTSUPP => 'Compression method not supported',
            ZipArchive::ER_EOF => 'Premature EOF',
            ZipArchive::ER_INVAL => 'Invalid argument',
            ZipArchive::ER_NOZIP => 'Not a zip archive',
            ZipArchive::ER_INTERNAL => 'Internal error',
            ZipArchive::ER_INCONS => 'Zip archive is inconsistent',
            ZipArchive::ER_REMOVE => 'Can\'t remove file',
            ZipArchive::ER_DELETED => 'Entry has been deleted',
        ];

        return $errors[$errorCode] ?? "Unknown error ({$errorCode})";
    }

    /**
     * Extract ZIP archive to temporary directory
     *
     * @throws MarzipanoImportException
     */
    private function extractZip(string $zipPath): string
    {
        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'marzipano_' . Str::random(16);

        if (! mkdir($tempDir, 0755, true)) {
            throw MarzipanoImportException::directoryCreationFailed($tempDir);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw MarzipanoImportException::zipExtractionFailed('Failed to open archive');
        }

        if (! $zip->extractTo($tempDir)) {
            throw MarzipanoImportException::zipExtractionFailed('Failed to extract files');
        }

        $zip->close();

        return $tempDir;
    }

    /**
     * Find data.js file in extracted directory
     *
     * @throws InvalidMarzipanoTourException
     */
    private function findDataJs(string $directory): string
    {
        // Marzipano exports with app-files/ directory
        $dataJsPath = $directory . DIRECTORY_SEPARATOR . 'app-files' . DIRECTORY_SEPARATOR . 'data.js';

        if (! file_exists($dataJsPath)) {
            throw InvalidMarzipanoTourException::missingDataJs();
        }

        return $dataJsPath;
    }

    /**
     * Generate unique tour ID from name
     */
    private function generateTourId(string $tourName): string
    {
        $slug = Str::slug($tourName);
        return ! empty($slug) ? $slug : 'tour-' . Str::random(8);
    }

    /**
     * Create tour and scenes in database
     */
    private function createTourInDatabase(
        Project $project,
        string $tourId,
        string $tourPath,
        array $tourMetadata,
        array $scenes,
        string $tempDir,
    ): VirtualTour {
        $tour = VirtualTour::create([
            VirtualTour::FIELD_PROJECT_ID => $project->id,
            VirtualTour::FIELD_TOUR_NAME => $tourMetadata['name'] ?? 'Marzipano Tour',
            VirtualTour::FIELD_TOUR_PATH => $tourPath,
            VirtualTour::FIELD_TOUR_URL => '',
            VirtualTour::FIELD_TOUR_TYPE => 'apartment', // Default type
            VirtualTour::FIELD_IS_FEATURED => true,
        ]);

        // Create scenes and hotspots
        $sceneIdMap = []; // Map Marzipano scene IDs to our scene IDs

        foreach ($scenes as $index => $marzipanoScene) {
            $scene = TourScene::create([
                TourScene::FIELD_TOUR_ID => $tour->id,
                TourScene::FIELD_SCENE_NAME => $marzipanoScene->name,
                TourScene::FIELD_PANORAMA_IMAGE => $marzipanoScene->name,
                TourScene::FIELD_SCENE_ORDER => $index + 1,
                TourScene::FIELD_INITIAL_VIEW => json_encode($marzipanoScene->getInitialView()),
                TourScene::FIELD_SCENE_TYPE => SceneType::EXTERIOR,
                TourScene::FIELD_LEVEL_COUNT => $marzipanoScene->getLevelCount(),
                TourScene::FIELD_FACE_SIZE => $marzipanoScene->faceSize,
                TourScene::FIELD_TILE_SIZE => $marzipanoScene->getTileSize(),
            ]);

            $sceneIdMap[$marzipanoScene->id] = $scene->id;
        }

        // Create hotspots for each scene
        foreach ($scenes as $marzipanoScene) {
            $currentSceneId = $sceneIdMap[$marzipanoScene->id];

            // Parse hotspots using parser service
            $hotspots = $this->parser->parseSceneHotspots($marzipanoScene);

            foreach ($hotspots as $hotspotDTO) {
                $targetSceneId = null;

                // For navigation hotspots, map target scene ID
                if ($hotspotDTO->isNavigation() && $hotspotDTO->targetSceneId) {
                    $targetSceneId = $sceneIdMap[$hotspotDTO->targetSceneId] ?? null;
                }

                TourHotspot::create([
                    TourHotspot::FIELD_SCENE_ID => $currentSceneId,
                    TourHotspot::FIELD_HOTSPOT_TYPE => $hotspotDTO->isNavigation() ? HotspotType::NAVIGATION : HotspotType::INFO,
                    TourHotspot::FIELD_POSITION_X => $hotspotDTO->yaw,
                    TourHotspot::FIELD_POSITION_Y => $hotspotDTO->pitch,
                    TourHotspot::FIELD_TITLE => $hotspotDTO->title ?? '',
                    TourHotspot::FIELD_DESCRIPTION => $hotspotDTO->text,
                    TourHotspot::FIELD_TARGET_SCENE_ID => $targetSceneId,
                ]);
            }
        }

        return $tour;
    }

    /**
     * Create directory recursively
     */
    private function createDirectory(string $path): bool
    {
        if (is_dir($path)) {
            return true;
        }

        return @mkdir($path, 0755, true);
    }

    /**
     * Copy directory recursively
     *
     * @throws MarzipanoImportException
     */
    private function copyDirectory(string $source, string $destination): void
    {
        if (! is_dir($source)) {
            throw MarzipanoImportException::fileOperationFailed('copy', $source, 'Source not a directory');
        }

        if (! $this->createDirectory($destination)) {
            throw MarzipanoImportException::directoryCreationFailed($destination);
        }

        $files = scandir($source);
        if ($files === false) {
            throw MarzipanoImportException::fileOperationFailed('scandir', $source, 'Cannot read directory');
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $sourcePath = $source . DIRECTORY_SEPARATOR . $file;
            $destPath = $destination . DIRECTORY_SEPARATOR . $file;

            if (is_dir($sourcePath)) {
                $this->copyDirectory($sourcePath, $destPath);
            } else {
                if (! @copy($sourcePath, $destPath)) {
                    throw MarzipanoImportException::fileCopyFailed($sourcePath, $destPath);
                }
            }
        }
    }

    /**
     * Delete directory recursively
     */
    private function deleteDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $files = scandir($path);
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $filePath = $path . DIRECTORY_SEPARATOR . $file;

            if (is_dir($filePath)) {
                $this->deleteDirectory($filePath);
            } else {
                @unlink($filePath);
            }
        }

        @rmdir($path);
    }
}

