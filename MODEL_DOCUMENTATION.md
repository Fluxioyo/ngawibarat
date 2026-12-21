# Model Documentation

## Target
`passenger_count`: count of recorded TransJakarta tap-in transactions in a date/corridor/direction/hour group.

## Features
- `corridorID`
- `direction`
- `hour`
- `day_of_week`
- `is_weekend`
- `lag_1`
- `lag_24`
- `rolling_3`

The target and direct target proxies are excluded. Card, payment, and personally identifiable fields are not used.

## Split
An 80/20 chronological holdout was used:
- 8,955 training rows
- 2,239 test rows
- Train through 2023-04-24 20:00
- Test from 2023-04-24 20:00 through 2023-04-30 09:00

## Measured holdout results
- Baseline median: MAE 0.7481, RMSE 0.9756, R2 -0.0386
- Linear Regression: MAE 0.7144, RMSE 0.8843, R2 0.1466
- Random Forest: MAE 0.7292, RMSE 0.9073, R2 0.1017

Linear Regression was selected for the lowest RMSE. Results are source-derived and are not fabrication.

The result is specific to the April 2023 route/direction/hour population and
is not real-time operational intelligence.

## Limitations
- April 2023 is a short period.
- Sparse April 1-2 and unusually high April 13-14 coverage limit generalization.
- Missing hourly observations are not assumed to be zero.
- Predictions estimate recorded tap-in transaction demand, not occupancy or real passenger counts.
