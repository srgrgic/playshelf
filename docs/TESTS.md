# Testni scenariji

## Računi za testiranje

| Račun | Uloga | Koristi se za |
|---|---|---|
| saragrgic599@gmail.com | administrator | kategorije, korisnici, deaktivacija |
| peroperic@gmail.com | urednik | vijesti (dodavanje, uređivanje, brisanje) |
| testuser@gmail.com | korisnik | knjižnica, prijava, promjena lozinke |

## Scenariji

| ID | Scenarij | Očekivano | Prošlo |
|---|---|---|---|
| 1 | Kreiranje računa s prekratkom lozinkom (5 znakova) | "Password must be at least 8 characters.", neuspješna prijava| DA |
| 2 | Kreiranje računa s već iskorištenom e-mail adresom | "An account with this email already exists.", neuspješna prijava | DA |
| 3 | Uspješno kreiranje računa (nova adresa, lozinka 8+ znakova) | račun kreiran, prijavljen, uloga *korisnik* | DA |
| 4 | Prijava s neispravnom lozinkom | "Incorrect email or password.", neuspješna prijava | DA |
| 5 | Deaktivacija korisnika kao administrator | korisnik označen kao neaktivan nakon spremanja | DA |
| 6 | Prijava deaktiviranog računa | prijava ne uspije, ista poruka kao u 4 | DA |
| 7 | Promjena lozinke na profilu | "Password changed." | DA |
| 8 | Prijava novom lozinkom | prijava uspije | DA |
| 9 | Dodavanje vijesti (urednik) | vijest spremljena, vidi se na popisu | DA |
| 10 | Uređivanje vijesti (urednik) | promjene spremljene uz poruku "Article saved." | DA |
| 11 | Brisanje vijesti (urednik, uz potvrdu) | vijest uklonjena uz poruku "Article deleted." | DA |
| 12 | Urednik otvara vijest drugog autora za uređivanje | 403 | DA |
| 13 | Brisanje kategorije koja ima vijesti (admin) | "This category still contains articles and cannot be deleted." | DA |
| 14 | Pretraga vijesti bez rezultata | "No news matches your search." | DA |
| 15 | Ocjena igre u knjižnici upisana kao 11 | "Rating must be between 1 and 10." | DA |
| 16 | Posjetitelj otvara URL nacrta | 404 | DA |