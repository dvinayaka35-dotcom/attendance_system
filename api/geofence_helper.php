<?php
// api/geofence_helper.php

/**
 * Calculates the great-circle distance between two points, with
 * the Haversine formula.
 *
 * @param float $lat1 Latitude of point 1 (in decimal degrees)
 * @param float $lon1 Longitude of point 1 (in decimal degrees)
 * @param float $lat2 Latitude of point 2 (in decimal degrees)
 * @param float $lon2 Longitude of point 2 (in decimal degrees)
 * @return float Distance between points in meters
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000; // Radius of the earth in meters

    $latFrom = deg2rad($lat1);
    $lonFrom = deg2rad($lon1);
    $latTo = deg2rad($lat2);
    $lonTo = deg2rad($lon2);

    $latDelta = $latTo - $latFrom;
    $lonDelta = $lonTo - $lonFrom;

    $a = sin($latDelta / 2) * sin($latDelta / 2) +
         cos($latFrom) * cos($latTo) *
         sin($lonDelta / 2) * sin($lonDelta / 2);
         
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadius * $c;
}

/**
 * Checks if a coordinate is within a geofence.
 *
 * @param PDO $pdo Database connection
 * @param int $geofence_id ID of the geofence
 * @param float $user_lat User's latitude
 * @param float $user_lon User's longitude
 * @return array ['is_valid' => bool, 'distance' => float]
 */
function isWithinGeofence($pdo, $geofence_id, $user_lat, $user_lon) {
    $stmt = $pdo->prepare("SELECT latitude, longitude, radius_meters FROM geofences WHERE id = ?");
    $stmt->execute([$geofence_id]);
    $geofence = $stmt->fetch();

    if (!$geofence) {
        return ['is_valid' => false, 'distance' => -1];
    }

    $distance = calculateDistance($user_lat, $user_lon, $geofence['latitude'], $geofence['longitude']);
    
    return [
        'is_valid' => $distance <= $geofence['radius_meters'],
        'distance' => $distance,
        'radius' => $geofence['radius_meters']
    ];
}
?>
