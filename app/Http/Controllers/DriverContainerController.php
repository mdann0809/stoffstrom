<?php

namespace App\Http\Controllers;

use App\Enums\ContainerStatus;
use App\Exceptions\ContainerOccupiedException;
use App\Models\Charge;
use App\Models\Container;
use App\Models\ContainerPhoto;
use App\Services\ContainerService;
use App\Services\DocumentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Container-Bereich für Fahrer (Kap. 6.4), fürs Handy optimiert.
 * Zugriff: Fahrer und Vollzugriff (Gate "container"). Fahrer sehen von der Charge nur
 * Nr., Material, AVV, gefährlich ja/nein, Ziel, Kunde/Baustelle mit #-Nummer.
 */
class DriverContainerController extends Controller
{
    private const WITH = [
        'currentOccupancy.charge.customer', 'currentOccupancy.charge.constructionSite',
        'currentOccupancy.charge.wasteCode',
        'currentOccupancy.charge.disposalSite',
    ];

    public function index(Request $request): View
    {
        $all = Container::with(self::WITH)->where('is_active', true)->ordered()->get();

        $filter = $request->query('filter');
        $status = ContainerStatus::filters()[$filter] ?? null;
        $search = trim((string) $request->query('suche'));

        $containers = $all
            ->when($status, fn ($c) => $c->where('status', $status))
            ->when($search !== '', fn ($c) => $c->filter(function (Container $container) use ($search) {
                $charge = $container->currentOccupancy?->charge;
                $haystack = mb_strtolower(implode(' ', [
                    $container->number, $container->location, $container->notes,
                    $charge?->number, $charge?->material,
                    $charge?->siteLabel(), $charge?->customer->nameWithNumber(),
                ]));

                return str_contains($haystack, mb_strtolower(ltrim($search, '#')));
            }));

        return view('fahrer.index', [
            'containers' => $containers->values(),
            'counts' => [
                'alle' => $all->count(),
                'belegt' => $all->where('status', ContainerStatus::Occupied)->count(),
                'frei' => $all->where('status', ContainerStatus::Free)->count(),
                'kunde' => $all->where('status', ContainerStatus::AtCustomer)->count(),
            ],
            'filter' => $status ? $filter : 'alle',
            'search' => $search,
        ]);
    }

    public function show(Container $container): View
    {
        $container->load([...self::WITH, 'currentOccupancy.photos', 'currentOccupancy.startedBy', 'notesUpdatedBy', 'events.user']);
        $charge = $container->currentOccupancy?->charge;

        return view('fahrer.show', [
            'container' => $container,
            'charge' => $charge,
            'otherContainers' => $charge ? array_values(array_diff(ContainerService::openContainerNumbers($charge), [$container->number])) : [],
            'events' => $container->events->take(15),
        ]);
    }

    public function create(Container $container): View|RedirectResponse
    {
        if ($container->status === ContainerStatus::Occupied) {
            return redirect()->route('fahrer.container', $container)->with('status', 'Der Container ist schon belegt. Erst „Entleert – freigeben“.');
        }

        return view('fahrer.belegen', [
            'container' => $container,
            'charges' => ContainerService::selectableCharges(),
        ]);
    }

    public function store(Request $request, Container $container): RedirectResponse
    {
        if ($container->status === ContainerStatus::Occupied) {
            return redirect()->route('fahrer.container', $container)
                ->withErrors(['charge' => "Container {$container->number} ist schon belegt. Erst „Entleert – freigeben“."]);
        }

        $selectable = ContainerService::selectableCharges()->pluck('id')->map(fn ($id) => (string) $id)->all();
        $data = $request->validate([
            'charge' => ['required', Rule::in([...$selectable, 'unbekannt'])],
            'location' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            ...$this->photoRules(),
        ], [
            'charge.required' => 'Bitte eine Charge wählen oder „Charge unbekannt“.',
            'charge.in' => 'Diese Charge kann nicht gewählt werden.',
            ...$this->photoMessages(),
        ]);

        $charge = $data['charge'] === 'unbekannt' ? null : Charge::findOrFail($data['charge']);
        try {
            ContainerService::occupy($container, $charge, $data['location'] ?? null, $request->file('photos', []), $data['note'] ?? null);
        } catch (ContainerOccupiedException $e) {
            // Jemand anderes war schneller
            return redirect()->route('fahrer.container', $container)->withErrors(['charge' => $e->getMessage()]);
        }

        return redirect()->route('fahrer.container', $container)->with('status', $charge
            ? "Container {$container->number} ist jetzt belegt mit {$charge->number}."
            : "Container {$container->number} ist belegt. Das Büro ordnet die Charge zu.");
    }

    /** "Entleert – Container freigeben" */
    public function release(Container $container): RedirectResponse
    {
        if ($container->status !== ContainerStatus::Occupied) {
            return redirect()->route('fahrer.container', $container)->with('status', "Container {$container->number} ist schon frei.");
        }
        $result = ContainerService::release($container);

        $message = "Container {$container->number} ist wieder frei.";
        if ($result['charge'] && $result['remaining']) {
            $message .= " Charge {$result['charge']->number}: Container ".implode(', ', $result['remaining']).' noch belegt.';
        } elseif ($result['disposed']) {
            $message .= " Das war der letzte Container von {$result['charge']->number} – die Charge steht jetzt auf „Entsorgt“, das Büro bekommt eine Nachricht.";
        } elseif ($result['charge'] && $result['otherLocations']) {
            $message .= " Das war der letzte Container von {$result['charge']->number}. Die Charge liegt aber noch hier: ".implode(', ', $result['otherLocations']).' – sie bleibt offen.';
        }

        return redirect()->route('fahrer.container', $container)->with('status', $message);
    }

