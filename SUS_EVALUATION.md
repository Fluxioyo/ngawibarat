# SUS Evaluation

The application stores 10 Indonesian SUS responses and the respondent-level score.

## Scoring
- Odd questions: response - 1
- Even questions: 5 - response
- Final score: adjusted total x 2.5

Each session may submit once. Responses contain no personal details; a hashed session identifier is used only to enforce duplicate prevention.

## Administrator access
Set `SUS_ADMIN_PASSWORD_HASH` in `laravel_app/.env` to a Laravel/Bcrypt password
hash, then open `/admin/sus/login`. Generate the hash locally instead of storing
the plaintext password in an environment file.

## Interpretation
The dashboard reports response count and average. It does not claim that adjective ratings, percentile grades, or acceptability ranges are established until real respondents are collected.
