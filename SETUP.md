# StickReel Studio setup

One path from a fresh checkout to a running studio. Commands are for Windows PowerShell. Run them from `stickreel-studio`.

## 1. Tools that must already be installed

Use the copies already on the machine. Do not install a second PHP, Node, FFmpeg, or Chromium.

| Tool | Needed | This machine |
| --- | --- | --- |
| PHP 8.3 or newer, with `pdo_sqlite` | Laravel | `C:\laragon\bin\php\php-8.4.3-Win32-vs17-x64\php.exe` |
| Composer | PHP packages | Composer 2 |
| Node.js and npm | Vue build and the renderer | Node 24 |
| FFmpeg and ffprobe | MP4 assembly | `C:\ffmpeg\ffmpeg-9.0.2-essentials_build\bin` |
| Google Chrome | Frame capture. Playwright uses the installed Chrome (`channel: chrome`) | Already installed |

`php`, `composer`, `node`, and `npm` must be on `PATH`. FFmpeg is not on `PATH`; the app reads the absolute paths in `.env`.

Check:

```powershell
php -v
composer -V
node -v
npm -v
```

## 2. Install PHP and JavaScript packages

```powershell
cd "D:\JSON CUT\stickreel-studio"
composer install
npm install
npm run build
cd renderer
npm install
cd ..
```

Do not run `npx playwright install chromium`. The renderer launches the Chrome already installed on the machine.

## 3. Environment and database

SQLite is the database. MySQL is not required.

```powershell
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database\database.sqlite | Out-Null
php artisan migrate
```

If `.env` and `database\database.sqlite` already exist, skip the copy and the `New-Item` line. Run `php artisan key:generate` only when `APP_KEY` is empty.

Edit `.env`:

```env
APP_NAME=StickReel
APP_URL=http://127.0.0.1:8765
DB_CONNECTION=sqlite
QUEUE_CONNECTION=database

GEMINI_API_KEY=your-key-here
GEMINI_MODEL=gemini-3.5-flash
GEMINI_INPUT_USD_PER_MILLION=0.30
GEMINI_OUTPUT_USD_PER_MILLION=2.50

FFMPEG_PATH=C:\ffmpeg\ffmpeg-9.0.2-essentials_build\bin\ffmpeg.exe
FFPROBE_PATH=C:\ffmpeg\ffmpeg-9.0.2-essentials_build\bin\ffprobe.exe
NODE_BINARY=node
```

`GEMINI_MODEL` must be the full Flash model, `gemini-3.5-flash`. A name containing `lite` is rejected. `gemini-2.5-flash` no longer works for new API keys.

The two USD values are estimates for the cost report. They are not sent to Google.

## 4. Prove the machine

```powershell
php artisan stickreel:check
```

Every line should say `OK`: Laravel, SQLite, the queue, FFmpeg, ffprobe, Node, Chrome, and the component API. If one line says `FAIL`, fix that tool before generating or rendering.

## 5. Run the studio

```powershell
php artisan serve --host=127.0.0.1 --port=8765
```

Open [http://127.0.0.1:8765](http://127.0.0.1:8765).

Leave that window open. Generate and Render drain the database queue inside the web request, so a separate `queue:work` process is not required. Those actions can take several minutes. Keep the tab open until the page comes back.

After changing Vue files, rebuild before refreshing:

```powershell
npm run build
```

## 6. Make a film in the browser

1. **New** — paste a script. Optionally attach narration audio. Save.
2. **Generate** — Gemini writes each scene as `draw(ctx, t)`. Pending cards say “Not generated yet” until this finishes. A red **SCENE ERROR** means that scene failed. The app retries a scene at most twice, then leaves the error visible.
3. Edit a scene’s narration or code on the card if you want. **Fix with AI** sends that scene back to Gemini.
4. **Approve storyboard** when the cards look right.
5. **Render draft** for a 1280×720 MP4, or **Render final** for 1920×1080. The file is stored under `storage\app\private\renders\{project id}\` and plays from the project page.

Generation logs are written to `storage\logs\video\{project id}\`.

## 7. Optional commands

Render one of the built-in reels without the browser. `hello` does not call Gemini. `mini`, `supermarket`, and `lucy` use the hand-written scene code already in the app.

```powershell
php artisan stickreel:film hello --profile=draft
php artisan stickreel:film supermarket --profile=draft
php artisan stickreel:film lucy --profile=draft
php artisan stickreel:film mini --profile=draft
```

`--profile=final` renders 1920×1080 and may step the frame rate up to 30 fps.

Tests:

```powershell
php artisan test
```

## 8. If a step fails

- **`php` or `composer` is not recognized.** Open a Laragon terminal, or add `C:\laragon\bin\php\php-8.4.3-Win32-vs17-x64` and Composer’s directory to `PATH`.
- **FFmpeg FAIL.** The paths in `.env` must be the `.exe` files, not the `bin` folder.
- **Chrome FAIL.** Install Google Chrome. Do not download Playwright’s Chromium.
- **`GEMINI_API_KEY is not set`.** Put the key in `.env` and request the page again. The running `php artisan serve` reads `.env` on each request.
- **`gemini-2.5-flash is no longer available`.** Set `GEMINI_MODEL=gemini-3.5-flash`.
- **The page looks unstyled or still shows an old error frame.** Run `npm run build`, then refresh.
