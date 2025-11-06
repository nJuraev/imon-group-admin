<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Services;

use App\Domain\Integration\Video\DTOs\MarzipanoHotspotDTO;
use App\Domain\Integration\Video\DTOs\MarzipanoSceneDTO;
use App\Domain\Integration\Video\Exceptions\InvalidMarzipanoTourException;
use Illuminate\Support\Facades\Log;

/**
 * Service for parsing Marzipano tour data from data.js
 * Converts Marzipano JSON format to our DTO structures
 */
final class MarzipanoParserService
{
    /**
     * Parse data.js file and extract tour scenes with hotspots
     *
     * @return array<MarzipanoSceneDTO>
     * @throws InvalidMarzipanoTourException
     */
    public function parseDataJs(string $filePath): array
    {
        if (! file_exists($filePath)) {
            throw InvalidMarzipanoTourException::missingDataJs();
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw InvalidMarzipanoTourException::missingDataJs();
        }

        // Extract APP_DATA variable from JavaScript
        $appData = $this->extractAppData($content);

        // Validate structure
        $this->validateStructure($appData);

        // Parse scenes
        $scenes = array_map(
            fn (array $sceneData) => MarzipanoSceneDTO::fromArray($sceneData),
            $appData['scenes'] ?? []
        );

        // Validate hotspots
        foreach ($scenes as $scene) {
            $this->validateHotspots($scene);
        }

        // Validate scene references in hotspots
        $sceneIds = array_map(fn (MarzipanoSceneDTO $s) => $s->id, $scenes);
        $this->validateSceneReferences($scenes, $sceneIds);

        return $scenes;
    }

    /**
     * Extract APP_DATA object from JavaScript content
     *
     * @throws InvalidMarzipanoTourException
     */
    private function extractAppData(string $content): array
    {
        // Match: var APP_DATA = {...};
        $pattern = '/var\s+APP_DATA\s*=\s*({.*?});/s';

        if (! preg_match($pattern, $content, $matches)) {
            throw InvalidMarzipanoTourException::invalidDataJsFormat();
        }

        $jsonContent = $matches[1];

        // Try to decode as JSON
        $decoded = json_decode($jsonContent, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw InvalidMarzipanoTourException::invalidDataJsFormat();
        }

        return $decoded;
    }

    /**
     * Validate basic tour structure
     *
     * @throws InvalidMarzipanoTourException
     */
    private function validateStructure(array $appData): void
    {
        if (empty($appData['scenes'])) {
            throw InvalidMarzipanoTourException::missingScenes();
        }

        foreach ($appData['scenes'] as $scene) {
            if (! isset($scene['id'], $scene['name'], $scene['levels'])) {
                $sceneId = $scene['id'] ?? 'unknown';
                throw InvalidMarzipanoTourException::invalidSceneStructure((string) $sceneId);
            }
        }
    }

    /**
     * Validate hotspot data for a scene
     *
     * @throws InvalidMarzipanoTourException
     */
    private function validateHotspots(MarzipanoSceneDTO $scene): void
    {
        // Validate link hotspots (navigation)
        foreach ($scene->linkHotspots as $hotspot) {
            if (! isset($hotspot['yaw'], $hotspot['pitch'])) {
                throw InvalidMarzipanoTourException::invalidHotspotCoordinates($scene->id);
            }

            if (! is_numeric($hotspot['yaw']) || ! is_numeric($hotspot['pitch'])) {
                throw InvalidMarzipanoTourException::invalidHotspotCoordinates($scene->id);
            }
        }

        // Validate info hotspots
        foreach ($scene->infoHotspots as $hotspot) {
            if (! isset($hotspot['yaw'], $hotspot['pitch'])) {
                throw InvalidMarzipanoTourException::invalidHotspotCoordinates($scene->id);
            }

            if (! is_numeric($hotspot['yaw']) || ! is_numeric($hotspot['pitch'])) {
                throw InvalidMarzipanoTourException::invalidHotspotCoordinates($scene->id);
            }
        }
    }

    /**
     * Validate that all referenced scenes exist
     *
     * @param array<MarzipanoSceneDTO> $scenes
     * @param array<string> $sceneIds
     *
     * @throws InvalidMarzipanoTourException
     */
    private function validateSceneReferences(array $scenes, array $sceneIds): void
    {
        foreach ($scenes as $scene) {
            // Check link hotspots reference valid scenes
            foreach ($scene->linkHotspots as $hotspot) {
                $targetId = $hotspot['target'] ?? null;

                if ($targetId && ! in_array($targetId, $sceneIds, true)) {
                    throw InvalidMarzipanoTourException::orphanedHotspot($scene->id, (string) $targetId);
                }
            }
        }
    }

    /**
     * Get tour metadata from APP_DATA
     */
    public function getTourMetadata(array $appData): array
    {
        return [
            'name' => $appData['name'] ?? 'Untitled Tour',
            'settings' => $appData['settings'] ?? [],
        ];
    }

    /**
     * Convert hotspots for a scene to our DTO format
     *
     * @return array<MarzipanoHotspotDTO>
     */
    public function parseSceneHotspots(MarzipanoSceneDTO $scene): array
    {
        $hotspots = [];

        // Parse navigation hotspots (linkHotspots)
        foreach ($scene->linkHotspots as $linkHotspot) {
            $hotspots[] = MarzipanoHotspotDTO::fromLinkHotspot($linkHotspot);
        }

        // Parse info hotspots (infoHotspots)
        foreach ($scene->infoHotspots as $infoHotspot) {
            $hotspots[] = MarzipanoHotspotDTO::fromInfoHotspot($infoHotspot);
        }

        return $hotspots;
    }
}


