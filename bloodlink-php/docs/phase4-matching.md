# Phase 4 donor matching

BloodLink's existing `GET /api/donors/search` route now ranks exact blood-group matches. It remains authenticated for personal accounts and keeps its existing JSON array response and `X-Page`, `X-Limit`, and `X-Has-More` headers. Optional `matching_mode=EXACT_MATCH` is accepted; other modes receive `UNSUPPORTED_MATCHING_MODE`. Pagination remains server-side, with a maximum page size of 100.

## Candidate rules

The search requires an existing personal profile, an exact valid blood-group match, `available_for_donation = 1`, a linked personal account, and excludes the searching donor. Existing country, district, police-station, and institution filters remain available. Queries use prepared statements. The account table has no active/inactive flag, so the search does not infer account status from an absent field.

Availability uses the existing donor-controlled `available_for_donation` profile setting. It is not a time-stamped confirmation, so the API describes it as “Donor marked available”; the application does not claim freshness. No availability migration was needed.

## Score

| Component | Points |
| --- | ---: |
| Exact blood-group match | 60 |
| Donor marked available | 25 |
| Same police station | 15 |
| Same district, if station does not match | 10 |
| Otherwise | 0 location points |

The maximum is 100. The score breakdown sums to the returned `match_score`; reasons explain each component. Candidates are ordered by matching station, then district, then other locations, with name and user ID as stable tie-breakers. The API returns a score for each candidate on a paginated result page.

Synthetic example: an available O+ donor in Dhanmondi searched for an O+ donor in Dhaka/Dhanmondi receives 60 + 25 + 15 = **100**. This illustrates the formula and is not a real donor result.

## Limits

Donor coordinates do not exist in the current schema, so no distance or radius calculation is claimed. Patient map coordinates are not used for donor ranking. No RBC compatibility matrix, donation-history eligibility rule, or request-ID matching flow was added. The existing boolean availability field has no freshness timestamp. Final medical eligibility and compatibility remain the clinical team's responsibility.

No database migration or schema change was required. The existing API-wide rate limit, personal-account authorization, minimal donor fields, and pagination continue to apply. Exact police-station location is used internally for ranking and removed from each result.
