# REST API v1

Osnovna putanja `/api/v1`, format JSON. Uspjeh: `{"data": …, "error": null}`. Greška: `{"data": null, "error": {"message": "…", "fields": {…}}}`.
Promjene zahtijevaju prijavljenu sesiju i zaglavlje `X-CSRF-Token` (vrijednost meta oznake `csrf-token`).
Neobjavljene vijesti javni endpointi nikad ne vraćaju.

Statusi: 200 OK · 201 kreirano · 204 obrisano (bez tijela) · 400 neispravan unos · 401 nije prijavljen ·
403 nije dopušteno · 404 nije pronađeno · 415 pogrešan `Content-Type` · 500 greška poslužitelja · 502 RAWG nedostupan.

| Metoda i putanja | Ovlasti | Parametri / tijelo | Uspjeh | Greške |
|---|---|---|---|---|
| `GET /news` | javno | `page`, `category`, `q` | 200, popis + `meta` | nema |
| `GET /news/{id}` | javno | | 200, vijest | 404 |
| `POST /news` | urednik, admin | `title`*, `content`*, `category_id`*, `summary`, `status` | 201, `{"id": 12}` | 400, 401, 403, 415 |
| `PATCH /news/{id}` | autor, admin | bilo koje od polja iznad | 200, `{"id": 12}` | 400, 401, 403, 404, 415 |
| `DELETE /news/{id}` | autor, admin | | 204 | 401, 403, 404 |
| `GET /categories` | javno | | 200, popis | nema |
| `GET /games` | javno | `q`, `page` | 200, popis + `meta.fetched_at`, `meta.stale` | 502 |

\* obavezno. Pravila: `title` 1–200 znakova, `summary` najviše 300, `status` je `draft` ili `published`,
`category_id` mora postojati. Tijelo zahtjeva za `POST /news` opisano je u `docs/news.schema.json`.

## Primjer

```
POST /api/v1/news
Content-Type: application/json
X-CSRF-Token: <token>

{"title": "Nova ekspanzija", "content": "<p>Tekst</p>", "category_id": 1, "status": "draft"}
```

Odgovor `201`: `{"data": {"id": 12}, "error": null}`

Neispravan zahtjev (`400`): `{"data": null, "error": {"message": "Validation failed", "fields": {"title": "Title is required."}}}`