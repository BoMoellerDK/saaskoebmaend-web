# SaaS Købmænd – website

Website for podcasten **SaaS Købmænd**. Det lever på `saaskøbmænd.dk` (punycode
`xn--saaskbmnd-m3a9q.dk`) og er hostet på [Simply.com](https://www.simply.com).

Produktion kører **PHP 8.5** med `mbstring`, `SimpleXML` og `DOM`.
Pull requests testes på PHP 7.4, 8.4 og 8.5, så kompatibilitet med PHP 7.4
eller nyere bevares. Regressionstestene før deployment kører på PHP 8.5
som på produktion. PHP-versionen på webhotellet styres i Simply.coms kontrolpanel.

Sitet er et enkelt PHP-script uden database eller CMS: episoder hentes fra
podcastens RSS-feed, caches og renderes til HTML.

## Sådan virker det

- **`public_html/index.php`** er hele sitet. Det:
  - henter RSS-feedet (`https://anchor.fm/s/10eb99934/podcast/rss`),
  - matcher nye YouTube-videoer med episoder ved hjælp af titel, dato og varighed,
  - bygger en liste af episoder med titel, dato, varighed, beskrivelse, lyd-URL
    og cover-billede samt eventuel YouTube-video, thumbnail og visningstal,
  - laver pæne, æ/ø/å-fri "slugs" til hver episode (fx `63-den-bedste-til-...`),
  - renderer enten **forsiden** (liste over alle episoder), en **enkelt episode**,
    et **`sitemap.xml`**, eller en **404-side**.
- **`public_html/.htaccess`** sender alle URL'er gennem `index.php` (pæne URL'er
  uden `index.php`), undtagen rigtige filer/mapper.
- Episodebilledet pr. episode kommer fra feltet `itunes:image` i feedet.

### Ruter

| URL | Resultat |
|-----|----------|
| `/` | Forside med alle episoder |
| `/episode/{slug}` | Enkelt episode |
| `/guide/{slug}` | Guide til købmænd med spørgsmål og udvalgte episoder |
| `/vaert/anders-eiler` | Værts- og forfatterprofil for Anders Eiler |
| `/vaert/bo-moeller` | Værts- og forfatterprofil for Bo Møller |
| `/e/{nummer}` | Kort del-link → 301 til `/episode/{slug}` |
| `/sitemap.xml` | XML-sitemap (med billed-namespace) |
| `/llms.txt` | Dynamisk oversigt til AI-/GEO-crawlers (genereres fra feedet) |
| `/robots.txt` | Statisk fil – tillader søgemaskiner + AI-bots, linker til sitemap |
| `/favicon.ico` | Podcastcover som favicon i 16, 32, 48 og 96 px |
| alt andet | 404-side |

Gamle episode-URL'er bevares: det eksisterende slug-format er uændret, og hvis
en episodetitel senere ændres i RSS-feedet, bliver tidligere slugs med samme
episodenummer 301-redirectet til den aktuelle canonical URL. URL'er med en
afsluttende slash redirectes også til formen uden slash.

Guiderne i `data/listening-guides.php` henviser til episoder med deres
RSS-GUID. Sitet bygger links til de aktuelle kanoniske episode-URL’er. Titler,
indledninger og kapitler til udvalgte episoder ligger i `data/episode-editorial.php`,
og flerdelte serier er listet i `data/episode-series.php`.
Feltet `content` kan rette en beskrivelse med ødelagte afsnit i RSS.

Episodesider bruger kapitler fra `data/youtube-chapters.json`, som er knyttet
til YouTube-videoens id. Kapitler i `data/episode-editorial.php` har forrang.
Episodesider uden gemte kapitler viser automatisk gyldige tidskoder fra den
matchede YouTube-videos beskrivelse. En tom redaktionel kapitelliste slår
den automatiske visning fra for det pågældende afsnit.

### SEO & GEO