    /** Formular "Leer beim Kunden abstellen" (Standort + kurze Notiz) */
    public function atCustomerForm(Container $container): View|RedirectResponse
    {
        if ($container->status !== ContainerStatus::Free) {
            return redirect()->route('fahrer.container', $container)->with('status', "Container {$container->number} ist nicht frei.");
        }

        return view('fahrer.aktion', [
            'container' => $container,
            'title' => 'Leer beim Kunden abstellen',
            'action' => route('fahrer.beimkunden', $container),
            'locationLabel' => 'Wo abgestellt?',
            'locationPlaceholder' => 'z. B. Baustelle Kirchfeld',
            'notePlaceholder' => 'z. B. geplant: Bauschutt, Abholung KW 49',
            'button' => 'Leer beim Kunden abgestellt',
        ]);
    }

    public function atCustomer(Request $request, Container $container): RedirectResponse
    {
        if ($container->status !== ContainerStatus::Free) {
            return redirect()->route('fahrer.container', $container)->with('status', "Container {$container->number} ist nicht frei.");
        }
        $data = $this->validateAction($request);
        ContainerService::placeAtCustomer($container, $data['location'] ?? null, $data['note'] ?? null);

        return redirect()->route('fahrer.container', $container)->with('status', "Container {$container->number}: leer beim Kunden.");
    }

    /** Formular "Leer zurückgeholt" (Standort + kurze Notiz) */
    public function returnForm(Container $container): View|RedirectResponse
    {
        if ($container->status !== ContainerStatus::AtCustomer) {
            return redirect()->route('fahrer.container', $container)->with('status', "Container {$container->number} steht nicht beim Kunden.");
        }

        return view('fahrer.aktion', [
            'container' => $container,
            'title' => 'Leer zurückgeholt',
            'action' => route('fahrer.zurueck', $container),
            'locationLabel' => 'Wohin gebracht?',
            'locationPlaceholder' => 'z. B. Werk Rauscheröd, Containerplatz',
            'notePlaceholder' => 'z. B. Plane fehlt',
            'button' => 'Leer zurückgeholt – frei',
        ]);
    }

    public function returnEmpty(Request $request, Container $container): RedirectResponse
    {
        if ($container->status !== ContainerStatus::AtCustomer) {
            return redirect()->route('fahrer.container', $container)->with('status', "Container {$container->number} steht nicht beim Kunden.");
        }
        $data = $this->validateAction($request);
        ContainerService::returnEmpty($container, $data['location'] ?? null, $data['note'] ?? null);

        return redirect()->route('fahrer.container', $container)->with('status', "Container {$container->number} ist wieder frei.");
    }

    private function validateAction(Request $request): array
    {
        return $request->validate([
            'location' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], ['location' => 'Standort', 'note' => 'Notiz']);
    }

    /**
     * Standort (mit GPS) speichern. Die Container-Notiz (z. B. "Tür klemmt") pflegt nur das Büro
     * (Mike, 24.11.2026) – Fahrer geben bei ihren Aktionen eine kurze eigene Notiz mit.
     */
    public function updateData(Request $request, Container $container): RedirectResponse
    {
        $data = $request->validate([
            'location' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $changed = [];
        if (($data['location'] ?? null) !== $container->location
            || (string) ($data['latitude'] ?? '') !== (string) ($container->latitude ?? '')) {
            $container->location = $data['location'] ?? null;
            if (filled($data['latitude'] ?? null) && filled($data['longitude'] ?? null)) {
                $container->latitude = $data['latitude'];
                $container->longitude = $data['longitude'];
            } elseif ($request->has('latitude')) {
                $container->latitude = null;
                $container->longitude = null;
            }
            $changed[] = 'Standort';
            $container->logEvent('location', 'Standort: '.($container->location ?: '–').($container->latitude ? ' (GPS)' : ''));
        }
        $container->save();

        return redirect()->route('fahrer.container', $container)
            ->with('status', $changed ? 'Standort gespeichert.' : 'Nichts geändert.');
    }

    public function storePhotos(Request $request, Container $container): RedirectResponse
    {
        $request->validate(['photos' => ['required', 'array', 'max:10'], 'photos.*' => $this->photoRules()['photos.*']], $this->photoMessages());
        $count = ContainerService::storePhotos($container, $request->file('photos'), $container->currentOccupancy);
        $container->logEvent('photo', $count === 1 ? 'Foto ergänzt' : "{$count} Fotos ergänzt", $container->currentOccupancy?->charge_id);

        return redirect()->route('fahrer.container', $container)->with('status', $count === 1 ? 'Foto gespeichert.' : "{$count} Fotos gespeichert.");
    }

    public function showPhoto(ContainerPhoto $photo): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($photo->path), 404);
        $inline = in_array($photo->mime_type, ['image/jpeg', 'image/png'], true);

        return Storage::disk('local')->response($photo->path, $photo->original_name, [
            'Content-Type' => $inline ? $photo->mime_type : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $inline ? 'inline' : 'attachment');
    }

    private function photoRules(): array
    {
        return [
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['file', 'max:'.DocumentStore::MAX_KB, 'extensions:'.implode(',', DocumentStore::IMAGE_EXTENSIONS)],
        ];
    }

    private function photoMessages(): array
    {
        return [
            'photos.required' => 'Bitte ein Foto aufnehmen oder auswählen.',
            'photos.*.extensions' => 'Bitte ein Foto (JPG, PNG oder HEIC) wählen.',
            'photos.*.max' => 'Ein Foto ist größer als 20 MB.',
        ];
    }
}
