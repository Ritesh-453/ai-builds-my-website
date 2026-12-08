#!/usr/bin/env bash
set -euo pipefail

ROOT="$(pwd)"
if [[ ! -f "$ROOT/artisan" || ! -f "$ROOT/composer.json" ]]; then
  echo "Run this script from the ai-builds-my-website project root (beside artisan)." >&2
  exit 1
fi

STAMP="$(date +%Y%m%d_%H%M%S)"
BACKUP=".deploy-prep-backup-${STAMP}"
mkdir -p "$BACKUP"
backup_file() {
  local file="$1"
  if [[ -f "$file" ]]; then
    mkdir -p "$BACKUP/$(dirname "$file")"
    cp -p "$file" "$BACKUP/$file"
  fi
}

for f in \
  app/Http/Controllers/BusinessController.php \
  app/Http/Controllers/BusinessWebsiteController.php \
  app/Services/Extraction/DocumentExtractionService.php \
  app/Services/Extraction/GeminiImageAnalysisService.php \
  resources/views/business-websites/edit.blade.php \
  resources/views/business-websites/show.blade.php \
  resources/views/business-websites/public.blade.php \
  config/filesystems.php routes/web.php bootstrap/app.php .env.example; do
  backup_file "$f"
done

# Keep deployment backups out of the Git commit.
if ! grep -q '^/.deploy-prep-backup-' .gitignore; then
  printf '\n# Local deployment preparation backups\n/.deploy-prep-backup-*/\n' >> .gitignore
fi

# Laravel's S3-compatible filesystem adapter is required for Cloudflare R2.
if ! grep -q 'league/flysystem-aws-s3-v3' composer.json; then
  composer require 'league/flysystem-aws-s3-v3:^3.0' --no-interaction
fi

python3 <<'PY'
from pathlib import Path
import re

# Save owner uploads on the private disk, local in development and R2 in production.
p = Path('app/Http/Controllers/BusinessController.php')
s = p.read_text()
old = '''$file->store("businesses/{$business->id}", 'local')'''
if old not in s:
    raise SystemExit('Could not find the expected business upload storage call in BusinessController.php; no further files were changed.')
s = s.replace(old, '''$file->store("businesses/{$business->id}", 'private')''', 1)
p.write_text(s)

# Use separate R2-backed private and public disks for documents and portfolio images.
p = Path('app/Http/Controllers/BusinessWebsiteController.php')
s = p.read_text()
s = s.replace("Storage::disk('public')", "Storage::disk('public_assets')")
s = s.replace("$image->storePublicly('business-websites/'.$business->id, 'public')", "$image->store('business-websites/'.$business->id, 'public_assets')")
p.write_text(s)

for name in ['resources/views/business-websites/edit.blade.php', 'resources/views/business-websites/show.blade.php', 'resources/views/business-websites/public.blade.php']:
    p = Path(name)
    s = p.read_text().replace("Storage::disk('public')", "Storage::disk('public_assets')")
    p.write_text(s)

# Add environment-driven private and public asset disks; local remains the default for development.
p = Path('config/filesystems.php')
s = p.read_text()
if "'public_assets' => [" not in s:
    marker = "        's3' => [\n            'driver' => 's3',"
    if marker not in s:
        raise SystemExit('Could not find the standard s3 disk in config/filesystems.php.')
    # Insert the two app-specific disks immediately before the existing s3 disk.
    add = r'''        'private' => [
            'driver' => env('PRIVATE_STORAGE_DRIVER', 'local'),
            'root' => storage_path('app/private'),
            'key' => env('R2_ACCESS_KEY_ID'),
            'secret' => env('R2_SECRET_ACCESS_KEY'),
            'region' => env('R2_REGION', 'auto'),
            'bucket' => env('R2_PRIVATE_BUCKET'),
            'endpoint' => env('R2_ENDPOINT'),
            'use_path_style_endpoint' => true,
            'throw' => true,
            'report' => false,
        ],

        'public_assets' => [
            'driver' => env('PUBLIC_STORAGE_DRIVER', 'local'),
            'root' => storage_path('app/public'),
            'url' => env('R2_PUBLIC_URL', rtrim(env('APP_URL', 'http://localhost'), '/').'/storage'),
            'key' => env('R2_ACCESS_KEY_ID'),
            'secret' => env('R2_SECRET_ACCESS_KEY'),
            'region' => env('R2_REGION', 'auto'),
            'bucket' => env('R2_PUBLIC_BUCKET'),
            'endpoint' => env('R2_ENDPOINT'),
            'use_path_style_endpoint' => true,
            'throw' => true,
            'report' => false,
        ],

'''
    s = s.replace(marker, add + marker, 1)
