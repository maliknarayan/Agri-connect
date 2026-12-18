# Maharashtra location master data

`maharashtra_locations.csv` contains the administrative hierarchy used by the
location seeder:

- 36 districts
- 358 talukas
- 44,810 villages

Columns: `district,taluka,village`.

Source: Local Government Directory (LGD) village roster for Maharashtra
(state code 27), exported in
[vanga/india-local-government-directory](https://github.com/vanga/india-local-government-directory).
District, taluka and village names use the current official English names
(Ahilyanagar, Chhatrapati Sambhajinagar, Dharashiv). Mumbai City has no rural
talukas/villages in LGD, so it is included as a district without child rows.

The seeder is idempotent: existing rows are left untouched and missing rows are
inserted. Local/production seeding imports every district and village. To keep
automated tests fast, `phpunit.xml` sets `LOCATION_SEED_DISTRICTS=Pune,Nashik`
and `LOCATION_SEED_VILLAGES_PER_TALUKA=2`; `LocationTest` still validates the
full dataset totals from this CSV.
