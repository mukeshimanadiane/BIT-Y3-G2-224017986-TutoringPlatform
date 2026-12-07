# Test Plan

Run against a fresh database created from `database/schema.sql` and `database/seed.sql`, using Apache and MySQL. Use a private browser window or clear cookies between account-role tests.

| # | Type | Test | Expected result | Result |
|---|---|---|---|---|
| 1 | Happy path | Open `/tutors` with the seeded database | Demo tutor and subjects appear; layout works at desktop and mobile widths | Not run |
| 2 | Happy path | Search for `math` in the tutor search box | JSON search updates the list to matching tutors without a page reload | Not run |
| 3 | Happy path | Register a student with a valid unique username, email, name, and password | Student account and student profile are created; user is signed in | Not run |
| 4 | Failure path | Register using a malformed email or a password shorter than 8 characters | Server displays validation errors; no account is created | Not run |
| 5 | Failure path | Register using an existing username or email | Duplicate is rejected with a clear message; no partial profile remains | Not run |
| 6 | Happy path | Sign in with `student@example.com` and `password` | Student is signed in and can access My sessions | Not run |
| 7 | Failure path | Sign in with an incorrect password | Generic login error appears; user remains signed out | Not run |
| 8 | Happy path | As a new student, book a future 60-minute Mathematics session with Alex Morgan | Pending unpaid session appears; amount is calculated from tutor rate | Not run |
| 9 | Failure path | Try to book a session in the past or with a duration not on the allowed list | Server validation rejects the booking | Not run |
| 10 | Failure path | Try to book an overlapping active session with the same tutor | Booking is rejected with an availability error | Not run |
| 10a | Failure path | Try to book two active sessions for the same student at overlapping times | Second booking is rejected with an availability error | Not run |
| 11 | Happy path | Edit an owned pending unpaid booking to a valid future time and duration | Booking is updated and total recalculated | Not run |
| 12 | Failure path | As a student, submit an edit or cancellation for a session owned by another user | Operation is rejected; other user's booking is unchanged | Not run |
| 13 | Happy path | Use Pay now on an owned pending unpaid session | Payment status changes to paid and demo-payment notice is displayed | Not run |
| 14 | Failure path | Submit a booking form with a missing or altered CSRF token | Request is rejected; no data changes | Not run |
| 15 | Happy path | Sign in as a tutor, update name/rate/subjects, and save | Profile and subject associations persist and appear in tutor search | Not run |
| 16 | Happy path | As a tutor, confirm a pending session, then mark the confirmed session complete | Only sessions belonging to that tutor change status | Not run |
| 17 | Failure path | Try to remove a tutor profile that has any session history | Deletion is blocked and the profile remains | Not run |
| 18 | Happy path | Cancel a pending unpaid booking as its student | Session is marked cancelled and retained in history | Not run |

## Execution record

- Date:
- PHP version:
- MySQL/MariaDB version:
- Browser and viewport:
- Cases passed / total:
- Notes or defects:

All cases are marked **Not run** until executed in a configured local environment.