- **RSS-feedet caches** i `sys_get_temp_dir()` i 15 min., dog kun ét minut
  mandag kl. 06.55–07.15 dansk tid (inkl. sommer-/vintertid). Ved hvert
  sidebesøg vurderes cachealderen med den aktuelle grænse, så en cache fra
  før kl. 06.55 også opdateres hurtigere i udgivelsesvinduet. Hver gyldig hentning
  gemmes også atomisk i `data/podcast-rss-fallback.xml`, så sitet kan starte igen
  med alle episoder, selv hvis Anchor er nede og system-cachen er blevet slettet.
  Deployment-workflowet forsøger desuden at opdatere snapshot-filen lige før
  upload og beholder den eksisterende version, hvis hentningen er ugyldig.
- **YouTube-kataloget er permanent.** `data/youtube-catalog-seed.json` indeholder
  verificerede matches mellem RSS-episoder og deres hovedvideoer. Nye matches
  kræver en målt videovarighed, som afviger højst 4 % og højst 90 sekunder fra
  podcastens. Derefter bruges titel, eksplicit episodenummer og udgivelsesdato.
  Shorts og kendte ældre uploads sorteres fra. Nye matches og kendte metadata
  for migrerede seed-videoer gemmes i `data/youtube-catalog-runtime.json`,
  som ikke overskrives ved deployment.
  Ved et nyt match tjekkes én gang, om YouTube har `maxresdefault` (1280×720) eller
  `sddefault`, så nye afsnit ikke ender med den pixelerede `hqdefault` fra feedet.
  Kanalens videoside giver videovarigheder og kan finde uploads, der er faldet ud
  af Atom-feedet. Et manglende match vises med lydafspilleren. Værtsider og sitemap
  bruger kataloget, og samtidige forespørgsler til hver YouTube-kilde deler én
  opdatering. Efter en fejl venter en ny opdatering mindst et minut fra sidste forsøg.
- **Episodesiderne** indeholder YouTube-afspilleren i sidens HTML og linker til
  afsnittet på YouTube, Spotify og Apple Podcasts. De kendte platform-id'er
  ligger i `data/podcast-platform-episodes.json` og matches med RSS-GUID.
  For nye episoder bruges Spotifys episodelink fra RSS og et cachet Apple-opslag.
  Apple-knappen åbner podcasten, indtil episoden har et kendt Apple-id.
- **Forsidens topliste** matcher kanalens offentlige popularitetsliste med
  podcastafsnittene via YouTube-video-id og viser de fire med flest samlede
  visninger. Tallene caches i seks timer. Ved fejl bruges den seneste cache
  eller det medfølgende øjebliksbillede i `data/youtube-popular-views.json`.
- Hver side har **JSON-LD schema.org**: `PodcastSeries` på forsiden,
  `PodcastEpisode` + `AudioObject` + betinget `VideoObject` + `BreadcrumbList`
  på episode-sider, og `ProfilePage` + `Person` på værtsprofilerne.
- Komplet **Open Graph + Twitter Card** (inkl. `og:audio` og
  `article:published_time` på episoder).
- Synlig **brødkrummesti** og **"Flere episoder"** for intern linkbuilding.
- Værter, podcast-beskrivelse og platform-links sættes ét sted øverst i
  `index.php` (`$hosts`, `$site_name`, `$series_description`, `$platforms`) og
  genbruges i schema.org og `llms.txt`.
- Værtsportrætter ligger lokalt i `public_html/assets/hosts/`, og værternes egne
  websites og LinkedIn-profiler bruges både synligt og som `Person.sameAs`.

## Domæner

Sitet bruger flere domæner. Hver mappe i repoet svarer til en mappe på Simply's FTP:

| Mappe | Rolle |
|-------|-------|
| `public_html/` | Selve sitet (vises på `saaskøbmænd.dk`) |
| `saaskoebmaend.dk/` | **Del-domæne med korte ASCII-links** (se nedenfor) |
| `saaskobmaend.com/`, `saaskobmaend.dk/`, `saaskobmand.dk/`, `saaskoebmaend.com/` | 301-redirect til hovedsitet |

### Korte del-links (uden æ/ø/å)

Til deling på fx LinkedIn bruges ASCII-domænet **`saaskoebmaend.dk`**:

- `saaskoebmaend.dk/e/63` → den enkelte episode (slår nummeret op på hovedsitet)
- `saaskoebmaend.dk/spotify` → Spotify
- `saaskoebmaend.dk/apple` → Apple Podcasts
- `saaskoebmaend.dk/youtube` → YouTube

Disse styres af `saaskoebmaend.dk/.htaccess`. Vil du bruge et andet ASCII-domæne
som del-domæne, så flyt reglerne dertil og ret `$short_url` øverst i `index.php`.

På hver episode-side vises det korte link med en "Kopiér link"-knap.

## Cover art

Feedet indeholder kun ét billedfelt pr. episode (`itunes:image`). Når en episode
kan matches med YouTube, bruger sitet automatisk YouTubes 16:9-thumbnail til
video, episodekort og sociale previews. Hvis der ikke findes en YouTube-video,
vises RSS-coveret i en særlig lyd-fallback, og lydafspilleren fungerer uændret.
Spotifys eget custom episode-cover eksporteres **ikke** til RSS. Et bestemt
billede kan fortsat vælges med `$episode_image_overrides` øverst i `index.php`
(`episodenummer => billed-URL`).

## Episodenoter

Nye episodesider viser automatisk et kort uddrag fra RSS-beskrivelsen under
**Kort fortalt**. Redigerede noter har forrang.

`data/episode-notes.json` indeholder redigerede noter, knyttet til feedets
GUID. `lead` er resuméet, `moments` vælger kapitler efter startsekund, og
`topics` giver en emneliste til afsnit uden brugbare tidskoder. De
valgfrie felter `guide` og `next` angiver guidens slug og linktekst.
Brug `updated` (ÅÅÅÅ-MM-DD) til datoen for en væsentlig redaktionel ændring,
så episodens `lastmod` i sitemap afspejler den.

`php scripts/draft-episode-notes.php --limit=10` samler offentlige RSS-tekster,
YouTube-kapitler og kendte guidehenvisninger til de seneste episoder, der
mangler noter. For nye episoder bruger scriptet sitets offentlige videomatch
og leder efter tidskoder i YouTubes videobeskrivelse. Brug `--episode=90`
for en bestemt episode eller `--feed=data/podcast-rss-fallback.xml` for det
lokale RSS-snapshot. Jobbet **Forbered episodenoter** kører mandag morgen på
GitHubs standardbranch og kan også startes manuelt. Færdige noter og
eventuelle nye kapitler godkendes gennem en almindelig kodeændring.

## Logo og ikoner

Headeren og browserfanen bruger podcastens officielle cover fra RSS-feedet
i en 96×96 PNG. Faviconet findes også som ICO med fire størrelser. Apple
touch-ikonet og ikonerne i `site.webmanifest` bruger SK-mærket.

## Deployment

Push til `main` → GitHub Actions uploader automatisk til Simply via FTPS
(`.github/workflows/deploy.yml`). Workflowet kræver tre secrets i GitHub under
**Settings → Secrets and variables → Actions**:

- `FTP_SERVER` – FTP-host fra Simply
- `FTP_USERNAME` – FTP-brugernavn
- `FTP_PASSWORD` – FTP-kodeord

Repoets rod spejles til FTP-roden. `.git`, `.github`, `.context`, `tests` og
`README.md` uploades ikke. Workflowet kan også køres manuelt fra **Actions**-fanen.

Den permanente regressionstest kan køres lokalt med `bash tests/run-release.sh`.
Den kontrollerer bl.a. komplet HTML-output, alle RSS-episoder, redirects,
værtssider, sitemap, episode-specifikke Open Graph-data og katalog-prioritet.
RSS-cachetesten dækker udgivelsesvinduets grænser, sommer-/vintertid,
serverens tidszone, cachefornyelse og fallback ved feedfejl.
En syntetisk episode 73 tester desuden Atom-match, kanalside-fallback,
thumbnailbeskyttelse og runtime.

## Analytics

Sitet loader en OctoReports-tracking-pixel. Plausible er fjernet.