p.write_text(s)

# Document extraction now downloads a private object to a short-lived local temp file,
# because PDFParser, Poppler and Tesseract require a local filesystem path.
p = Path('app/Services/Extraction/DocumentExtractionService.php')
p.write_text(r'''<?php

namespace App\Services\Extraction;

use App\Models\BusinessDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use SplFileObject;
use Symfony\Component\Process\Process;

class DocumentExtractionService
{
    private const MAX_EXTRACTED_CHARACTERS = 80000;

    public function extract(BusinessDocument $document): array
    {
        $disk = Storage::disk('private');
        if (! $disk->exists($document->stored_path)) {
            throw new RuntimeException('Stored file is missing from private storage.');
        }

        $temporaryPath = tempnam(sys_get_temp_dir(), 'aiwb-document-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Could not create a temporary file for document extraction.');
        }

        try {
            $contents = $disk->get($document->stored_path);
            if (file_put_contents($temporaryPath, $contents) === false) {
                throw new RuntimeException('Could not copy the private upload to temporary extraction storage.');
            }
            return $this->extractFromPath($document, $temporaryPath);
        } finally {
            @unlink($temporaryPath);
        }
    }

    private function extractFromPath(BusinessDocument $document, string $path): array
    {
        $extension = strtolower(pathinfo($document->original_name, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return [
                'text' => null,
                'status' => 'asset_ready',
                'metadata' => [
                    'kind' => 'image_asset',
                    'note' => 'Image retained as a private website asset. OCR/visual interpretation is not performed in this extraction step.',
                ],
            ];
        }

        if ($extension === 'pdf') {
            $config = new Config();
            $config->setDecodeMemoryLimit(64 * 1024 * 1024);
            $parser = new Parser([], $config);
            $pdf = $parser->parseFile($path);
            $text = trim($pdf->getText());
            $pageCount = count($pdf->getPages());

            if ($text === '') {
                $ocr = $this->ocrPdf($path, $pageCount);
                $text = $ocr['text'];
                if ($text === '') {
                    throw new RuntimeException('PDF contains no selectable text and OCR found no readable text. The PDF may be blank, encrypted, low quality or use an unsupported language.');
                }
                return [
                    'text' => $this->limit($text),
                    'status' => 'completed',
                    'metadata' => [
                        'kind' => 'pdf', 'pages' => $pageCount, 'extraction_method' => 'ocr',
                        'ocr_engine' => 'tesseract', 'ocr_pages_processed' => $ocr['pages_processed'],
                        'ocr_page_limit' => 10, 'ocr_language' => 'eng',
                    ],
                ];
            }
            return [
                'text' => $this->limit($text),
                'status' => 'completed',
                'metadata' => ['kind' => 'pdf', 'pages' => $pageCount, 'extraction_method' => 'pdf_text_parser'],
            ];
        }

        if ($extension === 'csv') {
            $file = new SplFileObject($path, 'r');
            $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY);
            $file->setCsvControl(',', '"', '');
            $lines = [];
            foreach ($file as $row) {
                if (! is_array($row)) continue;
                $cells = array_map(static fn ($value) => trim((string) ($value ?? '')), $row);
                if (count(array_filter($cells, static fn ($value) => $value !== '')) > 0) $lines[] = implode(' | ', $cells);
                if (mb_strlen(implode("\n", $lines)) >= self::MAX_EXTRACTED_CHARACTERS) break;
            }
            $text = trim(implode("\n", $lines));
            if ($text === '') throw new RuntimeException('CSV file is empty or contains no readable rows.');
            return ['text' => $this->limit($text), 'status' => 'completed', 'metadata' => ['kind' => 'csv']];
        }

        if (in_array($extension, ['xls', 'xlsx'], true)) {
            $spreadsheet = IOFactory::load($path);
            $lines = [];
            $sheetNames = $spreadsheet->getSheetNames();
            foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                $lines[] = 'SHEET: '.$sheet->getTitle();
                foreach ($sheet->toArray(null, true, true, false) as $row) {
                    $cells = array_map(static fn ($value) => trim((string) ($value ?? '')), $row);
                    if (count(array_filter($cells, static fn ($value) => $value !== '')) > 0) $lines[] = implode(' | ', $cells);
                    if (mb_strlen(implode("\n", $lines)) >= self::MAX_EXTRACTED_CHARACTERS) break 2;
                }
            }
            $text = trim(implode("\n", $lines));
            if ($text === '') throw new RuntimeException('Spreadsheet contains no readable cells.');
            return ['text' => $this->limit($text), 'status' => 'completed', 'metadata' => ['kind' => 'spreadsheet', 'sheets' => $sheetNames]];
        }

        throw new RuntimeException('Unsupported file type for text extraction: '.($extension ?: 'unknown'));
    }

    private function ocrPdf(string $path, int $totalPages): array
    {
        $pagesToProcess = max(1, min($totalPages, 10));
        $temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aiwb-pdf-'.Str::uuid();
        if (! mkdir($temporaryDirectory, 0700, true) && ! is_dir($temporaryDirectory)) {
            throw new RuntimeException('Could not create a temporary directory for PDF OCR.');
        }
        try {
            $outputPrefix = $temporaryDirectory.DIRECTORY_SEPARATOR.'page';
            $render = new Process(['pdftoppm', '-f', '1', '-l', (string) $pagesToProcess, '-scale-to', '1800', '-png', $path, $outputPrefix]);
            $render->setTimeout(90);
            $render->run();
            if (! $render->isSuccessful()) {
                throw new RuntimeException('PDF page rendering failed. Check that Poppler (pdftoppm) is installed and the PDF is readable.');
            }
            $images = glob($outputPrefix.'-*.png') ?: [];
            natsort($images);
            $extractedPages = [];
            foreach ($images as $imagePath) {
                $ocr = new Process(['tesseract', $imagePath, 'stdout', '-l', 'eng', '--psm', '6']);
                $ocr->setTimeout(45);
                $ocr->run();
                if ($ocr->isSuccessful()) {
                    $pageText = trim($ocr->getOutput());
                    if ($pageText !== '') $extractedPages[] = $pageText;
                }
            }
            return ['text' => trim(implode("\n\n--- PAGE BREAK ---\n\n", $extractedPages)), 'pages_processed' => count($images)];
        } finally {
            foreach (glob($temporaryDirectory.DIRECTORY_SEPARATOR.'*') ?: [] as $temporaryFile) {
                if (is_file($temporaryFile)) @unlink($temporaryFile);
            }
            @rmdir($temporaryDirectory);
        }
    }

    private function limit(string $text): string
    {
        return mb_substr($text, 0, self::MAX_EXTRACTED_CHARACTERS);
    }
}
''')

