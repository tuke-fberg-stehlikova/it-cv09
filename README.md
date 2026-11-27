# cv09 – Dokončenie aplikácie

*(English version below)*

Teória, príklad krok za krokom a vzor sú na stránke predmetu: [Týždeň 10](https://beata.stehlikova.website.tuke.sk/it/10.html). Vzorová aplikácia beží na <https://sigma.tuke.sk/beata.stehlikova/it/ukazky/cv09/>. Toto cvičenie je za **2 body**.

Pravidlo: **každá tabuľka a každá relácia z tvojho dátového modelu funguje v prehliadači.** Dnes doplníš správu číselníkov pre admina (add / delete), pivot table s atribútmi vo formulári, v detaile a v transakcii, API pre každú tabuľku, `README.md` a hotovú aplikáciu v `it/projekt`.

## Terminológia

main entity = hlavná tabuľka; lookup table = číselník; pivot table = tabuľka väzby M:N (bez atribútov alebo s atribútmi, napr. množstvo a jednotka); record = riadok; admin = user s `role = 'admin'`; production = hotová aplikácia na sigma s `debug => false`. Všade, kde je vo vzore `recipes`, `categories`, `ingredients`, `units`, použi svoje tabuľky rovnakého typu.

## Úlohy

**Úloha 10.1: Repository cv09 z cv08.** Prijmi zadanie *cv09* ([link](https://classroom50.org/tuke-fberg-stehlikova/informacne-technologie-5k/assignments/cv09/accept?k=xzmai3oh)) a repository naklonuj do `~/web/it/cv09` podľa návodu [04 Odovzdávanie](https://beata.stehlikova.website.tuke.sk/navody/04-odovzdavanie.html). V termináli v Kubeflow:

```bash
cd ~/web/it
cp cv08/config.php cv08/config.example.php cv08/.gitignore cv08/.htaccess cv08/composer.json cv08/composer.lock cv08/index.php cv09/
cp -r cv08/sql cv08/src cv08/views cv09/
cd cv09
composer install
```

Upload Folder. Kontrola: `…/cv09/` funguje ako cv08. Commit a push: `cv09: štart`.

**Úloha 10.2: LookupController.** Vytvor `src/Controller/LookupController.php` podľa stránky. Do `BaseModel` pridaj `$fields`, `fields()` a `add()`; do modelu lookup table s viac stĺpcami nastav `$fields`. Do `BaseController` pridaj `requireAdmin()`. Každý controller číselníka prepíš na potomka `LookupController`. Kontrola: zoznamy číselníkov fungujú ako doteraz.

**Úloha 10.3: Pridanie a mazanie v číselníkoch.** Do `list.twig` pridaj formulár a tlačidlo *Zmazať* pre admina. Do `index.php` pridaj pre každý číselník route `POST /<lookup>` a `POST /<lookup>/{id}/delete`. Kontrola: admin pridá záznam do každého číselníka; zmazanie používanej hodnoty vráti hlášku; user dostane pri POST 403.

**Úloha 10.4: Čítanie pivot table s atribútmi.** Do modelu main entity pridaj `get<Pivot>(int $id)` (JOIN na lookup table + atribúty). V `show()` pošli výsledok do template, v `show.twig` vypíš tabuľku. Kontrola: detail ukazuje riadky zo seed dát.

**Úloha 10.5: Riadky vo formulári.** Do `form.twig` pridaj tabuľku riadkov (vyplnené + 3 prázdne) s poľami `<stĺpec>[]`. V `create()`, `edit()`, `store()`, `update()` pošli do template záznamy lookup table a riadky pivot table. Do controllera pridaj `read<Pivot>Rows()` a validáciu riadkov. Kontrola: pri úprave sú riadky vyplnené; chybné množstvo vráti hlášku.

**Úloha 10.6: Zápis v transakcii.** Do modelu pridaj `private function save<Pivot>(int $id, array $rows)` (DELETE + INSERT s atribútmi); `insert()` a `update()` dostanú parameter `array $rows = []` a zavolajú ju vnútri transakcie. Kontrola: zmeň množstvo, pridaj riadok, ulož; detail aj Adminer ukazujú nové riadky.

**Úloha 10.7: API pre main entity a každý číselník.** `ApiController` + route `GET /api/<lookup>` pre každý číselník; `show()` main entity vráti aj riadky pivot table s atribútmi. Kontrola: každá adresa vráti JSON.

**Úloha 10.8: Prenos s pomocou AI.** Pri 10.2–10.7 smieš použiť AI s presným zadaním (vzor promptu je na stránke). Každý vygenerovaný riadok musíš vedieť vysvetliť pri obhajobe.

**Úloha 10.9: README.md.** Napíš `README.md` podľa [README-sablona.md](https://beata.stehlikova.website.tuke.sk/it/README-sablona.md): čo aplikácia robí, dátový model (ER diagram + tabuľka typov), spustenie, účty, adresy, API, vlastné pravidlá (8.8, 9.8) a výsledok EXPLAIN (9.3). Kontrola: GitHub zobrazí README s diagramom.

**Úloha 10.10: Finálna aplikácia.** Commit a push. V Kubeflow `cd ~/web/it && rsync -a --exclude .git cv09/ projekt/`; v `projekt/config.php` nastav `'debug' => false`; Upload Folder priečinka `projekt`. Kontrola podľa Definition of Done celej aplikácie na stránke.

**Hodnotenie:** 2 body. Commit a push najneskôr do záverečnej obhajoby.

---

# cv09 – Finishing the application

Theory, a step-by-step example and the sample are on the course page: [Week 10](https://beata.stehlikova.website.tuke.sk/it/10.html). The sample application runs at <https://sigma.tuke.sk/beata.stehlikova/it/ukazky/cv09/>. This lab is worth **2 points**.

The rule: **every table and every relationship of your data model works in the browser.** Today you add lookup table management for the admin (add / delete), the pivot table with attributes in the form, in the detail and in a transaction, an API for every table, `README.md` and the finished application in `it/projekt`.

## Terminology

main entity = the main table; lookup table = a code list; pivot table = an M:N link table (without attributes or with attributes, e.g. amount and unit); record = a row; admin = a user with `role = 'admin'`; production = the finished application on sigma with `debug => false`. Wherever the sample has `recipes`, `categories`, `ingredients`, `units`, use your tables of the same type.

## Tasks

**Task 10.1: Repository cv09 from cv08.** Accept the assignment *cv09* ([link](https://classroom50.org/tuke-fberg-stehlikova/informacne-technologie-5k/assignments/cv09/accept?k=xzmai3oh)) and clone the repository into `~/web/it/cv09` following the guide [04 Submitting](https://beata.stehlikova.website.tuke.sk/navody/04-odovzdavanie.html). In the terminal in Kubeflow:

```bash
cd ~/web/it
cp cv08/config.php cv08/config.example.php cv08/.gitignore cv08/.htaccess cv08/composer.json cv08/composer.lock cv08/index.php cv09/
cp -r cv08/sql cv08/src cv08/views cv09/
cd cv09
composer install
```

Upload Folder. Check: `…/cv09/` works like cv08. Commit and push: `cv09: štart`.

**Task 10.2: LookupController.** Create `src/Controller/LookupController.php` following the page. Add `$fields`, `fields()` and `add()` to `BaseModel`; set `$fields` in the model of a lookup table with more columns. Add `requireAdmin()` to `BaseController`. Rewrite every lookup table controller as a child of `LookupController`. Check: the lookup table lists work as before.

**Task 10.3: Adding and deleting in lookup tables.** Add the form and the *Zmazať* button for the admin to `list.twig`. Add the routes `POST /<lookup>` and `POST /<lookup>/{id}/delete` for every lookup table to `index.php`. Check: the admin adds a record to every lookup table; deleting a used value returns a message; a user gets 403 on POST.

**Task 10.4: Reading the pivot table with attributes.** Add `get<Pivot>(int $id)` (JOIN to the lookup table + attributes) to the main entity model. In `show()` pass the result to the template, print a table in `show.twig`. Check: the detail shows the rows from the seed data.

**Task 10.5: Rows in the form.** Add a table of rows (filled + 3 empty) with the fields `<column>[]` to `form.twig`. In `create()`, `edit()`, `store()`, `update()` pass the lookup table records and the pivot table rows to the template. Add `read<Pivot>Rows()` and the row validation to the controller. Check: when editing, the rows are filled; a wrong amount returns a message.

**Task 10.6: Writing in a transaction.** Add `private function save<Pivot>(int $id, array $rows)` (DELETE + INSERT with attributes) to the model; `insert()` and `update()` get the parameter `array $rows = []` and call it inside the transaction. Check: change an amount, add a row, save; the detail and Adminer show the new rows.

**Task 10.7: An API for the main entity and every lookup table.** `ApiController` + a route `GET /api/<lookup>` for every lookup table; the main entity `show()` returns the pivot table rows with attributes too. Check: every address returns JSON.

**Task 10.8: Transfer with the help of AI.** In 10.2–10.7 you may use AI with a precise assignment (a sample prompt is on the page). You must be able to explain every generated line at the defence.

**Task 10.9: README.md.** Write `README.md` following [README-sablona.md](https://beata.stehlikova.website.tuke.sk/it/README-sablona.md): what the application does, the data model (ER diagram + a table of types), running it, accounts, addresses, API, own rules (8.8, 9.8) and the EXPLAIN result (9.3). Check: GitHub shows the README with the diagram.

**Task 10.10: The final application.** Commit and push. In Kubeflow `cd ~/web/it && rsync -a --exclude .git cv09/ projekt/`; in `projekt/config.php` set `'debug' => false`; Upload Folder of the folder `projekt`. Check against the Definition of Done of the whole application on the page.

**Grading:** 2 points. Commit and push by the final defence at the latest.
