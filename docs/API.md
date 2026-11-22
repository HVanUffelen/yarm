# YARM HTTP API

YARM has a JSON API below `/api` for applications that read and write
references: creating, reading, changing, and deleting references, searching,
listing controlled values, uploading and deleting files, and exporting
references.

This page describes the API as it works in YARM Core from `v0.8.24` (see
[Tested setup](#tested-setup)). What changed since `v0.8.13` is listed under
[Changes in v0.8.14](#changes-in-v0814),
[Changes in v0.8.15](#changes-in-v0815),
[Changes in v0.8.16](#changes-in-v0816),
[Changes in v0.8.17](#changes-in-v0817),
[Changes in v0.8.19](#changes-in-v0819),
[Changes in v0.8.20](#changes-in-v0820),
[Changes in v0.8.21](#changes-in-v0821),
[Changes in v0.8.23](#changes-in-v0823), and
[Changes in v0.8.24](#changes-in-v0824). Behaviour that clients should know
about is listed under [Known issues](#known-issues).

A machine-readable description in OpenAPI 3.1 format is in
[`openapi.yaml`](openapi.yaml). It describes the same endpoints; this page is
the reference for permissions, limits, and known issues.

## Contents

- [Before you start](#before-you-start)
- [Requests and responses](#requests-and-responses)
- [Authentication](#authentication)
- [Permissions](#permissions)
- [Rate limits](#rate-limits)
- [Controlled values and IDs](#controlled-values-and-ids)
- [References](#references)
- [Search](#search)
- [Files](#files)
- [Export and MODS](#export-and-mods)
- [Endpoint overview](#endpoint-overview)
- [Example: a complete integration](#example-a-complete-integration)
- [Compatibility and versioning](#compatibility-and-versioning)
- [Changes in v0.8.14](#changes-in-v0814)
- [Changes in v0.8.15](#changes-in-v0815)
- [Changes in v0.8.16](#changes-in-v0816)
- [Changes in v0.8.17](#changes-in-v0817)
- [Changes in v0.8.19](#changes-in-v0819)
- [Changes in v0.8.20](#changes-in-v0820)
- [Changes in v0.8.21](#changes-in-v0821)
- [Changes in v0.8.23](#changes-in-v0823)
- [Changes in v0.8.24](#changes-in-v0824)
- [Known issues](#known-issues)
- [Tested setup](#tested-setup)

## Before you start

- **Use HTTPS.** Tokens and passwords are sent in headers. YARM itself doesn't
  redirect HTTP to HTTPS; configure that in the web server.
- **The API needs Laravel Sanctum's token table.** From `v0.8.14`,
  `yarm:install` publishes its migration, and `php artisan migrate` creates the
  table; the [update guide](installation/update.md) runs both commands.
  Installations set up with an older version and not updated this way may not
  have it. If
  `POST /api/createToken` returns HTTP 500 `Unable to create API token.`,
  check in the application folder whether the migration exists:

  ```bash
  ls database/migrations | grep personal_access_tokens
  ```

  Only if nothing is listed, publish it. Then create the table:

  ```bash
  php artisan vendor:publish --tag=sanctum-migrations
  php artisan migrate
  ```

- **Send `Accept: application/json` with every request.** Without it, a
  request without a valid token is redirected to the login page (HTTP 302)
  instead of returning HTTP 401.

The examples use these shell variables:

```bash
YARM_URL='https://yarm.example.org'
YARM_TOKEN='...'   # from POST /api/createToken
```

With `curl`, encode the brackets of query parameters (`%5B`, `%5D`), or use
`curl -g`. Otherwise `curl` treats `[ ]` in a URL as a pattern and doesn't send
the request.

## Requests and responses

Send JSON bodies with `Content-Type: application/json`, and files as
`multipart/form-data`. Authenticated requests need the header
`Authorization: Bearer <token>`.

Most responses use the same JSON envelope:

```json
{ "status": 200, "data": { }, "message": "EODS" }
```

```json
{ "status": 404, "message": "Error deleting ref", "Error": "Id not Found" }
```

- `status` repeats the HTTP status code.
- `data` holds the result. It is missing when there is no result.
- `message` is a short text. For search it is an object with paging details
  (see [Search](#search)).
- `Error` appears on some errors with more detail.

Invalid input, such as a field the client may not set, an empty title, or an
unknown search field, returns HTTP 422 in Laravel's validation format instead
of the envelope. `errors` lists the messages per field:

```json
{ "message": "The title field is required.", "errors": { "title": ["The title field is required."] } }
```

Other exceptions: requests without a valid token return Laravel's
`{"message": "Unauthenticated."}`, the rate limiter returns a plain
HTTP 429, and a successful export returns the export format itself.

Client errors use these status codes:

| Status | Meaning |
| --- | --- |
| 401 | No valid token |
| 403 | No permission |
| 404 | Unknown record, file, or table |
| 422 | Invalid input, for example an ID that is not a positive whole number, a missing required field, or an unknown search field |
| 429 | Rate limit reached |

A few 422 responses use the envelope instead of the validation format (see
[Known issues](#known-issues)). Check the status code first, then `errors` or
`Error`.

## Authentication

### Create a token

`POST /api/createToken` with the user's email address and password as HTTP
Basic authentication:

```bash
curl --request POST --user 'user@example.org' \
  --header 'Accept: application/json' \
  "$YARM_URL/api/createToken"
```

`curl` asks for the password, so it doesn't end up in the shell history.

```json
{
  "status": 200,
  "message": "Token created successfully",
  "token": "1|a1b2c3...",
  "expiration date": "2026-10-08 14:36:21"
}
```

| Situation | Status | Message |
| --- | --- | --- |
| Wrong password, unknown user, or no credentials | 401 | `Authentification failed` |
| Empty email or password | 401 | `Email & Password does not match our records` |
| Disabled account | 401 | `Authentification failed` |
| Token could not be stored, for example because the token table is missing | 500 | `Unable to create API token.` |

Any enabled user can create a token; what the token may do depends on the
user's role (see [Permissions](#permissions)).

Creating a token **deletes the user's other API tokens**. Use one token per
user and integration, and create a new one only when the old one has expired.

### Token lifetime

A token is valid for **two hours**. Every authenticated request moves the
expiry to two hours after that request, so a token that is used regularly
stays valid. To extend it explicitly:

```bash
curl --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/keepAlive"
```

```json
{ "status": 200, "message": "New expiration date token: 2026-10-08 14:36:22" }
```

Expired, deleted, or wrong tokens get HTTP 401 `{"message": "Unauthenticated."}`.

### Disabled accounts

If an account is disabled while it still has a token, the next request returns
HTTP 403 `{"status": 403, "message": "User account is disabled"}`, and the
token is deleted. Later requests return 401. Export and MODS requests with the
token of a disabled account return HTTP 403 `Export not permitted.`

## Permissions

The API uses the same user roles as the web interface. Which records a user
may read depends on the role:

| Role | Read, search, export | Create | Change |
| --- | --- | --- | --- |
| Admin | All records | Yes | All records |
| Author/Editor (all records) | All records | Yes | All records |
| Editor (all records) | All records | No | All records |
| Author/Editor (own records) | Own records | Yes | Own records |
| Editor (own records) | Own records | No | Own records |
| Author/Editor (group records) | Group records | Yes | Group records |
| Editor (group records) | Group records | No | Group records |
| Website | Records with the status Checked | No | No |
| Guest | No | No | No |

- **Own records** are the records the user created.
- **Group records** are the user's own records, and the records of other
  members of the user's groups that are assigned to one of those groups.
- **Delete** needs the role's delete permission for the record (all, own, or
  group records), and the group rules of the web interface apply.
- **In search and export**, users other than Admin also don't see records with
  the status Denied. Reading a single record by its ID is not affected.
- **Files** can be uploaded and deleted by users who may change the record,
  if file uploads are enabled (`YARM_UPLOAD_FILES`).
- **Controlled values** can be listed by every enabled user, including Guest.

A request without permission returns HTTP 403, for example
`{"status": 403, "message": "Error: Method not allowed, no permissions"}` when
changing, or `Reading this record is not permitted.` when reading.

For export and MODS without a token, see [Export and MODS](#export-and-mods).

## Rate limits

Requests to the token, export, and MODS endpoints and to all authenticated
endpoints are limited:

| Who | Limit |
| --- | --- |
| Requests without a token (per IP address) | 60 per minute |
| Users with a token | 60 per minute |
| Administrators | 400 per minute |

When the limit is reached, the API returns HTTP 429 with the headers
`Retry-After`, `X-RateLimit-Limit`, `X-RateLimit-Remaining`, and
`X-RateLimit-Reset`. Wait the number of seconds in `Retry-After`.

## Controlled values and IDs

Reference fields such as the type, status, language, genre, and licence are
stored as **numeric IDs**. These IDs are **local to each installation**: the
same value usually has a different ID in another YARM installation. A numeric
ID doesn't define a status, bibliographic role, language, identifier type,
record type, genre, licence, format, style, or user role, and the IDs in the
examples on this page are only those of the test installation. Never
hard-code IDs from another installation, from this page, or from a seed file.
Look them up in the target installation, by name or code, with the endpoints
below.

### List values

`GET /api/listContentTable/{table}` returns the enabled values of a table:

```bash
curl --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/listContentTable/types"
```

```json
{
  "status": 200,
  "data": [
    { "id": 209, "name": "Book Chapter", "updated_at": "2026-10-08T08:00:52.000000Z" },
    { "id": 210, "name": "Book Whole", "updated_at": "2026-10-08T08:00:52.000000Z" }
  ],
  "message": "Content table types"
}
```

| Table | Use | Fields |
| --- | --- | --- |
| `types` | `type_id` | `id`, `name` |
| `statuses` | `status_id` | `id`, `name` |
| `languages` | `language_source_id`, `language_target_id` | `id`, `name`, `code` (ISO 639-2, for example `eng`) |
| `genres` | `genre_id` | `id`, `name` |
| `licenses` | `license_id`, file `license` | `id`, `name` |
| `identifier_types` | `relIdentifiers[].identifier_type_id` | `id`, `name` |
| `groups` | `relGroups`, `show_GroupRecords` | `id`, `name` |
| `roles` | bibliographic roles in `relNames` (author, translator, ...) | `id`, `name` |
| `formats`, `styles` | export formats and citation styles | `id`, `name` |
| `keywords` | `relKeywords[].keyword_id` | `id`, `name`, `translation` |
| `places` | geographic places | `id`, `name`, `country`, `longitude`, `latitude` |
| `names` | people, for `relNames[].id` | `id`, `name`, `first_name`, and authority IDs |

Every row also has `updated_at`. Add `?updatedAfter=YYYY-MM-DD` to get only
values changed after that date. Other tables return HTTP 404
`{"status": 404, "message": "Table not found"}`.

`roles` are the roles of people in a reference (author, editor, translator,
and so on), not user roles.

### Table structure

`GET /api/showTableStructure/{table}` lists the fields of `refs` or of one of
the tables above:

```json
{ "status": 200, "data": ["id", "user_id", "modifier_id", "language_target_id", "...", "location"], "message": "Structure table refs" }
```

Other tables, such as `users`, return HTTP 404
`Table not available through the API.`

## References

### Read a reference

```bash
curl --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/refs/123"
```

`data` contains the reference's fields that have a value, and its relations:

```json
{
  "status": 200,
  "data": {
    "id": 123,
    "user_id": 1,
    "modifier_id": 1,
    "type_id": 210,
    "status_id": 101,
    "language_source_id": 9921,
    "title": "Example title",
    "year": 2021,
    "publisher": "Example Press",
    "place": "Wien",
    "primarytxt": "false",
    "literature": "false",
    "relNames": {
      "author": [{ "id": 1, "name": "Tester", "first_name": "Anna" }],
      "editor": [],
      "translator": []
    },
    "relGroups": [970],
    "relKeywords": [{ "keyword_id": 1, "name": "Example keyword", "translation": "Example keyword", "name_id": null }],
    "relIdentifiers": [{ "identifier_type_id": 868, "value": "978-3-16-148410-0", "comment": "", "license_id": 765 }],
    "relFiles": []
  },
  "message": "EODS"
}
```

`relNames` contains every bibliographic role, most of them empty.

`notes` leaves out the notes YARM's importer adds (between
`[YARM_IMPORTER_NOTE_START]` and `[YARM_IMPORTER_NOTE_END]`); other notes,
including Markdown, are returned. If a record's notes contain only an importer
note, `notes` is missing. The same applies to the responses of create, PUT,
PATCH, and batch, and to search results. The stored record is not changed. If
you send `notes` from a response back with PUT, PATCH, or batch, the importer
note is removed from the stored record, because the value you send replaces
the stored one.

| Situation | Status | Message |
| --- | --- | --- |
| Unknown ID | 404 | `Record not found.` |
| No permission to read the record | 403 | `Reading this record is not permitted.` |
| ID that is not a positive whole number | 422 | for example `The id must be an integer.` |

### Create a reference

`POST /api/refs`. `title`, `year`, and `type_id` are required. Any field of the
reference table can be sent (see [Table structure](#table-structure)), except
`id`, `user_id`, `created_at`, and `updated_at`, which YARM sets itself. The
owner (`user_id`) is the user of the token. Fields that are not sent are left
empty. `primarytxt` and `literature` default to `"false"`. Without
`status_id`, or with `"status_id": null`, the record gets the status Checked.

```bash
curl --request POST \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --data '{
    "title": "Example title",
    "year": 2021,
    "type_id": 210,
    "status_id": 101,
    "language_source_id": 9921,
    "publisher": "Example Press",
    "place": "Wien",
    "relNames": { "author": [{ "name": "Tester", "first_name": "Anna" }] },
    "relIdentifiers": [{ "identifier_type_id": 868, "value": "978-3-16-148410-0", "comment": "", "license_id": 765 }],
    "relKeywords": [{ "name": "Example keyword" }],
    "relGroups": [970]
  }' \
  "$YARM_URL/api/refs"
```

The IDs in this example are from the test installation; look up your own (see
[Controlled values and IDs](#controlled-values-and-ids)).

The response contains the new reference, as in [Read a reference](#read-a-reference),
plus `es_update` (see [Search index status](#search-index-status)).

| Situation | Status | Message |
| --- | --- | --- |
| `title`, `year`, or `type_id` missing, or `title` empty or only spaces | 422 | for example `The title field is required.` |
| `type_id` not a positive whole number | 422 | for example `The type id must be an integer.` |
| `edition` not a whole number, or outside -32768 to 32767 | 422 | for example `The edition must be an integer.` |
| `id`, `user_id`, `created_at`, or `updated_at` sent | 422 | for example `The id field is prohibited.` |
| Invalid values (HTML in `notes`) | 422 | `Error: Invalid values in Request`, `Error`: `["The notes format is invalid."]` |
| Role without the create permission | 403 | `Error: Method not allowed, no permissions` |

### Relations

| Field | Format |
| --- | --- |
| `relNames` | Object with one list per role name, for example `{"author": [...], "translator": [...]}`. Each person is `{"id": 12}` for an existing name, or `{"name": "...", "first_name": "..."}`; a name with the same `name` and `first_name` is reused, otherwise a new one is created. Further fields: `VIAF_id`, `WIKIDATA_id`, `ISNI_id`, `GND_id`, `ORCID_id`, `gender` (`a` female, `b` male, `c` other, `d` unknown), `address`, `nationality`, `birth_year`, `death_year`, `information`. Roles that are not sent can be left out. |
| `relIdentifiers` | List of `{"identifier_type_id", "value", "comment", "license_id"}`. `identifier_type_id`, `value`, and `license_id` are required. |
| `relKeywords` | List of `{"keyword_id": 12}` for an existing keyword, or `{"name": "..."}` to find or create one by name. |
| `relGroups` | List of group IDs. |
| `relFiles` | Read-only. Use [Files](#files) to change files. |

### Change a reference: PUT and PATCH

`PUT /api/refs/{id}` and `PATCH /api/refs/{id}` take the same fields as create.
**With both, fields that are not sent stay unchanged.** They differ only in how
names and identifiers are handled:

| Sent in the request | PUT | PATCH |
| --- | --- | --- |
| A normal field, for example `title` | Replaced | Replaced |
| A normal field that is not sent | Unchanged | Unchanged |
| `relNames` | **All** names are replaced by the ones sent; roles that are not sent lose their names | Only the roles sent are replaced; other roles keep their names |
| `relIdentifiers` | All identifiers are replaced | The identifiers sent are **added**; exact duplicates are ignored. PATCH can't remove identifiers |
| `relKeywords` | All keywords are replaced; `[]` removes all | Same as PUT |
| `relGroups` | All groups are replaced; `[]` removes all | Same as PUT |
| A relation that is not sent | Unchanged | Unchanged |

For example, this PATCH adds an editor and keeps the existing authors:

```bash
curl --request PATCH \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --data '{"relNames": {"editor": [{"name": "Editor", "first_name": "Eve"}]}}' \
  "$YARM_URL/api/refs/123"
```

The same request with PUT would remove the authors.

The response contains the changed reference and `es_update`, with the message
`"123 Updated"`.

| Situation | Status | Message |
| --- | --- | --- |
| Unknown ID | 404 | `Error: Ref not found.` |
| ID that is not a positive whole number | 422 | for example `The id must be an integer.` |
| No permission | 403 | `Error: Method not allowed, no permissions` |
| `title` empty, only spaces, or `null`; `year` or `type_id` set to `null`; `type_id` not a positive whole number | 422 | for example `The year field is required.` |
| `edition` not a whole number, or outside -32768 to 32767 | 422 | for example `The edition must be between -32768 and 32767.` |
| `id`, `user_id`, `created_at`, or `updated_at` sent | 422 | for example `The user id field is prohibited.` |
| Invalid values (HTML in `notes`) | 422 | `Error: Invalid values`, `Error`: `["The notes format is invalid."]` |

`status_id` that is not sent stays unchanged; `"status_id": null` removes the
status.

There is no `PATCH` route for batches: `PATCH /api/refs/batch-patch` is treated
as a single reference with the ID `batch-patch` and returns HTTP 422
`The id must be an integer.`

### Change several references: batch

`POST /api/refs/batch-update` (PUT rules) and `POST /api/refs/batch-patch`
(PATCH rules) take a list of changes, each with the reference `id`:

```bash
curl --request POST \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --data '{"refs": [
    {"id": 123, "publisher": "Example Press"},
    {"id": 124, "year": 2022}
  ]}' \
  "$YARM_URL/api/refs/batch-patch"
```

If the second reference doesn't exist, the response is (the changed reference
in `data` is shortened here):

```json
{
  "status": 207,
  "data": {
    "updated": 1,
    "failed": 1,
    "results": [
      { "index": 0, "id": 123, "success": true, "status": 200, "response": { "status": 200, "data": { "id": 123, "publisher": "Example Press" }, "message": "123 Updated" } },
      { "index": 1, "id": 124, "success": false, "status": 404, "response": { "status": 404, "message": "Error: Ref not found." } }
    ]
  },
  "message": "Batch patch completed"
}
```

- HTTP **200** if every item succeeded, **207** if at least one failed, also
  when all items failed. Check `success` and `status` for each item.
- Each item gets the status a single PUT or PATCH would get: for example 404
  for an unknown ID, 403 without permission, and 422 with `errors` for invalid
  fields.
- Items are processed one by one. Items that succeeded stay changed even if
  others fail.
- An empty or missing `refs` list returns HTTP 400
  `Error: Invalid batch payload` with `Field 'refs' must be a non-empty array.`
- An item without an `id` that is a positive whole number fails with
  status 422 `Error: Invalid batch item` and
  `Each batch item must include a positive integer 'id'.`
- An item that is not a JSON object, for example `5`, fails with status 422
  `Error: Invalid batch item` and `Each batch item must be an object.`

### Delete a reference

```bash
curl --request DELETE \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/refs/123"
```

```json
{ "status": 200, "data": { "Id": "123", "es_cleanup": { "status": "skipped", "error": null } }, "message": "Ref successfully deleted." }
```

| Situation | Status | Message |
| --- | --- | --- |
| Unknown ID | 404 | `Error deleting ref`, `Error`: `Id not Found` |
| ID that is not a positive whole number | 422 | for example `The id must be an integer.` |
| No permission | 403 | `Error: Method not allowed, no permissions` |

Deleting a reference also removes names that no other reference uses.

### Search index status

When YARM uses Elasticsearch, creating, changing, and deleting references
also updates the search index. The response then reports the result:

| Field | Values |
| --- | --- |
| `es_update` (create and change) | `indexed`, or `skipped` when no search index is used |
| `es_cleanup` (delete) | `deleted`, `failed`, or `skipped` |

`error` holds the error message if the index update failed. Without
Elasticsearch, the status is always `skipped`.

## Search

`GET /api/search` with the criteria as a JSON body or as query parameters:

```bash
curl --request GET \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --data '{
    "search": [
      {"field": "title", "criterium": "like", "term": "Fisch"},
      {"field": "year", "criterium": "between", "term": "2000-2010"}
    ],
    "sort1": "year", "desc1": "1",
    "pagination": "true", "limit": 20, "page": 1
  }' \
  "$YARM_URL/api/search"
```

The same with query parameters:

```bash
curl -g --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/search?search[0][field]=title&search[0][criterium]=like&search[0][term]=Fisch&pagination=true&limit=20"
```

Search only accepts `GET`. Without criteria, it returns every reference the
user may read. The results are limited by the user's role (see
[Permissions](#permissions)); Guest gets HTTP 403
`Reading records is not permitted.`

### Criteria

Each entry of `search` has `field`, `criterium`, and `term`. All criteria must
match.

`field` is a field of the reference (see [Table structure](#table-structure))
or a bibliographic role such as `author` or `translator`.

| `criterium` | Meaning |
| --- | --- |
| `like`, `contains` | Contains the term (wildcards are added automatically) |
| `not like` | Doesn't contain the term |
| `=`, `equal` | Exactly equal |
| `!=`, `not equal`, `<>` | Not equal |
| `>`, `>=`, `<`, `<=` | Comparisons |
| `rlike` | Regular expression, for example `^Der .*` |
| `between` | For `year`, `year_original_title`, `edition`: range, with the term as `from-to`, for example `2000-2010` |
| `higher_than`, `higher_or_equal_to`, `lower_than`, `lower_or_equal_to` | For `year`, `year_original_title`, `edition` |

An unknown `field` or `criterium` returns HTTP 422.

### Other parameters

| Parameter | Meaning |
| --- | --- |
| `sort1` ... `sort5` | Sort fields, for example `year`, `title`, `author`. Unknown fields are ignored. Without `sort1`, the installation's standard sort order is used |
| `desc1` ... `desc5` | `"1"` sorts the matching field in descending order |
| `pagination`, `limit`, `page` | `"pagination": "true"` returns page `page` with `limit` results per page (default 15) |
| `offset`, `limit` | Without pagination: skip `offset` results (counting from 0) and return `limit`. `limit` alone has no effect |
| `show_GroupRecords` | Only references of these groups: a group ID, or a list of group IDs (a JSON array, or `show_GroupRecords[]=` repeated in the query string) |
| `library` | `primary` or `secondary`: only references marked or not marked as primary text (`primarytxt`) |
| `search_in` | Full-text options when the Elasticsearch package is installed |

`offset` must be 0 or more, `limit` and `page` 1 or more, and group IDs
positive whole numbers; otherwise the search returns HTTP 422.

### Search response

```json
{
  "status": 200,
  "data": [ { "id": 123, "title": "...", "relNames": { } } ],
  "message": { "message": "EODS", "dataTotal": 41, "dataCount": 20, "pagination": true, "currentPage": 1, "lastPage": 3 }
}
```

`data` holds the references in the same form as [Read a reference](#read-a-reference).
`dataTotal` is the number of all matches, `dataCount` the number in this
response. `pagination`, `currentPage`, and `lastPage` appear only with
pagination.

| Situation | Status | Message |
| --- | --- | --- |
| No match, or a page beyond the last | 200 | `Empty result. No data found` (without `data`) |
| Invalid JSON body | 400 | `Invalid json` |
| Unknown field | 422 | `Unknown search field.` |
| Unknown criterium | 422 | `Unknown search operator.` |
| Invalid `offset`, `limit`, `page`, or `show_GroupRecords` | 422 | for example `The offset must be at least 0.` |
| Guest | 403 | `Reading records is not permitted.` |
| `POST` instead of `GET` | 405 | |

## Files

### Upload a file

`POST /api/fileUpload` as `multipart/form-data`:

| Field | Required | Meaning |
| --- | --- | --- |
| `refId` | Yes | ID of the reference |
| `file` | Yes | The file. Allowed file types are set with `YARM_UPLOAD_FILETYPES` |
| `comment` | No | Comment |
| `license` | No | Licence ID (see `licenses`). Missing or unknown IDs become "All rights reserved" |
| `ready4Phaedra` | No | `true` marks the file for transfer to PHAIDRA. It requires an enabled licence other than "All rights reserved" |

```bash
curl --request POST \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --form 'refId=123' \
  --form 'license=765' \
  --form 'comment=Cover' \
  --form 'file=@cover.pdf' \
  "$YARM_URL/api/fileUpload"
```

```json
{
  "status": 200,
  "data": { "name": "_noauthor/123_8_.pdf", "license_id": "765", "ref_id": "123", "comment": "Cover", "r4phaidra": 0, "id": 8 },
  "message": "File 8 successfully uploaded to refId = 123"
}
```

`name` is the stored file name, which contains the reference ID and the file
ID (here for a reference without an author). Use it as `fileName` when
deleting the file. `r4phaidra` is `1` when the file was marked with
`ready4Phaedra`.

| Situation | Status | Message, `Error` |
| --- | --- | --- |
| Missing or non-numeric `refId`, or no file | 422 | for example `The ref id field is required.` |
| File type not allowed | 422 | `Error on upload`, `Filetype not allowed. Upload restricted to: ...` |
| `ready4Phaedra` with no licence, an unknown licence, or "All rights reserved" | 422 | `If ready4Phaedra is true, an enabled licence other than All rights reserved is required.` (in `errors.license`) |
| Unknown `refId` | 404 | `Error getting ref`, `Missing refId or ref not found` |
| No permission, or uploads disabled | 403 | `No permission`, `Method not allowed or missing permissions` |

### Delete a file

`POST /api/fileDelete` with `refId` and either `fileId` or `fileName` (the
`name` from the upload response). If both are sent, both must belong to the
same file; otherwise the request fails with `Filename not correct`:

```bash
curl --request POST \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --data '{"refId": "123", "fileId": "8"}' \
  "$YARM_URL/api/fileDelete"
```

```json
{
  "status": 200,
  "data": { "id": 8, "ref_id": 123, "license_id": 765, "name": "_noauthor/123_8_.pdf", "comment": "Cover", "r4phaidra": 0, "es_cleanup": { "status": "skipped", "error": null } },
  "message": "File 8 successfully deleted from ref with id = 123"
}
```

| Situation | Status | Message, `Error` |
| --- | --- | --- |
| Missing `refId`, neither `fileId` nor `fileName`, or a non-numeric ID | 422 | for example `The ref id field is required.` |
| Unknown file | 404 | `File not found.`, `File not in table` |
| `fileId` and `fileName` of different files | 404 | `File not found.`, `Filename not correct` |
| No permission for the reference | 403 | `No permission`, `Method not allowed or missing permissions` |

## Export and MODS

These two endpoints return records in citation and library formats. They work
with a token, and without one only if the installation doesn't require a
login:

| Request | Result |
| --- | --- |
| With a token | Records the user may read (see [Permissions](#permissions)). Guest, disabled accounts, and roles without the export permission get HTTP 403 `Export not permitted.` |
| Without a token, `YARM_LOGIN_OBLIGATORY=true` (the default) | HTTP 401 `Unauthenticated.` |
| Without a token, `YARM_LOGIN_OBLIGATORY=false` | Only records with the status Checked |
| With a wrong or expired token | HTTP 401 `Unauthenticated.`, also when no login is required |

### MODS for a file

`GET /api/showMods/{fileId}` returns the MODS XML of the reference that the
**file** with this ID belongs to. The ID is a file ID, not a reference ID.

```bash
curl --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/showMods/8"
```

```json
{ "status": 200, "data": "<modsCollection xmlns=\"http://www.loc.gov/mods/v3\">...</modsCollection>", "message": "" }
```

| Situation | Status | Message |
| --- | --- | --- |
| Unknown file | 404 | `Error: No data found` |
| ID that is not a positive whole number | 422 | for example `The file id must be an integer.` |
| The user may not read the reference | 403 | `Reading this record is not permitted.` |

### Export

`GET /api/buildCustomExport` exports references in a citation format. It is
also a link target for the web interface and websites, and it returns the
export format directly, not the JSON envelope.

| Parameter | Meaning |
| --- | --- |
| `field`, `criterium`, `search` | One search criterion; repeat the three parameters for more criteria. They work like the [search criteria](#criteria) |
| `export_as` | `json`, `ris`, `bibtex`, `endnote`, `isi`, `mods`, `html`, `pdf`, `word`, `odt` |
| `output` | Optional. `browser` with `export_as=html` returns the page without a download header, so a browser shows it instead of saving it. Other formats ignore it |

```bash
curl --header "Authorization: Bearer $YARM_TOKEN" \
  "$YARM_URL/api/buildCustomExport?export_as=ris&field=title&criterium=like&search=Fisch"
```

Like search, the export leaves out records with the status Denied for users
other than Admin. HTML is returned as `text/html; charset=UTF-8`. Some other
formats are returned with unusual content types, for example
`application/text/plain` for RIS.

The export and MODS leave out the notes YARM's importer adds to `notes`
(between `[YARM_IMPORTER_NOTE_START]` and `[YARM_IMPORTER_NOTE_END]`). Other
notes are exported, and the stored record keeps all notes.

| Situation | Status | Message |
| --- | --- | --- |
| Nothing matches | 404 | `No records matched the export request.` |
| `export_as=csv` | 422 | `CSV export is not supported.` |
| Unknown field | 422 | `Unknown search field.` |
| The web interface's group parameters (`group`, `groupaction`) | 422 | for example `The group field is prohibited.` |

### HTML export in a browser

With `export_as=html&output=browser`, the export link shows the records as a
web page, for example:

```text
$YARM_URL/api/buildCustomExport?export_as=html&output=browser&field=title&criterium=like&search=Fisch
```

A browser sends no token. Which records it shows depends on whether the
browser is logged in to YARM:

| Browser | Result |
| --- | --- |
| Logged in to YARM (the web interface, in the same browser) | The records the user's role may export, as with a token (see [Permissions](#permissions)). For example, the role Website gets only records with the status Checked, and Admin all records |
| Not logged in, `YARM_LOGIN_OBLIGATORY=true` (the default) | HTTP 401 `Unauthenticated.` |
| Not logged in, `YARM_LOGIN_OBLIGATORY=false` | Only records with the status Checked |

Accounts that are still waiting for approval (role Guest) can't log in, so
they get the result for a browser that isn't logged in. Without
`output=browser`, the browser downloads `html_export.html` instead.

Visitors of a public website are usually not logged in to YARM. A link on a
public website therefore only shows records when the installation doesn't
require a login. For an installation that requires a login, a website can
fetch the export on its server with the token of a user with the role Website
and show the result itself.

## Endpoint overview

| Method | Path | Token | Purpose |
| --- | --- | --- | --- |
| `POST` | `/api/createToken` | Basic | [Create a token](#create-a-token) |
| `GET` | `/api/keepAlive` | Yes | [Extend the token](#token-lifetime) |
| `GET` | `/api/listContentTable/{table}` | Yes | [List controlled values](#list-values) |
| `GET` | `/api/showTableStructure/{table}` | Yes | [List the fields of a table](#table-structure) |
| `POST` | `/api/refs` | Yes | [Create a reference](#create-a-reference) |
| `GET` | `/api/refs/{id}` | Yes | [Read a reference](#read-a-reference) |
| `PUT` | `/api/refs/{id}` | Yes | [Change a reference](#change-a-reference-put-and-patch) |
| `PATCH` | `/api/refs/{id}` | Yes | [Change a reference partly](#change-a-reference-put-and-patch) |
| `DELETE` | `/api/refs/{id}` | Yes | [Delete a reference](#delete-a-reference) |
| `POST` | `/api/refs/batch-update` | Yes | [Change several references (PUT rules)](#change-several-references-batch) |
| `POST` | `/api/refs/batch-patch` | Yes | [Change several references (PATCH rules)](#change-several-references-batch) |
| `GET` | `/api/search` | Yes | [Search](#search) |
| `POST` | `/api/fileUpload` | Yes | [Upload a file](#upload-a-file) |
| `POST` | `/api/fileDelete` | Yes | [Delete a file](#delete-a-file) |
| `GET` | `/api/showMods/{fileId}` | If login is required | [MODS for a file](#mods-for-a-file) |
| `GET` | `/api/buildCustomExport` | If login is required | [Export](#export) |

### Internal routes

These routes exist but are not part of the API. They can change without notice:

| Route | Used by |
| --- | --- |
| `GET /api/citationFetch_data` | The web interface (HTML for citation lists) |
| `GET /viafAutoSuggest`, `GET /viafGetDataWithId` | The web interface (VIAF lookups) |
| `GET /{sys_name}/export/buildCustomExport` | Older links. Needs a login in the web interface, also when the installation doesn't require one, and then redirects to `/api/buildCustomExport` with the same parameters. Use `/api/buildCustomExport` |

Optional YARM packages can add their own routes below `/api`. They are
documented in those packages.

### Checking this page against the routes

`scripts/check-api-docs.php` compares the Core routes below `/api` with the two
tables above. Run it from the root of a Laravel application with YARM
installed:

```bash
php vendor/yarm/yarm/scripts/check-api-docs.php
```

It reports Core routes that are missing from the tables and documented routes
that don't exist. Exit status `0` means both match, `1` that there are
differences, and `2` that the check couldn't run. Run it before a release, and
after adding, changing, or removing an API route.

## Example: a complete integration

This script creates a reference with an author and an ISBN, adds a file,
finds the reference, and deletes it again. It looks up all IDs by name, so it
works on any installation. It needs `curl`, `python3`, and a user who may
create references.

```bash
#!/usr/bin/env bash
set -euo pipefail
YARM_URL="${YARM_URL:?Set YARM_URL}"
YARM_USER="${YARM_USER:?Set YARM_USER}"

# 1. Token (asks for the password)
read -r -s -p "Password for $YARM_USER: " PW; echo
YARM_TOKEN=$(curl -s -X POST -u "$YARM_USER:$PW" -H 'Accept: application/json' \
  "$YARM_URL/api/createToken" | python3 -c 'import sys,json; print(json.load(sys.stdin)["token"])')
unset PW
api() { curl -s -H "Authorization: Bearer $YARM_TOKEN" -H 'Accept: application/json' "$@"; }

# 2. Look up IDs by name or code
id_of() {  # id_of TABLE KEY VALUE
  api "$YARM_URL/api/listContentTable/$1" | python3 -c '
import sys, json
key, val = sys.argv[1], sys.argv[2]
print(next(r["id"] for r in json.load(sys.stdin)["data"] if str(r.get(key)) == val))' "$2" "$3"
}
TYPE=$(id_of types name "Book Whole")
ENG=$(id_of languages code eng)
ISBN=$(id_of identifier_types name ISBN)
LICENSE=$(id_of licenses name "CC BY 4.0")

# 3. Create a reference
REF=$(api -X POST -H 'Content-Type: application/json' "$YARM_URL/api/refs" --data "{
  \"title\": \"Integration example\", \"year\": 2026, \"type_id\": $TYPE,
  \"language_source_id\": $ENG,
  \"relNames\": {\"author\": [{\"name\": \"Example\", \"first_name\": \"Erika\"}]},
  \"relIdentifiers\": [{\"identifier_type_id\": $ISBN, \"value\": \"978-0-00-000000-2\",
                        \"comment\": \"\", \"license_id\": $LICENSE}]
}" | python3 -c 'import sys,json; print(json.load(sys.stdin)["data"]["id"])')
echo "created reference $REF"

# 4. Change it partly
api -X PATCH -H 'Content-Type: application/json' "$YARM_URL/api/refs/$REF" \
  --data '{"publisher": "Example Press"}' > /dev/null

# 5. Add a file
printf 'Example file\n' > /tmp/yarm-example.txt
api -X POST "$YARM_URL/api/fileUpload" -F "refId=$REF" -F "license=$LICENSE" \
  -F "file=@/tmp/yarm-example.txt" | python3 -c 'import sys,json; print(json.load(sys.stdin)["message"])'

# 6. Find it
api -X GET -H 'Content-Type: application/json' "$YARM_URL/api/search" \
  --data '{"search": [{"field": "title", "criterium": "=", "term": "Integration example"}]}' |
  python3 -c 'import sys,json; d=json.load(sys.stdin); print("found:", [(r["id"], r["title"], r.get("publisher")) for r in d["data"]])'

# 7. Delete it again
api -X DELETE "$YARM_URL/api/refs/$REF" | python3 -c 'import sys,json; print(json.load(sys.stdin)["message"])'
```

## Compatibility and versioning

The API has no version number in its paths. Its behaviour follows the YARM
Core release; changes are listed in the [changelog](../CHANGELOG.md).

- **Within a release series** (for example 0.8.x), endpoints, request fields,
  and response fields are not removed or renamed. New response fields can be
  added at any time, so clients must ignore fields they don't know.
- **Changes that can break clients**, such as removed fields, changed
  meanings, different status codes, or stricter permissions, are listed in the
  changelog and the release notes. `v0.8.14` to `v0.8.17` changed status
  codes, validation, and permissions within the 0.8 series to fix security
  problems and inconsistent responses (see the changes sections from
  [Changes in v0.8.14](#changes-in-v0814) to
  [Changes in v0.8.17](#changes-in-v0817)).
- **Deprecated** endpoints or fields are marked in the changelog first, and
  removed in a later release.
- [Internal routes](#internal-routes) are not covered by these rules.

To stay safe: pin the YARM version (`composer.lock`), test your client against
a copy before updating YARM, rely on status codes and field names rather than
message texts, and look up controlled-value IDs instead of storing them.

## Changes in v0.8.14

`v0.8.14` fixed the problems found while testing `v0.8.13`. Clients written
for `v0.8.13` may need changes:

| Area | Up to v0.8.13 | From v0.8.14 |
| --- | --- | --- |
| Token table | Not created on clean installations; `createToken` returned HTTP 500 with the database error | `yarm:install` publishes the migration and `migrate` creates the table; errors don't show database details |
| Reading and search | Every user with a token, including Guest, could read every record | Limited by role; Guest gets 403 |
| Creating | The create permission was ignored | Needs the create permission |
| `showTableStructure` | Every table, including `users` and `personal_access_tokens` | Only `refs` and the controlled-value tables; others 404 |
| Owner, ID, timestamps | `user_id` on update changed the owner; `id` on create set the ID | `id`, `user_id`, `created_at`, `updated_at` return 422 |
| Empty title | `"title": ""` on update removed the title (200) | Empty, only spaces, or `null`: 422 |
| Unknown reference IDs | HTTP 500 for `GET`, `PUT`, `PATCH`, and batch items | HTTP 404 |
| MODS and export | Worked without a token, even with `YARM_LOGIN_OBLIGATORY=true` | Need a token when a login is required; without a token only Checked records; wrong tokens 401; export is rate-limited too |
| Export errors | `csv` redirected to the start page; no match or an unknown field returned 500 | `csv` 422, no match 404, unknown field 422 |
| Invalid input | Unknown search field 500; unknown criterium treated as `like`; invalid upload or delete input 404 | 422 |
| Search | `equal` found nothing for `year`; `show_GroupRecords` took a single ID | `equal` works; `show_GroupRecords` also takes a list |
| Tests | No HTTP tests for the API | HTTP regression tests in `tests/Feature` |

PUT still keeps fields that are not sent, and the `/api/search` path, the
`ready4Phaedra` field name, and the rule that `fileId` and `fileName` must
match are unchanged.

## Changes in v0.8.15

| Area | v0.8.14 | From v0.8.15 |
| --- | --- | --- |
| Records without a status | Hidden in search and export for users other than Admin | Shown like other records the user may read; Denied records stay hidden |
| Status on create | Empty when `status_id` was not sent | Checked when `status_id` is missing or `null` |
| IDs that are not positive whole numbers (references, files, batch items) | 403 for non-numeric IDs; 400 for batch items | 422, also for `0` |
| Missing `title`, `year`, or `type_id` on create; `year` or `type_id` set to `null` | 400 | 422 |
| Invalid values (HTML in `notes`) | 403 | 422 |
| `ready4Phaedra` without a suitable licence | 404 | 422 |

Unknown references and files still return 404, and missing permissions 403.

## Changes in v0.8.16

| Area | v0.8.15 | From v0.8.16 |
| --- | --- | --- |
| Batch item that is not a JSON object, for example `5` | 400 | 422 |

The batch response itself stays 207 when an item fails, and an empty or
missing `refs` list still returns 400.

## Changes in v0.8.17

| Area | v0.8.16 | From v0.8.17 |
| --- | --- | --- |
| `edition` on create, PUT, PATCH, and in batch items | Not validated by the API | 422 unless a whole number from -32768 to 32767 |
| Importer notes in `notes` | Included in exports and MODS | Left out of exports and MODS; still stored and returned by `GET /api/refs/{id}` |

The other `v0.8.17` changes concern the web interface: login and email
verification for search, search refinement, group actions in result lists,
the export format list, and login messages. They don't change the API: API
requests already needed a token, and the API already returned only records
the user may read.

## Changes in v0.8.19

| Area | v0.8.17 | From v0.8.19 |
| --- | --- | --- |
| HTML export (`export_as=html`) | Content type `application/text/html` | Content type `text/html; charset=UTF-8`; with `output=browser` the browser shows the page, without it the file is still downloaded |

`v0.8.18` changed only the web interface (the **Add data** form keeps the
entered values after a validation error, and gets the status Checked when none
is sent). It doesn't change the API.

## Changes in v0.8.20

| Area | v0.8.19 | From v0.8.20 |
| --- | --- | --- |
| Importer notes in `GET /api/refs/{id}` | Returned in `notes` | Left out; other notes are returned, and `notes` is missing if it contains only an importer note. The stored record is not changed |

## Changes in v0.8.21

| Area | v0.8.20 | From v0.8.21 |
| --- | --- | --- |
| Importer notes in the responses of create, PUT, PATCH, and batch, and in search results | Returned in `notes` | Left out, as in `GET /api/refs/{id}`; other notes are returned. The stored record is not changed |
| `GET /{sys_name}/export/buildCustomExport` | Ran the export itself, also without a login | Needs a login in the web interface and redirects to `/api/buildCustomExport`, with the same permissions |
| MODS from `showMods` and `export_as=mods` | MODS 3.2 (`<mods version="3.2">`) | MODS 3.8 (`<mods version="3.8">`), with the year in `dateIssued`; the other structure changes are listed in the [changelog](../CHANGELOG.md) |

## Changes in v0.8.23

In MODS from `showMods` and `export_as=mods`, the original publication of a
translation is described in a `relatedItem` with
`displayLabel="Translation of"`. It uses `orig_title`, `year_original_title`,
`publisher_original_title`, `place_original_title`, and the source language
(`language_source_id`).

| Area | v0.8.21 and v0.8.22 | From v0.8.23 |
| --- | --- | --- |
| `publisher_original_title` and `place_original_title` | Not exported: `<publisher>` and `<place>` in the related item stay empty | Exported as `<publisher>` and `<placeTerm>` in the related item |
| Partial original-publication data, for example only `orig_title`, or only the source language | Exported | Unchanged: still exported |

In `v0.8.23`, a record without a source language still got the related item,
with the language `Unknown`; see [Changes in v0.8.24](#changes-in-v0824).

## Changes in v0.8.24

| Area | v0.8.23 | From v0.8.24 |
| --- | --- | --- |
| MODS for a record without a source language | A "Translation of" related item with the language `Unknown`, also when the record had no original-publication data | No `Unknown` language. Without any original-publication data and without a source language, there is no "Translation of" related item |
| Partial original-publication data, for example only `orig_title`, only `publisher_original_title` and `place_original_title`, or only the source language | Exported | Unchanged: still exported |

## Known issues

Behaviour in `v0.8.24` that clients should know about:

- **422 responses come in two formats.** Most use Laravel's validation format
  (`message`, `errors`). Invalid values such as HTML in `notes`, a file type
  that isn't allowed, invalid batch items, and `export_as=csv` use the
  envelope (`status`, `message`, `Error`).
- **CSV export is disabled** and returns HTTP 422.
- **Some export formats have unusual content types**, for example
  `application/text/plain` for RIS.

## Tested setup

The API was tested on 8 October 2026 with YARM `v0.8.14` on a clean
installation from the [Docker guide](installation/docker.md) (Laravel 12.69.3,
PHP 8.4.26, MySQL 8.4.11). `yarm:install` published the Sanctum migration, also
only once when run again and with `--force`, and `migrate` created the token
table. The reference-data tables used non-standard IDs (for example statuses
from 101, types from 205, languages from 9901), as in the
[Ubuntu ID test](installation/ubuntu.md#later-tests-on-the-same-server). Tests
used all nine user roles and a disabled account, with and without
`YARM_LOGIN_OBLIGATORY`.

Every endpoint in the [overview](#endpoint-overview) was called with valid and
invalid requests; the status codes, messages, permissions, PUT and PATCH
rules, batch results, search parameters, rate limits, and token expiry above
come from these requests. The behaviour of `v0.8.13` in
[Changes in v0.8.14](#changes-in-v0814) comes from the same tests on `v0.8.13`
on 7 October 2026.

On 12 October 2026 the same installation was updated to `v0.8.15` with the
[update guide](installation/update.md) and tested again: status visibility in
search and export for every role, the default status, and all status codes,
permissions, batch results, and file checks listed in
[Changes in v0.8.15](#changes-in-v0815). Rate limits, token expiry, and access
without a login were not tested again; `v0.8.15` doesn't change that code.

Later the same day the installation was updated to `v0.8.16` the same way, and
all `v0.8.15` checks and the batch change in
[Changes in v0.8.16](#changes-in-v0816) were run again.

On 14 October 2026 the checks were repeated on `v0.8.17`, on a second clean
installation from the Docker guide with the same non-standard IDs. It was set
up with `v0.8.16` on 12 October and updated to `v0.8.17` with the update
guide. All `v0.8.16` checks passed again, together with the changes in
[Changes in v0.8.17](#changes-in-v0817): edition validation on create, PUT,
PATCH, and in batch items, and the importer notes in RIS, JSON, and MODS
exports and in `showMods`. The [known issues](#known-issues) were checked on
`v0.8.17` too. Every `curl` example on this page was run on `v0.8.17` as
written, with only the IDs replaced, and the
[integration example](#example-a-complete-integration) ran unchanged. Export
and MODS without a token (`YARM_LOGIN_OBLIGATORY=false`) were also tested
again on `v0.8.17`.

Later on 14 October 2026 the same installation was updated from `v0.8.17` to
`v0.8.19` with the update guide. The `v0.8.17` checks, the known issues, every
`curl` example, the integration example, and export and MODS without a token
were run again on `v0.8.19` and passed. The HTML export in
[Changes in v0.8.19](#changes-in-v0819) was checked with `curl`, with and
without `output=browser`, and opened in a browser without a token
(`YARM_LOGIN_OBLIGATORY=false`).

The same day the installation was updated to `v0.8.20` the same way, and all
the checks above were run again and passed. For
[Changes in v0.8.20](#changes-in-v0820), `GET /api/refs/{id}` was called for
records with an importer note and an ordinary note, with only an importer
note, and with only an ordinary note; the stored notes were checked in the
database before and after reading and after changing other fields. Sending
the notes from `GET` back with PUT, PATCH, `batch-update`, and `batch-patch`
was tested too. The [HTML export in a browser](#html-export-in-a-browser) was
opened in Chromium logged in to the web interface as Admin, Website, Editor
(all records), and Author/Editor (own records), as an account waiting for
approval, and without a login, with and without `YARM_LOGIN_OBLIGATORY`. For
Website and Author/Editor (own records), a request with the referrer of
another site gave the same result. The server was `http://localhost:8080`;
HTTPS and a link on a website with its own domain were not tested.

On 15 October 2026 the installation was updated to `v0.8.21` the same way,
and all the checks above were run again and passed. For
[Changes in v0.8.21](#changes-in-v0821), a record with an importer note and a
Markdown note, and one with only an importer note, were read, changed, and
searched through every endpoint that returns references (create, `GET`, PUT,
PATCH, `batch-update`, `batch-patch`, search with and without pagination) and
exported as RIS, JSON, MODS, BibTeX, Endnote, ISI, and HTML; the stored notes
were checked in the database. The old export URL was opened in Chromium for
the same roles and situations as the HTML export in a browser. The MODS
version and `dateIssued` were checked in `showMods` and `export_as=mods`.

On 19 October 2026 the installation was updated from `v0.8.21` to `v0.8.23`
the same way, and all the checks above were run again and passed. For
[Changes in v0.8.23](#changes-in-v0823), five records were exported with
`showMods` and `export_as=mods`, once on `v0.8.21` and once on `v0.8.23`: one
without original-publication data, one with only `orig_title`, one with only
`publisher_original_title` and `place_original_title`, one with only the
source language, and one with all of them. The stored fields were checked with
`GET /api/refs/{id}`.

On 21 October 2026 the installation was updated from `v0.8.23` to `v0.8.24`
the same way, and all the checks above were run again and passed. For
[Changes in v0.8.24](#changes-in-v0824), the same five records were exported
with `showMods` and `export_as=mods`, once on `v0.8.23` and once on
`v0.8.24`. Rate limits and token expiry were last tested on `v0.8.14`; later
releases don't change that code.

Not tested: HTTPS, Elasticsearch (`es_update` and `es_cleanup` were always
`skipped`), and SQLite.
