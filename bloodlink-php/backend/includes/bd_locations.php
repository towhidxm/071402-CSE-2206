<?php
/**
 * Read the static Bangladesh district-to-police-station lookup used by the UI.
 * Keeping this data in a project JSON file avoids lookup-only database tables.
 */
function bd_location_data(): array
{
    static $locations = null;
    if ($locations !== null) {
        return $locations;
    }

    $path = dirname(__DIR__) . '/data/bangladesh-locations.json';
    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Could not read the Bangladesh location data file.');
    }

    try {
        $locations = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException('The Bangladesh location data file contains invalid JSON.', 0, $error);
    }

    if (!is_array($locations) || $locations === []) {
        throw new RuntimeException('The Bangladesh location data file is empty or invalid.');
    }

    foreach ($locations as $district => $stations) {
        if (!is_string($district) || $district === '' || !is_array($stations)) {
            throw new RuntimeException('The Bangladesh location data file has an invalid district entry.');
        }
        foreach ($stations as $station) {
            if (!is_string($station) || $station === '') {
                throw new RuntimeException('The Bangladesh location data file has an invalid police station entry.');
            }
        }
    }

    return $locations;
}
