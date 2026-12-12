<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Track;
use App\Services\TrackSdfGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TrackController extends Controller
{
    public function __construct(private readonly TrackSdfGenerator $sdfGenerator)
    {
    }
    public function index(): View
    {
        $tracks = Track::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.tracks.index', compact('tracks'));
    }

    public function create(): View
    {
        $track = new Track([
            'track_type' => 'raster',
            'width_mm' => 6000,
            'height_mm' => 3400,
            'line_width_mm' => 20,
            'sdf_max_mm' => 35,
            'is_visible' => true,
            'sort_order' => ((int) Track::max('sort_order')) + 1,
            'config_json' => [
                'starts' => [
                    ['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48', 'start' => ['x' => 300, 'y' => 300, 'heading' => 0]],
                    ['id' => 'blue', 'label' => 'Biru', 'color' => '#3b5bdb', 'start' => ['x' => 5700, 'y' => 300, 'heading' => M_PI]],
                ],
            ],
        ]);

        return view('admin.tracks.form', [
            'track' => $track,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$data, $sdfInfo] = $this->validateTrack($request);
        $track = Track::create($data);
        $extra = $sdfInfo ? " (SDF otomatis di-generate: {$sdfInfo['width']}×{$sdfInfo['height']} px)" : '';

        return redirect()
            ->route('admin.tracks.index')
            ->with('success', "Lintasan \"{$track->name}\" berhasil ditambahkan{$extra}.");
    }

    public function edit(Track $track): View
    {
        return view('admin.tracks.form', [
            'track' => $track,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Track $track): RedirectResponse
    {
        [$data, $sdfInfo] = $this->validateTrack($request, $track);
        $track->update($data);
        $extra = $sdfInfo ? " (SDF otomatis di-generate: {$sdfInfo['width']}×{$sdfInfo['height']} px)" : '';

        return redirect()
            ->route('admin.tracks.index')
            ->with('success', "Lintasan \"{$track->name}\" berhasil diperbarui{$extra}.");
    }

    public function toggle(Track $track): RedirectResponse
    {
        $track->update(['is_visible' => ! $track->is_visible]);
        $status = $track->is_visible ? 'ditampilkan (SHOW)' : 'disembunyikan (HIDDEN)';

        return back()->with('success', "Lintasan \"{$track->name}\" sekarang {$status}.");
    }

    public function destroy(Track $track): RedirectResponse
    {
        $name = $track->name;
        $track->delete();

        return redirect()
            ->route('admin.tracks.index')
            ->with('success', "Lintasan \"{$name}\" berhasil dihapus.");
    }

    private function validateTrack(Request $request, ?Track $existing = null): array
    {
        $rawSlug = trim((string) $request->input('slug', ''));
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('name', ''), '_');
        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('tracks', 'slug')->ignore($existing?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'track_type' => ['required', Rule::in(['raster', 'vector'])],
            'width_mm' => ['nullable', 'integer', 'min:500', 'max:30000'],
            'height_mm' => ['nullable', 'integer', 'min:500', 'max:30000'],
            'line_width_mm' => ['nullable', 'numeric', 'min:5', 'max:100'],
            'grid_mm' => ['nullable', 'numeric', 'min:0.5', 'max:10'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
            'sdf_file' => ['nullable', 'image', 'mimes:png', 'max:10240'],
            'starts_json' => ['nullable', 'string'],
            'finish_ax' => ['nullable', 'numeric'],
            'finish_ay' => ['nullable', 'numeric'],
            'finish_bx' => ['nullable', 'numeric'],
            'finish_by' => ['nullable', 'numeric'],
        ]);

        $imagePath = $existing?->image_path;
        $sdfPath = $existing?->sdf_path;
        $destDir = public_path('simulator/tracks');
        if (! is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $uploadedNewImage = false;
        $baseFileName = null;
        if ($request->hasFile('image_file')) {
            $ext = strtolower($request->file('image_file')->getClientOriginalExtension() ?: 'png');
            $baseFileName = $slug.'-'.time();
            $filename = $baseFileName.'.'.$ext;
            $request->file('image_file')->move($destDir, $filename);
            $imagePath = '/simulator/tracks/'.$filename;
            $uploadedNewImage = true;
        }

        $uploadedCustomSdf = false;
        if ($request->hasFile('sdf_file')) {
            $filename = ($baseFileName ?? ($slug.'-'.time())).'-sdf.png';
            $request->file('sdf_file')->move($destDir, $filename);
            $sdfPath = '/simulator/tracks/'.$filename;
            $uploadedCustomSdf = true;
        }

        $gridMm = (float) ($request->filled('grid_mm') ? $request->input('grid_mm') : ($existing?->config_json['gridMm'] ?? 2.0));
        $widthMm = $validated['width_mm'] ?? $existing?->width_mm;
        $heightMm = $validated['height_mm'] ?? $existing?->height_mm;

        // Auto-infer width_mm / height_mm from image pixels if left blank
        if ($validated['track_type'] === 'raster' && $imagePath && (! $widthMm || ! $heightMm)) {
            $absImg = public_path(ltrim($imagePath, '/'));
            $imgInfo = is_file($absImg) ? @getimagesize($absImg) : false;
            if ($imgInfo) {
                $widthMm = $widthMm ?: (int) round($imgInfo[0] * $gridMm);
                $heightMm = $heightMm ?: (int) round($imgInfo[1] * $gridMm);
            }
        }

        // Auto-generate SDF PNG in the exact same directory whenever a track image is uploaded
        // (without a custom sdf_file) or when admin ticks "regenerate_sdf"
        $sdfInfo = null;
        $shouldAutoGenerateSdf = $validated['track_type'] === 'raster'
            && $imagePath
            && ! $uploadedCustomSdf
            && ($uploadedNewImage || $request->boolean('regenerate_sdf') || ! $sdfPath);

        if ($shouldAutoGenerateSdf) {
            $absSource = public_path(ltrim($imagePath, '/'));
            if (is_file($absSource)) {
                $pathInfo = pathinfo($absSource);
                $sdfFilename = ($pathInfo['filename'] ?? ($slug.'-'.time())).'-sdf.png';
                $absSdfOutput = $pathInfo['dirname'].DIRECTORY_SEPARATOR.$sdfFilename;
                $sdfInfo = $this->sdfGenerator->generate(
                    $absSource,
                    $absSdfOutput,
                    (int) ($widthMm ?: 6000),
                    (int) ($heightMm ?: 3400),
                    $gridMm
                );
                $sdfPath = '/simulator/tracks/'.$sdfFilename;
            }
        }

        $cfg = $existing?->config_json ?? [];

        // Parse dynamic starts (supports 1, 2, 3, 4+ custom colors!)
        $startsRaw = json_decode((string) $request->input('starts_json', '[]'), true);
        $starts = [];
        if (is_array($startsRaw)) {
            foreach ($startsRaw as $idx => $item) {
                $label = trim((string) ($item['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $id = Str::slug((string) ($item['id'] ?? $label), '_');
                if ($id === '') {
                    $id = 'start_'.($idx + 1);
                }
                $color = (string) ($item['color'] ?? '#e11d48');
                if (! preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                    $color = '#e11d48';
                }
                $headingDeg = (float) ($item['heading_deg'] ?? 0);
                $entry = [
                    'id' => $id,
                    'label' => $label,
                    'color' => $color,
                    'start' => [
                        'x' => (float) ($item['x'] ?? 0),
                        'y' => (float) ($item['y'] ?? 0),
                        'heading' => deg2rad($headingDeg),
                    ],
                ];
                if (
                    isset($item['finish_ax'], $item['finish_ay'], $item['finish_bx'], $item['finish_by'])
                    && $item['finish_ax'] !== '' && $item['finish_ay'] !== ''
                    && $item['finish_bx'] !== '' && $item['finish_by'] !== ''
                ) {
                    $entry['finish'] = [
                        'a' => ['x' => (float) $item['finish_ax'], 'y' => (float) $item['finish_ay']],
                        'b' => ['x' => (float) $item['finish_bx'], 'y' => (float) $item['finish_by']],
                    ];
                }
                if (isset($item['waypoints']) && is_array($item['waypoints'])) {
                    $waypoints = [];
                    foreach ($item['waypoints'] as $wpIdx => $wp) {
                        if (! is_array($wp) || ! isset($wp['x'], $wp['y'])) {
                            continue;
                        }
                        $g = (int) ($wp['g'] ?? ($wpIdx + 1));
                        if ($g < 1) {
                            $g = $wpIdx + 1;
                        }
                        $r = (float) ($wp['r'] ?? 45);
                        $r = max(15, min(300, $r));
                        $waypoints[] = [
                            'g' => $g,
                            'x' => round((float) $wp['x'], 1),
                            'y' => round((float) $wp['y'], 1),
                            'r' => round($r, 1),
                        ];
                    }
                    if (count($waypoints) > 0) {
                        usort($waypoints, static fn (array $a, array $b): int => $a['g'] <=> $b['g']);
                        $entry['waypoints'] = $waypoints;
                    }
                }
                $starts[] = $entry;
            }
        }

        if (count($starts) > 0) {
            $cfg['starts'] = $starts;
            $cfg['start'] = $starts[0]['start'];
        } else {
            unset($cfg['starts']);
            if (! isset($cfg['start'])) {
                $cfg['start'] = ['x' => 300, 'y' => 300, 'heading' => 0];
            }
        }

        if ($request->filled('grid_mm')) {
            $cfg['gridMm'] = (float) $request->input('grid_mm');
        }

        // Optional finish line
        if ($request->filled(['finish_ax', 'finish_ay', 'finish_bx', 'finish_by'])) {
            $cfg['finish'] = [
                'a' => ['x' => (float) $request->input('finish_ax'), 'y' => (float) $request->input('finish_ay')],
                'b' => ['x' => (float) $request->input('finish_bx'), 'y' => (float) $request->input('finish_by')],
            ];
        } else {
            unset($cfg['finish']);
        }

        return [[
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'track_type' => $validated['track_type'],
            'image_path' => $validated['track_type'] === 'raster' ? $imagePath : null,
            'sdf_path' => $validated['track_type'] === 'raster' ? $sdfPath : null,
            'width_mm' => $widthMm,
            'height_mm' => $heightMm,
            'line_width_mm' => $validated['line_width_mm'] ?? 20,
            'sdf_max_mm' => 35,
            'config_json' => $cfg,
            'is_visible' => $request->boolean('is_visible'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ], $sdfInfo];
    }
}
