import assert from 'node:assert/strict';
import test from 'node:test';
import { distanceInMeters, findNearbyStops } from '../../resources/js/geo.js';

test('Haversine distance returns a realistic distance for one degree at the equator', () => {
    const distance = distanceInMeters(0, 0, 0, 1);
    assert.ok(distance > 111_000 && distance < 112_000);
});

test('nearby stops are radius-filtered and sorted nearest first without mutating source rows', () => {
    const stops = [
        { id: 'far', latitude: 0, longitude: 0.02 },
        { id: 'near', latitude: 0, longitude: 0.005 },
        { id: 'invalid', latitude: Number.NaN, longitude: 0 },
    ];

    const nearby = findNearbyStops(
        stops,
        { latitude: 0, longitude: 0 },
        1000,
    );

    assert.deepEqual(nearby.map((stop) => stop.id), ['near']);
    assert.ok(nearby[0].distance_meters > 500 && nearby[0].distance_meters < 600);
    assert.equal('distance_meters' in stops[1], false);
});