# Image analysis reads private object bytes directly from the configured private disk.
p = Path('app/Services/Extraction/GeminiImageAnalysisService.php')
s = p.read_text()
s = s.replace("        $path = Storage::disk('local')->path($document->stored_path);\n        if (! is_file($path)) {\n            return ['success' => false, 'text' => null, 'error' => 'Stored image is missing.'];\n        }\n        if (filesize($path) > 4 * 1024 * 1024) {\n            return ['success' => false, 'text' => null, 'error' => 'Image exceeds the 4 MB visual-analysis limit; original asset is retained.'];\n        }\n", "        $disk = Storage::disk('private');\n        if (! $disk->exists($document->stored_path)) {\n            return ['success' => false, 'text' => null, 'error' => 'Stored image is missing.'];\n        }\n        $bytes = $disk->get($document->stored_path);\n        if (strlen($bytes) > 4 * 1024 * 1024) {\n            return ['success' => false, 'text' => null, 'error' => 'Image exceeds the 4 MB visual-analysis limit; original asset is retained.'];\n        }\n")
s = s.replace("            $bytes = file_get_contents($path);\n            if ($bytes === false) {\n                return ['success' => false, 'text' => null, 'error' => 'Could not read image bytes.'];\n            }\n\n", "")
p.write_text(s)

