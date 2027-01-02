<?php

namespace App\Http\Controllers;

use App\Models\SearchConnection;
use App\Models\Site;
use App\Search\Importer;
use App\Search\LostAccess;
use App\Search\SearchConsole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/** Connects a site to Google Search Console, read only. */
class SearchConsoleController extends Controller
{
    public function __construct(private readonly SearchConsole $google) {}

    public function show(Site $site): View
    {
        $connection = $site->searchConnection;
        abort_unless($connection || SearchConsole::isConfigured(), 404);

        return view('sites.settings.google', ['site' => $site, 'google' => $connection, 'canConnectGoogle' => SearchConsole::isConfigured()]);
    }

    public function connect(Request $request, Site $site): RedirectResponse
    {
        abort_unless(SearchConsole::isConfigured(), 404);
        $state = Str::random(40);
        $request->session()->put('google', ['state' => $state, 'site' => $site->public_id]);

        return redirect()->away($this->google->consentUrl($state));
    }

    /** Google sends everyone back to the same address, so the site is remembered in the session. */
    public function callback(Request $request): RedirectResponse
    {
        $started = $request->session()->pull('google');
        $state = $request->query('state');
        abort_unless(is_array($started) && is_string($state) && hash_equals($started['state'], $state), 403);
        $site = Site::where('public_id', $started['site'])->firstOrFail();
        abort_unless($request->user()->manages($site), 403);

        if (! is_string($request->query('code'))) {
            return $this->back($site, 'Google ble ikke koblet til.', 'warning');
        }
        try {
            $access = $this->google->exchange($request->query('code'));
        } catch (Throwable $e) {
            report($e);

            return $this->back($site, 'Fikk ikke kontakt med Google. Prøv igjen om litt.', 'warning');
        }
        if ($access === null) {
            return $this->back($site, 'Google ga oss ikke lov til å lese søkeordene. Prøv igjen, og sett krysset for Search Console når Google spør.', 'warning');
        }

        $connection = $site->searchConnection ?? $site->searchConnection()->make();
        [$oldEmail, $oldToken] = [$connection->google_email, $connection->refresh_token];
        $connection->fill($access + ['lost_access_at' => null])->save();
        if ($oldToken !== null && $oldEmail !== $access['google_email']) {
            $this->google->release($oldEmail, $oldToken);
        }

        return $this->ask($site, $connection, true);
    }

    /** To pick another property than the one in use. */
    public function choose(Site $site): RedirectResponse
    {
        return $this->ask($site, $site->searchConnection ?? abort(404), false);
    }

    /** Opens a dialog on the settings page, where the owner confirms which property to use. */
    private function ask(Site $site, SearchConnection $connection, bool $connected): RedirectResponse
    {
        try {
            $properties = $this->google->properties($connection);
        } catch (Throwable $e) {
            return $this->failed($site, $connection, $e);
        }

        return redirect()->route('settings.google', $site)->with('google_choice', [
            'connected' => $connected,
            'properties' => $properties,
            'selected' => in_array($connection->property, $properties, true) ? $connection->property : SearchConsole::match($site, $properties),
        ]);
    }

    public function update(Request $request, Site $site): RedirectResponse
    {
        $connection = $site->searchConnection ?? abort(404);
        $data = $request->validate(['property' => 'required|string|max:255']);
        try {
            $properties = $this->google->properties($connection);
        } catch (Throwable $e) {
            return $this->failed($site, $connection, $e);
        }
        abort_unless(in_array($data['property'], $properties, true), 422);

        return $this->start($site, $connection, $data['property']);
    }

    public function disconnect(Site $site): RedirectResponse
    {
        $site->searchConnection?->delete();

        return $this->back($site, 'Google er koblet fra, og søkeordene er slettet.');
    }

    private function start(Site $site, SearchConnection $connection, string $property): RedirectResponse
    {
        $connection->choose($property);
        try {
            app(Importer::class)->latest($connection);
        } catch (Throwable $e) {
            // The scheduled fetch tries again.
            report($e);

            return $this->back($site, 'Google er koblet til. Søkeordene kommer på dashbordet om litt.');
        }

        return $this->back($site, 'Google er koblet til. Søkeordene for de siste fire ukene er på dashbordet, og eldre tall kommer de neste timene.');
    }

    private function failed(Site $site, SearchConnection $connection, Throwable $e): RedirectResponse
    {
        if ($e instanceof LostAccess) {
            $connection->update(['lost_access_at' => now()]);

            return $this->back($site, 'Google slipper oss ikke inn lenger. Koble til på nytt.', 'warning');
        }
        report($e);

        return $this->back($site, 'Fikk ikke kontakt med Google. Prøv igjen om litt.', 'warning');
    }

    private function back(Site $site, string $message, string $type = 'status'): RedirectResponse
    {
        return redirect()->route('settings.google', $site)->with($type, $message);
    }
}
