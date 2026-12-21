# SUS Evaluation

The application stores 10 Indonesian SUS responses and the respondent-level score.

## Scoring
- Odd questions: response - 1
- Even questions: 5 - response
- Final score: adjusted total x 2.5

Each session may submit once. Responses contain no personal details; a hashed session identifier is used only to enforce duplicate prevention.

## Administrator access
Set `SUS_ADMIN_PASSWORD` in `laravel_app/.env`, then open `/admin/sus/login`.

## Interpretation
The dashboard reports response count and average. It does not claim that adjective ratings, percentile grades, or acceptability ranges are established until real respondents are collected.