# Add minimal one-admin access gate for the prototype.
Path('app/Http/Middleware').mkdir(parents=True, exist_ok=True)
Path('app/Http/Middleware/AdminAccess.php').write_text(r'''<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('admin_authenticated', false)) {
            return redirect()->guest(route('admin.login'));
        }
        return $next($request);
    }
}
''')
Path('app/Http/Controllers/AdminAuthController.php').write_text(r'''<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (session('admin_authenticated')) {
            return redirect()->route('businesses.index');
        }
        return view('auth.admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:500'],
        ]);

        $key = 'admin-login:'.Str::lower($validated['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Too many attempts. Please try again in a minute.']);
        }

        $email = (string) config('admin.email');
        $password = (string) config('admin.password');
        $valid = $email !== '' && $password !== ''
            && hash_equals($email, $validated['email'])
            && hash_equals($password, $validated['password']);

        if (! $valid) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email' => 'The supplied credentials are incorrect.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('admin_authenticated', true);
        return redirect()->intended(route('businesses.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
''')
Path('config/admin.php').write_text("<?php\n\nreturn [\n    'email' => env('ADMIN_EMAIL'),\n    'password' => env('ADMIN_PASSWORD'),\n];\n")
Path('resources/views/auth').mkdir(parents=True, exist_ok=True)
Path('resources/views/auth/admin-login.blade.php').write_text(r'''<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin sign in | AI Builds My Website</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3f5fb;color:#172033;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;padding:20px}.card{width:min(420px,100%);background:white;border:1px solid #e3e8f1;border-radius:22px;padding:32px;box-shadow:0 20px 60px #18264a12}.mark{width:46px;height:46px;border-radius:14px;background:linear-gradient(135deg,#5756e8,#9285ff);display:grid;place-items:center;color:white;font-weight:900}.card h1{margin:22px 0 6px;font-size:26px;letter-spacing:-.04em}.muted{color:#667085;font-size:14px;line-height:1.6;margin:0 0 24px}label{display:block;font-size:12px;font-weight:800;margin:15px 0 7px}input{width:100%;padding:13px;border:1px solid #d7deea;border-radius:10px;font:inherit}button{width:100%;padding:14px;border:0;border-radius:11px;background:#5756e8;color:white;font-weight:800;margin-top:22px;cursor:pointer}.error{font-size:12px;color:#b42318;margin-top:6px}.foot{font-size:11px;color:#98a2b3;text-align:center;margin-top:20px}
    </style>
</head>
<body>
<div class="card">
    <div class="mark">AI</div>
    <h1>Welcome back</h1>
    <p class="muted">Sign in to manage your AI Builds My Website prototype.</p>
    <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <label for="email">Admin email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        @error('email')<div class="error">{{ $message }}</div>@enderror
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        @error('password')<div class="error">{{ $message }}</div>@enderror
        <button type="submit">Sign in</button>
    </form>
    <div class="foot">Private prototype admin area</div>
</div>
</body>
</html>
''')

# Keep all builder routes behind the single-admin gate; public published websites remain public.
Path('routes/web.php').write_text(r'''<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessResearchController;
use App\Http\Middleware\AdminAccess;
use Illuminate\Support\Facades\Route;

Route::get('/admin/login', [AdminAuthController::class, 'show'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1')->name('admin.login.submit');

// Published customer websites are intentionally accessible without admin login.
Route::get('/sites/{slug}', [\App\Http\Controllers\PublicWebsiteController::class, 'show'])
    ->where('slug', '[A-Za-z0-9-]+')->name('public.websites.show');

Route::middleware(AdminAccess::class)->group(function () {
    Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
    Route::redirect('/', '/businesses');
    Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
    Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
    Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
    Route::get('/businesses/{business}', [BusinessController::class, 'show'])->whereNumber('business')->name('businesses.show');
    Route::post('/businesses/{business}/research', [BusinessResearchController::class, 'run'])->whereNumber('business')->name('businesses.research');

    Route::post('/businesses/{business}/facts/extract', [\App\Http\Controllers\BusinessFactController::class, 'extract'])
        ->whereNumber('business')->name('businesses.facts.extract');
    Route::post('/businesses/{business}/facts/{fact}/review', [\App\Http\Controllers\BusinessFactController::class, 'review'])
        ->whereNumber('business')->whereNumber('fact')->name('businesses.facts.review');

    Route::get('/businesses/{business}/website', [\App\Http\Controllers\BusinessWebsiteController::class, 'show'])
        ->name('businesses.website.show');
    Route::post('/businesses/{business}/website/generate', [\App\Http\Controllers\BusinessWebsiteController::class, 'generate'])
        ->name('businesses.website.generate');
    Route::get('/businesses/{business}/website/edit', [\App\Http\Controllers\BusinessWebsiteController::class, 'edit'])
        ->name('businesses.website.edit');
    Route::put('/businesses/{business}/website', [\App\Http\Controllers\BusinessWebsiteController::class, 'update'])
        ->name('businesses.website.update');
    Route::post('/businesses/{business}/website/publish', [\App\Http\Controllers\BusinessWebsiteController::class, 'publish'])
        ->name('businesses.website.publish');
    Route::post('/businesses/{business}/website/unpublish', [\App\Http\Controllers\BusinessWebsiteController::class, 'unpublish'])
        ->name('businesses.website.unpublish');
});
''')

