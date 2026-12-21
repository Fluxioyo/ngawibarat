# M3.1 Targeted EDA Validation

## Scope

This report validates selected M3 findings using the raw timestamps, cleaned
raw records, hourly observed groups, hourly panel, and model-ready data.
No source or processed data was modified.

## 1. April 1–2 and 30-day coverage anomalies

### Confirmed findings

- 2023-04-01: **48** cleaned raw rows; 43 active corridors; 2 directions; 48 recorded tap-ins; 48 observed hourly groups; 1,080 unknown/missing panel hours.
- 2023-04-02: **57** cleaned raw rows; 51 active corridors; 2 directions; 57 recorded tap-ins; 57 observed hourly groups; 2,199 unknown/missing panel hours.

April 1 and 2 have far fewer cleaned raw rows, active corridors, observed hourly
groups, and unknown/missing panel hours than the main operating days. This is
consistent with partial-day or incomplete extraction coverage, but the dataset
alone does not prove the operating hours or extraction window on those days.

Both dates also have fewer active directions/corridor combinations by
observation. A lower active-corridor count contributes to the low totals, but
it does not prove why the records are missing.

### Cannot be established

The data does not include an extraction log, source completeness indicator,
service calendar, or stated operational closure reason. It therefore cannot
establish whether:

- April 1 and 2 were genuinely low-demand days;
- data collection began late or ended early;
- a holiday or service change caused the difference;
- rows were lost during export.

The apparent anomaly should be interpreted as a coverage warning until an
external source validates the extraction period.

## April 13–14

- 2023-04-13: **9,712** cleaned raw rows; 221 active corridors; 2 directions; 9,712 recorded tap-ins; 4,527 observed hourly groups; 6,081 unknown/missing panel hours.
- 2023-04-14: **9,689** cleaned raw rows; 221 active corridors; 2 directions; 9,689 recorded tap-ins; 4,482 observed hourly groups; 6,126 unknown/missing panel hours.

The April 13–14 totals are much higher than ordinary weekdays, so they require
further explanation. The panel and raw data show a measurable increase in
recorded rows and active coverage. However, no source evidence identifies a
special event, fare period, service change, or extraction artifact.

**Hypothesis only:** unusually high April 13–14 values may reflect a real demand
increase or higher observed coverage. It is not confirmed by this dataset.

## 2. Temporal feature reconciliation

The M2.1 audit implemented two kinds of evidence:

- It inspected `src/preprocessing.py` and confirmed the features are created
  by row-based shifts and a shifted rolling window across a chronological panel.
- It then empirically compared all model-ready rows against the timestamped panel
  at exact 1-hour, 24-hour, and 1/2/3-hour offsets.

The results were:

- `lag_1`: **11,194 of 11,194** model-ready rows match
  exactly one calendar hour earlier.
- `lag_24`: **11,194 of 11,194** match exactly 24
  calendar hours earlier.
- `rolling_3`: **11,194 of 11,194** match the mean of
  exactly the three preceding calendar-hour timestamps.

This reconciles the two statements:

- The implementation is fundamentally row-based and may be non-exact in
  theoretical or future data containing timestamp gaps.
- For every observation in the existing model-ready output, the empirical
  timestamp check confirmed exact calendar alignment.

Therefore, M3 should not retain an unconditional statement that the existing
features are not exact calendar-time features. The accurate description is:
the implementation is row-based and therefore can become non-exact in future
gapped data, but the current model-ready rows pass exact timestamp checks.
Timestamp-based implementation would still improve robustness and clarity.

## 3. Weekday/weekend denominator verification

Confirmed values:

- Weekday: **164,700** recorded transactions across
  **78,065** observed hourly groups.
- Weekday mean: **2.11** transactions per observed
  hourly group.
- Weekend: **17,820** recorded transactions across
  **15,147** observed hourly groups.
- Weekend mean: **1.18** transactions per observed
  hourly group.

The panel has **206,812** missing/unknown passenger-count hours
and these were not used as zeros. The comparison correctly uses observed hourly
rows as the denominator for the mean, while the totals are based on sums of
recorded tap-ins.

## Remaining limitations

- April 1–2 are confirmed anomalously sparse but unexplained.
- April 13–14 require external validation before calling the increase seasonal,
  operational, or event-related.
- Missing-hour meaning remains unresolved.
- Raw field payment-card information must remain excluded from features.
- The 30-day period is short and may not support stable weekday generalization.
- Coverage is uneven across corridors.
- The current exact checks apply to model-ready rows, not future unseen data.

## Recommended next steps

- Seek a data dictionary or extraction log covering April 1–2.
- Check whether service calendars or operational notices explain April 13–14.
- Consider sensitivity analysis excluding April 1–2.
- Replace row-based shifts with explicit timestamp joins before future
  timestamp-based preprocessing.
- Preserve chronological holdout periods and report corridor coverage.

No datasets, preprocessing code, or model code were modified.
