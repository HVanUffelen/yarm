# YARM HTTP API

YARM has a JSON API below `/api` for applications that read and write
references: creating, reading, changing, and deleting references, searching,
listing controlled values, and uploading and deleting files.

This page describes the API as it works in YARM Core, tested against a clean
installation (see [Tested setup](#tested-setup)). Behaviour that is probably
not intended is listed under [Known issues](#known-issues).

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
- [Public endpoints](#public-endpoints)
- [Endpoint overview](#endpoint-overview)
- [Example: a complete integration](#example-a-complete-integration)
- [Compatibility and versioning](#compatibility-and-versioning)
- [Known issues](#known-issues)
- [Tested setup](#tested-setup)

## Before you start

- **Use HTTPS.** Tokens and passwords are sent in headers. YARM itself doesn't
  redirect HTTP to HTTPS; configure that in the web server.
- **The API needs Laravel Sanctum's table.** If `POST /api/createToken` fails
  with HTTP 500 and the message mentions `personal_access_tokens`, the
  installation was set up without it. Create it once in the application
  folder:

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

Exceptions: requests without a valid token return Laravel's
`{"message": "Unauthenticated."}`, the rate limiter returns a plain
HTTP 429, and `buildCustomExport` returns the export format itself.

Some client errors use unusual status codes, for example 403 for a
non-numeric ID and 404 for an invalid file. Check both the status code and
the message.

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
  "expiration date": "2026-10-07 14:36:21"
}
```

| Situation | Status | Message |
| --- | --- | --- |
| Wrong password, unknown user, or no credentials | 401 | `Authentification failed` |
| Empty email or password | 401 | `Email & Password does not match our records` |
| Disabled account | 401 | `Authentification failed` |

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
{ "status": 200, "message": "New expiration date token: 2026-10-07 14:36:22" }
```

Expired, deleted, or wrong tokens get HTTP 401 `{"message": "Unauthenticated."}`.

### Disabled accounts

If an account is disabled while it still has a token, the next request returns
HTTP 403 `{"status": 403, "message": "User account is disabled"}`, and the
token is deleted. Later requests return 401.

## Permissions

The API uses the same user roles as the web interface. The tests used the
roles Admin, Editor (own records), and Guest.

| Action | Who may do it |
| --- | --- |
| Create a token, list controlled values, read and search references | Every enabled user, including Guest |
| Create a reference | Every role except Guest and Website (see [Known issues](#known-issues)) |
| Change a reference (PUT, PATCH, batch) | Users with the update permission for that record: all records, own records, or group records |
| Delete a reference | Users with the delete permission for that record; group rules apply as in the web interface |
| Upload or delete files | Users with the matching permissions for that record, if file uploads are enabled (`YARM_UPLOAD_FILES`) |

A request without permission returns HTTP 403, for example
`{"status": 403, "message": "Error: Method not allowed, no permissions"}`.

## Rate limits

Requests to the token, MODS, and authenticated endpoints are limited:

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
    { "id": 209, "name": "Book Chapter", "updated_at": "2026-10-07T11:39:11.000000Z" },
    { "id": 210, "name": "Book Whole", "updated_at": "2026-10-07T11:39:11.000000Z" }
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
| `groups` | `relGroups` | `id`, `name` |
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

`GET /api/showTableStructure/refs` lists the fields of a reference:

```json
{ "status": 200, "data": ["id", "user_id", "modifier_id", "language_target_id", "...", "location"], "message": "Structure table refs" }
```

An unknown table returns HTTP 404 `Table not found`.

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

`relNames` contains every bibliographic role, most of them empty. A
non-numeric ID returns HTTP 403 `Error: Id has to be a number`.

### Create a reference

`POST /api/refs`. `title`, `year`, and `type_id` are required. Any field of the
reference table can be sent (see [Table structure](#table-structure));
fields that are not sent are left empty. `primarytxt` and `literature` default
to `"false"`.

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

Without `title`, `year`, or `type_id`:

```json
{ "status": 400, "message": "Error on saving ref", "Error": "Fields 'type_id', 'title', 'year' can't be null'" }
```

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
| Non-numeric ID | 403 | `Error: Id is not numeric!` |
| No permission | 403 | `Error: Method not allowed, no permissions` |
| Invalid values (HTML in `notes`) | 403 | `Error: Invalid values`, `Error`: `["The notes format is invalid."]` |
| `title`, `year`, or `type_id` set to `null` | 400 | `Error on saving ref` |

There is no `PATCH` route for batches: `PATCH /api/refs/batch-patch` is treated
as a single reference with the ID `batch-patch` and returns HTTP 403
`Error: Id is not numeric!`.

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
      { "index": 1, "id": 124, "success": false, "status": 500, "response": { "status": 500, "message": "Batch patch item failed with an exception.", "Error": "Call to a member function makeHidden() on null" } }
    ]
  },
  "message": "Batch patch completed"
}
```

- HTTP **200** if every item succeeded, **207** if at least one failed, also
  when all items failed. Check `success` for each item.
- Items are processed one by one. Items that succeeded stay changed even if
  others fail.
- An empty or missing `refs` list returns HTTP 400
  `Error: Invalid batch payload` with `Field 'refs' must be a non-empty array.`
- An item without a numeric `id` fails with
  `Each batch item must include a numeric 'id'.` and the batch returns 207.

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
| Non-numeric ID | 403 | `Error: Id is not numeric!` |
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

Search only accepts `GET`. Without criteria, it returns every reference.

### Criteria

Each entry of `search` has `field`, `criterium`, and `term`. All criteria must
match.

`field` is a field of the reference (see [Table structure](#table-structure))
or a bibliographic role such as `author` or `translator`.

| `criterium` | Meaning |
| --- | --- |
| `like` | Contains the term (wildcards are added automatically) |
| `not like` | Doesn't contain the term |
| `=`, `equal` | Exactly equal. For `year`, `year_original_title`, and `edition`, use `=`; `equal` finds nothing there |
| `!=`, `not equal`, `<>` | Not equal |
| `>`, `>=`, `<`, `<=` | Comparisons |
| `rlike` | Regular expression, for example `^Der .*` |
| `between` | For `year`, `year_original_title`, `edition`: range, with the term as `from-to`, for example `2000-2010` |
| `higher_than`, `higher_or_equal_to`, `lower_than`, `lower_or_equal_to` | For `year`, `year_original_title`, `edition` |

An unknown `criterium` is treated as `like`.

### Other parameters

| Parameter | Meaning |
| --- | --- |
| `sort1` ... `sort5` | Sort fields, for example `year`, `title`, `author`. Unknown fields are ignored. Without `sort1`, the installation's standard sort order is used |
| `desc1` ... `desc5` | `"1"` sorts the matching field in descending order |
| `pagination`, `limit`, `page` | `"pagination": "true"` returns page `page` with `limit` results per page (default 15) |
| `offset`, `limit` | Without pagination: skip `offset` results (counting from 0) and return `limit`. `limit` alone has no effect |
| `show_GroupRecords` | Only references of this group (a single group ID) |
| `library` | `primary` or `secondary`: only references marked or not marked as primary text (`primarytxt`) |
| `search_in` | Full-text options when the Elasticsearch package is installed |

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
| Unknown field | 500 | `Search: ERROR`, `Error`: `Invalid database query` |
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
| `ready4Phaedra` | No | `true` marks the file for transfer to PHAIDRA. It requires a licence other than "All rights reserved" |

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
| Unknown or missing `refId` | 404 | `Error getting ref`, `Missing refId or ref not found` |
| No file | 404 | `Error on upload`, `Missing File` |
| File type not allowed | 404 | `Error on upload`, `Filetype not allowed. Upload restricted to: ...` |
| `ready4Phaedra` without a suitable licence | 404 | `Error on upload`, `Missing license. If ready4phaidra = true, license can't be 'All rights reserved'` |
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
| Neither `fileId` nor `fileName` | 404 | `Error: File not found.`, `Missing name or id!` |
| Unknown file | 404 | `File not found.`, `File not in table` |
| `fileId` and `fileName` of different files | 404 | `File not found.`, `Filename not correct` |
| No permission for the reference | 403 | `No permission`, `Method not allowed or missing permissions` |

## Public endpoints

These endpoints work without a token:

### MODS for a file

`GET /api/showMods/{fileId}` returns the MODS XML of the reference that the
**file** with this ID belongs to. The ID is a file ID, not a reference ID.

```json
{ "status": 200, "data": "<modsCollection xmlns=\"http://www.loc.gov/mods/v3\">...</modsCollection>", "message": "" }
```

An unknown file returns HTTP 404 `Error: No data found`; a non-numeric ID
returns 403 `Error: File ID has to be a number!`.

### Export

`GET /api/buildCustomExport` exports references in a citation format. It is a
link target for the web interface and websites rather than part of the JSON
API, and it returns the export format directly, not the JSON envelope.

| Parameter | Meaning |
| --- | --- |
| `field`, `criterium`, `search` | One search criterion; repeat the three parameters for more criteria. They work like the [search criteria](#criteria) |
| `export_as` | `json`, `ris`, `bibtex`, `endnote`, `isi`, `mods`, `html`, `pdf`, `word`, `odt` |

```bash
curl "$YARM_URL/api/buildCustomExport?export_as=ris&field=title&criterium=like&search=Fisch"
```

Without a token, the export leaves out references with the status Denied and
references without a status. If nothing matches, the request fails with
HTTP 500 instead of returning an empty export, and `export_as=csv` redirects to
the start page (see [Known issues](#known-issues)). Some formats are returned
with unusual content types, for example `application/text/plain` for RIS.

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
| `GET` | `/api/showMods/{fileId}` | No | [MODS for a file](#mods-for-a-file) |
| `GET` | `/api/buildCustomExport` | No | [Export](#export) |

### Internal routes

These routes exist but are not part of the API. They can change without notice:

| Route | Used by |
| --- | --- |
| `GET /api/citationFetch_data` | The web interface (HTML for citation lists) |
| `GET /viafAutoSuggest`, `GET /viafGetDataWithId` | The web interface (VIAF lookups) |
| `GET /{sys_name}/export/buildCustomExport` | Older links; use `/api/buildCustomExport` |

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
works on any installation. It needs `curl` and `python3`.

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
  meanings, or different status codes, are listed in the changelog and the
  release notes. Fixes for the [known issues](#known-issues) can change
  status codes and permissions.
- **Deprecated** endpoints or fields are marked in the changelog first, and
  removed in a later release.
- [Internal routes](#internal-routes) are not covered by these rules.

To stay safe: pin the YARM version (`composer.lock`), test your client against
a copy before updating YARM, rely on status codes and field names rather than
message texts, and look up controlled-value IDs instead of storing them.

## Known issues

These behaviours were found while testing YARM `v0.8.13` and have been
reported to the maintainers. Fixes may change them.

- **Clean installations have no token table.** `createToken` returns HTTP 500
  until the Sanctum migration has been published and run (see
  [Before you start](#before-you-start)). The error response contains the raw
  database error.
- **Reading is not restricted by role.** Every user with a token, including
  Guest, can read every reference with `GET /api/refs/{id}` and
  `GET /api/search`.
- **Creating ignores the create permission.** Roles without the create
  permission, such as Editor (own records), can create references. Only Guest
  and Website are blocked.
- **`showTableStructure` accepts every table**, also `users` and
  `personal_access_tokens`. It only returns column names, not data.
- **The owner and the ID can be set by the client.** `user_id` sent with PUT or
  PATCH changes the record's owner, and `id` sent with create sets the new
  record's ID.
- **Unknown IDs return HTTP 500** instead of 404 for `GET`, `PUT`, and `PATCH`
  on `/api/refs/{id}`.
- **An empty title is accepted on update.** `"title": ""` with PUT or PATCH
  removes the title and returns 200; only `null` is rejected.
- **Public access without a token:** `GET /api/showMods/{fileId}` returns the
  record's metadata, and `GET /api/buildCustomExport` exports records, also
  when the installation requires a login (`YARM_LOGIN_OBLIGATORY=true`).
  `export_as=csv` redirects to the start page instead of exporting, and an
  export that matches nothing returns HTTP 500.
- **Status codes for client errors:** an unknown search field returns 500,
  invalid files return 404, and a batch item without `id` returns 207 instead
  of 400.
- **Search details:** `equal` finds nothing for `year`; use `=`.
  `show_GroupRecords` accepts only a single group ID, not a list.

## Tested setup

The API was tested on 7 October 2026 with YARM `v0.8.13` on a clean
installation from the [Docker guide](installation/docker.md) (Laravel 12.69.3,
PHP 8.4.26, MySQL 8.4.11), after publishing the Sanctum migration. The
reference-data tables used non-standard IDs (for example statuses from 101,
types from 205, languages from 9901), as in the
[Ubuntu ID test](installation/ubuntu.md#later-tests-on-the-same-server). Tests
used an Admin, an Editor (own records), a Guest, and a disabled user.

Every endpoint in the [overview](#endpoint-overview) was called with valid and
invalid requests; the status codes, messages, PUT and PATCH rules, batch
results, search parameters, rate limits, token expiry, and permission results
above come from these requests. Every `curl` example on this page was run as
written, with only the IDs replaced, and the
[integration example](#example-a-complete-integration) ran unchanged.

Not tested: HTTPS, Elasticsearch (`es_update` and `es_cleanup` were always
`skipped`), the Website role, the "Author/Editor" and group roles, and SQLite.
