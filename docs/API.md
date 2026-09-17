# YARM HTTP API

YARM exposes JSON endpoints below `/api`. Reference, search, lookup, and file-changing endpoints use Laravel Sanctum bearer tokens and the same user permissions as the application.

Examples below assume:

```bash
export YARM_URL='https://yarm.example.org'
```

## Authentication

Request a token with HTTP Basic authentication using an enabled user's email address and password:

```bash
curl --request POST \
  --user 'user@example.org:password' \
  --header 'Accept: application/json' \
  "$YARM_URL/api/createToken"
```

A successful response includes `token` and `expiration date`. Creating a token deletes that user's older API tokens. Tokens expire after two hours; authenticated API activity refreshes the active token, and this can be requested explicitly with:

```bash
curl --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/keepAlive"
```

Store tokens as secrets and send them only over HTTPS. A disabled account receives `403`, and its active token is removed.

## Common headers

JSON requests should send:

```text
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>
```

API responses use HTTP status codes and a JSON envelope containing `status`, usually with `data` or `message`. Validation and permission errors may also contain an `Error` field.

## Endpoints

| Method | Path | Purpose |
| --- | --- | --- |
| `POST` | `/api/createToken` | Create a two-hour token using HTTP Basic credentials. |
| `GET` | `/api/keepAlive` | Extend the current token. |
| `POST` | `/api/refs` | Create a reference. |
| `GET` | `/api/refs/{id}` | Retrieve a reference with its related API fields. |
| `PUT` | `/api/refs/{id}` | Update a complete reference representation. |
| `PATCH` | `/api/refs/{id}` | Update supplied fields; name and identifier relations are merged. |
| `DELETE` | `/api/refs/{id}` | Delete a reference when the user has permission. |
| `POST` | `/api/refs/batch-update` | Apply full updates from a `refs` array. |
| `POST` | `/api/refs/batch-patch` | Apply partial updates from a `refs` array. |
| `GET` | `/api/search` | Search references using structured criteria. |
| `GET` | `/api/showTableStructure/{table}` | Describe an API-supported table. |
| `GET` | `/api/listContentTable/{table}` | List values from an API-supported table. |
| `POST` | `/api/fileUpload` | Upload a file for a reference. |
| `POST` | `/api/fileDelete` | Remove a reference file by ID or name. |
| `GET` | `/api/showMods/{fileId}` | Return MODS content for a file; this route is public. |

The package can contain web-interface and project-specific routes under `/api`; these are not part of the general integration API described here.

## Read a reference

```bash
curl --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/refs/123"
```

The returned `data` includes stored reference fields and relation projections such as `relNames`, `relGroups`, `relKeywords`, and `relIdentifiers`.

## Discover controlled values

Use the table endpoints to inspect the structure and available IDs before creating data:

```bash
curl --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  "$YARM_URL/api/listContentTable/types"
```

The content endpoint accepts YARM's controlled tables, such as `types`, `groups`, `languages`, `roles`, and `identifier_types`. Use the IDs returned by the target installation; do not assume seed IDs remain identical after local administration.

## Create a reference

At minimum, creation requires `type_id`, `title`, and `year`. A basic request is:

```bash
curl --request POST \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --data '{
    "type_id": 2,
    "title": "Example title",
    "year": "2026",
    "relGroups": [1]
  }' \
  "$YARM_URL/api/refs"
```

Use `GET /api/refs/{id}` on a representative record to learn the complete representation used by the installed version. Relation payloads are structured fields, not free text:

- `relGroups` contains group IDs.
- `relNames` groups people under bibliographic role names.
- `relKeywords` contains keyword objects.
- `relIdentifiers` contains identifier objects.

The authenticated user must have permission to create or modify the requested record and relations.

## Update semantics

Use `PATCH` when changing selected fields. Use `PUT` when sending the complete intended representation. Omitting a relation in a partial update leaves it alone; supplying empty or replacement collections can remove relationships according to the endpoint's update rules. Read the record after an update and test integration behavior against a non-production installation.

Batch requests use a top-level `refs` array. Each entry must contain the identity and fields required by the corresponding update operation. The response reports results for the individual entries.

## Search

The search endpoint accepts a `search` array of criteria. Each criterion contains `field`, `criterium`, and `term`. URL-encode nested query parameters in clients, for example:

```text
search[0][field]=title
search[0][criterium]=LIKE
search[0][term]=example
```

Supported fields and criteria depend on the installed YARM version and permissions. Build queries from values accepted by the web search form or confirm them in a test request before relying on them in an integration.

## Files

Upload files as `multipart/form-data` with `refId` and `file`. Optional fields include `comment` and `license`:

```bash
curl --request POST \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --form 'refId=123' \
  --form 'license=1' \
  --form 'comment=Source scan' \
  --form 'file=@document.pdf' \
  "$YARM_URL/api/fileUpload"
```

Delete a file with `refId` plus either `fileId` or `fileName`:

```bash
curl --request POST \
  --header "Authorization: Bearer $YARM_TOKEN" \
  --header 'Accept: application/json' \
  --header 'Content-Type: application/json' \
  --data '{"refId":123,"fileId":456}' \
  "$YARM_URL/api/fileDelete"
```

Upload extensions, storage, size limits, and permissions are controlled by the server configuration.

## Compatibility

Clients should tolerate additive response fields, rely on HTTP status codes, and avoid depending on database IDs that were not discovered from the target installation. Pin `yarm/yarm` in `composer.lock`, test API consumers before an upgrade, and document any local extensions separately.
