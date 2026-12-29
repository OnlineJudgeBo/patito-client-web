# Patito Online Judge web client

English · [Español](README.es.md)

This is the website students use: problems, contests, submissions, rankings, profile and login. It is written in PHP and runs at <https://jv.umsa.bo>.

## Quick start

```bash
docker compose -f docker/compose.yml up --build
```

Open <http://localhost:8082/oj/>.

The container uses `docker/.env.example`. To mount another file:

```bash
PATITO_STARTER_ENV_FILE=./my-env.env \
  docker compose -f docker/compose.yml up --build
```

The test environment comes with these accounts:

| Role | User | Password |
| --- | --- | --- |
| Student | `patito` | `patito` |
| Administrator | `patitoAdmin` | `patitoAdmin` |

Do not use these accounts outside your local environment.

## Dependencies

`docker/compose.yml` starts only this website and its own demo MariaDB. It is enough to work on pages and basic flows.

To test the whole platform you also need:

- [`onlinejudgebo-admin-api`](https://github.com/OnlineJudgeBo/onlinejudgebo-admin-api) for the newer API routes;
- [`patito-sandbox-kernel`](https://github.com/OnlineJudgeBo/patito-sandbox-kernel) to judge submissions;
- [`patito-ide`](https://github.com/OnlineJudgeBo/patito-ide) to open the editor from a problem;
- [`patito-ide-lsp-server`](https://github.com/OnlineJudgeBo/patito-ide-lsp-server) for autocomplete in the IDE.

[`patito-production-deploy`](https://github.com/OnlineJudgeBo/patito-production-deploy) starts all of them together.

```bash
docker compose up -d --build
```

The website is at <http://localhost:8082/oj/>. Compose starts `patito-db` first and waits for its healthcheck.

## Environment variables

The application reads `.env.local` first and then `.env`.

| Variable | Use |
| --- | --- |
| `SITE_ID` | id of the current site |
| `APP_ENV` | environment, for example `development` or `production` |
| `APP_PREFIX_ROUTE` | path prefix of the website; usually `/oj` |
| `APP_DOMAIN` | public URL of the client |
| `APP_DOMAIN_ADMIN` | URL of the admin panel |
| `APP_DOMAIN_API` | URL of the API |
| `THEME_TEMPLATE` | active theme |
| `DB_HOST`, `DB_NAME` | MariaDB server and database name |
| `DB_USER`, `DB_PASS` | MariaDB credentials |
| `JWT_ISS`, `JWT_AUD` | issuer and audience shared with the API |
| `JWT_SECRET` | key used to sign tokens |
| `VIBE_IDE_BASE_URL` | public URL of Patito IDE |
| `VIBE_IDE_TOKEN_SECRET` | shared key used to open the IDE |
| `VIBE_IDE_TOKEN_TTL_SECONDS` | how long an IDE link is valid |

Email and Telegram are optional: `MAIL_USER_NAME`, `MAIL_PASSWORD`, `MAIL_SUBJECT`, `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` can stay empty if you do not use notifications.

Use different secrets in development and production.

## Themes

The views are in `PatitoOnlineJudge/Presentation/Views/`. The theme is chosen with:

```env
THEME_TEMPLATE=patito
```

The available themes are `patito`, `itboliviamar`, `juezvirtual` and `jvbo`.

## Project structure

```text
.
├── PatitoOnlineJudge/
│   ├── Config/              environment loading
│   ├── Core/
│   │   ├── Domain/          models and contracts
│   │   └── Application/     services
│   ├── Infrastructure/      repositories and integrations
│   └── Presentation/
│       ├── Controller/      HTTP controllers
│       ├── Middleware/      session and permissions
│       └── Views/           themes and modules
├── Legacy/                  old constants and translations
├── public/
│   ├── Routing/             routes
│   ├── assets/              CSS, JavaScript and images
│   └── index.php            website entry point
├── docker/
│   ├── .env.example        demo environment
│   └── compose.yml         local services
├── docs/                    screenshots and project history
├── composer.json
└── README.md
```

To work without Docker you need PHP, Composer and the MariaDB extensions:

```bash
composer install
composer dump-autoload
```

The web server document root must point to `public/`, not to the repository root.

## Project history

Patito started in 2012 at UMSA, for programming courses and competitive programming training. Since then it has gone through several stages of translation, adaptation, deployment and its own development.

The full history, the people involved and the timeline are in [`docs/HISTORY.md`](docs/HISTORY.md) (in Spanish).

## Screenshots

### Home

The home page shows the schedules, active contests and site news.

![Patito Online Judge home page](docs/home.png)

### Submission status

The list can be filtered by user, problem, language and result.

![Submission list and verdicts](docs/status.png)

### Patito IDE

From a problem you can open the editor, run test cases and submit the solution.

![Patito IDE code editor](docs/ide.png)

### Accepted submission

![Accepted submission confirmation](docs/ide-ac.png)

### LSP autocomplete

![Java autocomplete inside Patito IDE](docs/ide-lsp.png)

## License

Apache License 2.0.
