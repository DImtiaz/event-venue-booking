<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SaveHall;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HallRequest;
use App\Models\Hall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class HallController extends Controller
{
    public function index(): Response
    {
        $halls = Hall::query()
            ->withCount(['bookings as upcoming_bookings_count' => fn ($q) => $q->active()->whereDate('event_date', '>=', today())])
            ->orderBy('name')
            ->get()
            ->map(fn (Hall $hall): array => [
                ...$this->present($hall),
                'upcoming_bookings_count' => $hall->upcoming_bookings_count,
            ]);

        return Inertia::render('admin/halls/index', ['halls' => $halls]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/halls/form', ['hall' => null, 'maxPhotos' => Hall::MAX_PHOTOS]);
    }

    public function store(HallRequest $request, SaveHall $save): RedirectResponse
    {
        $hall = $save->handle(new Hall, $request->hallData(), $this->uploads($request));

        $this->toast(__('Hall ":name" created.', ['name' => $hall->name]));

        return to_route('admin.halls.index');
    }

    public function edit(Hall $hall): Response
    {
        return Inertia::render('admin/halls/form', ['hall' => $this->present($hall), 'maxPhotos' => Hall::MAX_PHOTOS]);
    }

    public function update(HallRequest $request, Hall $hall, SaveHall $save): RedirectResponse
    {
        $save->handle($hall, $request->hallData(), $this->uploads($request));

        $this->toast(__('Hall ":name" updated.', ['name' => $hall->name]));

        return to_route('admin.halls.index');
    }

    public function destroy(Hall $hall): RedirectResponse
    {
        if ($hall->bookings()->active()->whereDate('event_date', '>=', today())->exists()) {
            $this->toast(__('This hall has upcoming bookings. Deactivate it instead.'), 'error');

            return back();
        }

        $hall->delete();

        $this->toast(__('Hall ":name" deleted.', ['name' => $hall->name]));

        return to_route('admin.halls.index');
    }

    /** @return array<string, mixed> */
    private function present(Hall $hall): array
    {
        return [
            'id' => $hall->id,
            'name' => $hall->name,
            'slug' => $hall->slug,
            'capacity' => $hall->capacity,
            'base_rent' => $hall->base_rent,
            'description' => $hall->description,
            'is_active' => $hall->is_active,
            'photos' => array_map(fn (string $path): array => [
                'path' => $path,
                'url' => Storage::disk('public')->url($path),
            ], $hall->photos ?? []),
        ];
    }

    /** @return list<UploadedFile> */
    private function uploads(HallRequest $request): array
    {
        /** @var list<UploadedFile> $files */
        $files = $request->file('photos', []);

        return $files;
    }
}
