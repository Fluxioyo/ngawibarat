const EARTH_RADIUS_METERS = 6_371_000;

export function distanceInMeters(latitude1, longitude1, latitude2, longitude2) {
    const toRadians = (degrees) => degrees * Math.PI / 180;
    const latitudeDelta = toRadians(latitude2 - latitude1);
    const longitudeDelta = toRadians(longitude2 - longitude1);
    const firstLatitude = toRadians(latitude1);
    const secondLatitude = toRadians(latitude2);
    const haversine = Math.sin(latitudeDelta / 2) ** 2
        + Math.cos(firstLatitude) * Math.cos(secondLatitude)
        * Math.sin(longitudeDelta / 2) ** 2;

    return 2 * EARTH_RADIUS_METERS * Math.atan2(
        Math.sqrt(Math.min(1, haversine)),
        Math.sqrt(Math.max(0, 1 - haversine)),
    );
}

export function findNearbyStops(stops, location, radiusMeters) {
    return stops
        .filter((stop) => Number.isFinite(stop.latitude) && Number.isFinite(stop.longitude))
        .map((stop) => ({
            ...stop,
            distance_meters: distanceInMeters(
                location.latitude,
                location.longitude,
                stop.latitude,
                stop.longitude,
            ),
        }))
        .filter((stop) => stop.distance_meters <= radiusMeters)
        .sort((left, right) => left.distance_meters - right.distance_meters);
}