# Laravel 13 middleware alias and reverse-proxy trust for Render's HTTPS proxy.
p = Path('bootstrap/app.php')
s = p.read_text()
if 'use App\\Http\\Middleware\\AdminAccess;' not in s:
    s = s.replace('use Illuminate\\Foundation\\Application;\n', 'use App\\Http\\Middleware\\AdminAccess;\nuse Illuminate\\Foundation\\Application;\n', 1)
s = s.replace('''    ->withMiddleware(function (Middleware $middleware): void {
        //
    })''', '''    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin.access' => AdminAccess::class]);
        $middleware->trustProxies(at: '*');
    })''')
p.write_text(s)

# Add sessions table for stable database-backed admin sessions on the ephemeral Render filesystem.
migration = Path('database/migrations/2026_12_08_190000_create_sessions_table.php')
if not migration.exists():
    migration.write_text(r'''<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sessions')) return;
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
''')

# Add example production variables without inserting secrets.
p = Path('.env.example')
s = p.read_text()
block = '''\n# Production hosting (set real values in Render, never commit secrets)\nADMIN_EMAIL=admin@example.com\nADMIN_PASSWORD=replace-with-a-long-random-password\nSESSION_DRIVER=database\nSESSION_LIFETIME=120\nCACHE_STORE=database\nLOG_CHANNEL=stderr\nPRIVATE_STORAGE_DRIVER=local\nPUBLIC_STORAGE_DRIVER=local\nR2_ACCESS_KEY_ID=\nR2_SECRET_ACCESS_KEY=\nR2_REGION=auto\nR2_ENDPOINT=\nR2_PRIVATE_BUCKET=\nR2_PUBLIC_BUCKET=\nR2_PUBLIC_URL=\n'''
if 'ADMIN_PASSWORD=replace-with-a-long-random-password' not in s:
    p.write_text(s.rstrip() + block)

# Apache virtual host and container entrypoint files.
Path('deploy').mkdir(exist_ok=True)
Path('deploy/000-default.conf').write_text('''<VirtualHost *:80>\n    ServerName localhost\n    DocumentRoot /var/www/html/public\n    <Directory /var/www/html/public>\n        AllowOverride All\n        Require all granted\n        Options FollowSymLinks\n    </Directory>\n    ErrorLog ${APACHE_LOG_DIR}/error.log\n    CustomLog ${APACHE_LOG_DIR}/access.log combined\n</VirtualHost>\n''')
Path('deploy/entrypoint.sh').write_text('''#!/bin/sh\nset -eu\nPORT="${PORT:-10000}"\nif [ -n "${RENDER_EXTERNAL_URL:-}" ]; then export APP_URL="${RENDER_EXTERNAL_URL}"; fi\nsed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf\nsed -i "s/<VirtualHost \\*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf\nmkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache\nchown -R www-data:www-data storage bootstrap/cache\nphp artisan package:discover --ansi\nphp artisan migrate --force\nphp artisan config:cache\nphp artisan route:cache\nphp artisan view:cache\nexec apache2-foreground\n''')
Path('deploy/entrypoint.sh').chmod(0o755)

