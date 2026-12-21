import csv
import math
from collections import Counter
from pathlib import Path


ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "data" / "raw" / "transjakarta.csv"
OUTPUT = ROOT / "data" / "reference"


def normalize(value):
    value = (value or "").strip()
    return "" if value.casefold() in {"nan", "none", "null"} else value


def normalize_number(value):
    value = normalize(value)
    if not value:
        return ""
    try:
        number = float(value)
    except ValueError:
        return value
    if not math.isfinite(number):
        return ""
    return str(int(number)) if number.is_integer() else value


def main() -> None:
    if not SOURCE.is_file():
        raise FileNotFoundError(f"Raw dataset not found: {SOURCE}")

    route_names = {}
    route_codes = set()
    stop_counts = Counter()
    stop_names = {}
    stop_coordinates = {}

    with SOURCE.open(newline="", encoding="utf-8-sig") as source:
        for row in csv.DictReader(source):
            route_code = normalize(row.get("corridorID"))
            if not route_code:
                continue
            route_codes.add(route_code)

            route_name = normalize(row.get("corridorName"))
            if route_name:
                route_names.setdefault(route_code, set()).add(route_name)

            for role, stop_id_field, stop_name_field, sequence_field, source_field in (
                (
                    "tap_in",
                    "tapInStops",
                    "tapInStopsName",
                    "stopStartSeq",
                    "tapInStopsName",
                ),
                (
                    "tap_out",
                    "tapOutStops",
                    "tapOutStopsName",
                    "stopEndSeq",
                    "tapOutStopsName",
                ),
            ):
                stop_id = normalize(row.get(stop_id_field))
                stop_name = normalize(row.get(stop_name_field))
                if not stop_id or not stop_name:
                    continue
                stop_names.setdefault(stop_id, set()).add(stop_name)
                latitude = normalize_number(row.get(
                    "tapInStopsLat" if role == "tap_in" else "tapOutStopsLat"
                ))
                longitude = normalize_number(row.get(
                    "tapInStopsLon" if role == "tap_in" else "tapOutStopsLon"
                ))
                if latitude and longitude:
                    latitude_value = float(latitude)
                    longitude_value = float(longitude)
                    if not -90 <= latitude_value <= 90 or not -180 <= longitude_value <= 180:
                        raise ValueError(f"Invalid source coordinate for stop ID {stop_id}.")
                    stop_coordinates.setdefault(stop_id, set()).add(
                        (latitude, longitude)
                    )
                stop_counts[
                    (
                        route_code,
                        normalize_number(row.get("direction")) or "unknown",
                        role,
                        stop_id,
                        stop_name,
                        normalize_number(row.get(sequence_field)) or "-1",
                        source_field,
                    )
                ] += 1

    missing_route_labels = route_codes - set(route_names)
    if missing_route_labels:
        raise ValueError("A source route ID is missing a corridorName label.")

    conflicting_routes = {
        route_code: names
        for route_code, names in route_names.items()
        if len(names) != 1
    }
    if conflicting_routes:
        raise ValueError(
            "Source corridorName is not unique for route IDs: "
            + ", ".join(sorted(conflicting_routes))
        )
    if not route_names:
        raise ValueError("No source corridor labels were found.")

    conflicting_stop_names = {
        stop_id for stop_id, names in stop_names.items() if len(names) != 1
    }
    conflicting_stop_coordinates = {
        stop_id for stop_id, coordinates in stop_coordinates.items()
        if len(coordinates) != 1
    }
    if conflicting_stop_names or conflicting_stop_coordinates:
        raise ValueError(
            "Stop IDs have conflicting names or coordinates: "
            + ", ".join(sorted(conflicting_stop_names | conflicting_stop_coordinates))
        )

    OUTPUT.mkdir(parents=True, exist_ok=True)
    with (OUTPUT / "transjakarta_route_metadata.csv").open(
        "w", newline="", encoding="utf-8"
    ) as target:
        writer = csv.writer(target)
        writer.writerow(
            [
                "route_code",
                "route_name",
                "metadata_source",
                "metadata_status",
                "record_type",
            ]
        )
        for route_code in sorted(route_names):
            writer.writerow(
                [
                    route_code,
                    next(iter(route_names[route_code])),
                    "data/raw/transjakarta.csv:corridorName",
                    "source_provided_unverified",
                    "historical_source",
                ]
            )

    with (OUTPUT / "transjakarta_route_stops.csv").open(
        "w", newline="", encoding="utf-8"
    ) as target:
        writer = csv.writer(target)
        writer.writerow(
            [
                "route_code",
                "direction",
                "observation_type",
                "stop_id",
                "stop_name",
                "sequence",
                "observation_count",
                "metadata_status",
                "data_source",
                "latitude",
                "longitude",
                "coordinate_status",
                "coordinate_source",
            ]
        )
        for key, count in sorted(stop_counts.items()):
            route_code, direction, role, stop_id, stop_name, sequence, source_field = key
            coordinates = next(iter(stop_coordinates.get(stop_id, set())), None)
            latitude, longitude = coordinates if coordinates else ("", "")
            writer.writerow(
                [
                    route_code,
                    direction,
                    role,
                    stop_id,
                    stop_name,
                    sequence,
                    count,
                    "source_observed_sample",
                    f"data/raw/transjakarta.csv:{source_field}",
                    latitude,
                    longitude,
                    "source_reported_unverified" if coordinates else "unavailable",
                    (
                        "data/raw/transjakarta.csv:"
                        "tapInStopsLat/tapInStopsLon,tapOutStopsLat/tapOutStopsLon"
                        if coordinates
                        else ""
                    ),
                ]
            )

    print(f"Generated {len(route_names)} source-labelled route records.")
    print(f"Generated {len(stop_counts)} aggregated observed-stop records.")
    print(f"Coordinates available for {len(stop_coordinates)} unique stop IDs.")


if __name__ == "__main__":
    main()