Path('Dockerfile').write_text('''# Build Vite assets separately so the runtime image contains only production assets.\nFROM node:22-bookworm-slim AS frontend\nWORKDIR /app\nCOPY package*.json ./\nRUN npm ci\nCOPY resources ./resources\nCOPY vite.config.js ./\nCOPY public ./public\nRUN npm run build\n\nFROM php:8.5-apache\nRUN apt-get update && apt-get install -y --no-install-recommends \\\n    ca-certificates git unzip zip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev \\\n    libfreetype6-dev libxml2-dev libonig-dev zlib1g-dev poppler-utils tesseract-ocr \\\n    && docker-php-ext-configure gd --with-freetype --with-jpeg \\\n    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring bcmath intl gd zip exif pcntl dom simplexml xml xmlreader xmlwriter \\\n    && a2enmod rewrite headers \\\n    && rm -rf /var/lib/apt/lists/*\n\nCOPY --from=composer:2 /usr/bin/composer /usr/bin/composer\nWORKDIR /var/www/html\nCOPY composer.json composer.lock ./\nRUN composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts\nCOPY . .\nCOPY --from=frontend /app/public/build ./public/build\nCOPY deploy/000-default.conf /etc/apache2/sites-available/000-default.conf\nCOPY deploy/entrypoint.sh /usr/local/bin/laravel-entrypoint\nRUN chmod +x /usr/local/bin/laravel-entrypoint \\\n    && composer dump-autoload --no-dev --classmap-authoritative --no-scripts \\\n    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \\\n    && chown -R www-data:www-data storage bootstrap/cache\nENV PORT=10000\nEXPOSE 10000\nCMD ["/usr/local/bin/laravel-entrypoint"]\n''')

Path('.dockerignore').write_text('''.git\n.github\n.env\n.env.*\n!.env.example\n/vendor\n/node_modules\n/public/hot\n/storage/app/private/**\n/storage/app/public/**\n/.step*-backup-*/\n/deploy-prep-backup-*/\n/step*.sh\n/tests\n.phpunit.cache\n''')

# Render Blueprint: creates the free Docker web service; credentials are added in Render dashboard.
Path('render.yaml').write_text('''services:\n  - type: web\n    name: ai-builds-my-website\n    runtime: docker\n    plan: free\n    dockerfilePath: ./Dockerfile\n    dockerContext: .\n    healthCheckPath: /up\n    envVars:\n      - key: APP_ENV\n        value: production\n      - key: APP_DEBUG\n        value: "false"\n      - key: APP_KEY\n        generateValue: true\n      - key: LOG_CHANNEL\n        value: stderr\n      - key: SESSION_DRIVER\n        value: database\n      - key: SESSION_SECURE_COOKIE\n        value: "true"\n      - key: CACHE_STORE\n        value: database\n      - key: DB_CONNECTION\n        value: mysql\n      - key: DB_PORT\n        value: "4000"\n      - key: MYSQL_ATTR_SSL_CA\n        value: /etc/ssl/certs/ca-certificates.crt\n      - key: PRIVATE_STORAGE_DRIVER\n        value: s3\n      - key: PUBLIC_STORAGE_DRIVER\n        value: s3\n      - key: R2_REGION\n        value: auto\n      - key: ADMIN_EMAIL\n        sync: false\n      - key: ADMIN_PASSWORD\n        sync: false\n      - key: DB_HOST\n        sync: false\n      - key: DB_DATABASE\n        sync: false\n      - key: DB_USERNAME\n        sync: false\n      - key: DB_PASSWORD\n        sync: false\n      - key: R2_ACCESS_KEY_ID\n        sync: false\n      - key: R2_SECRET_ACCESS_KEY\n        sync: false\n      - key: R2_ENDPOINT\n        sync: false\n      - key: R2_PRIVATE_BUCKET\n        sync: false\n      - key: R2_PUBLIC_BUCKET\n        sync: false\n      - key: R2_PUBLIC_URL\n        sync: false\n      - key: GEMINI_API_KEY\n        sync: false\n      - key: TAVILY_API_KEY\n        sync: false\n''')
PY

# Validate the PHP files that were changed/added.
php -l app/Http/Controllers/AdminAuthController.php
php -l app/Http/Middleware/AdminAccess.php
php -l app/Services/Extraction/DocumentExtractionService.php
php -l app/Services/Extraction/GeminiImageAnalysisService.php
php -l config/filesystems.php
php -l routes/web.php
php -l bootstrap/app.php
php -l database/migrations/2026_12_08_190000_create_sessions_table.php
php artisan route:clear
php artisan config:clear
php artisan route:list --path=admin
php artisan route:list --path=sites

echo
echo "Deployment preparation installed."
echo "Backup: $BACKUP"
echo "Next: git status --short && git add . && git commit -m 'Prepare Laravel app for free Render deployment' && git push"
