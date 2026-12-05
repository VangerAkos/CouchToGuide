<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Edit and delete actions for cities and events/venues in the admin workspace.
 * Creating and the featured toggles live in AdminDashboardController.
 */
class CatalogController extends Controller
{
    /* ---------- Cities ---------- */

    public function updateCity(Request $request, int $city): RedirectResponse
    {
        $admin = $this->admin($request);

        abort_unless(DB::table('cities')->where('id', $city)->exists(), 404);

        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'country'        => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string', 'max:5000'],
            'hero_image_url' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        // The slug is left alone on purpose: existing links depend on it.
        DB::table('cities')->where('id', $city)->update($data + [
            'is_featured' => $request->boolean('is_featured'),
            'updated_at'  => now(),
        ]);

        AuditLog::record($admin, 'city.update', 'city', $city, ['name' => $data['name']]);

        return $this->done('cities', 'City updated.');
    }

    public function destroyCity(Request $request, int $city): RedirectResponse
    {
        $admin = $this->admin($request);

        abort_unless(DB::table('cities')->where('id', $city)->exists(), 404);

        $inUse = DB::table('guide_data')->where('city_id', $city)->exists()
            || DB::table('tours')->where('city_id', $city)->exists()
            || DB::table('venues_events')->where('city_id', $city)->exists()
            || DB::table('guide_applications')->where('city_id', $city)->exists();

        if ($inUse) {
            return $this->fail('cities', 'This city still has guides, tours, venues or applications and cannot be deleted.');
        }

        $name = DB::table('cities')->where('id', $city)->value('name');
        DB::table('cities')->where('id', $city)->delete();
        AuditLog::record($admin, 'city.delete', 'city', $city, ['name' => $name]);

        return $this->done('cities', 'City deleted.');
    }

    /* ---------- Events & venues ---------- */

    public function updateVenue(Request $request, int $venue): RedirectResponse
    {
        $admin = $this->admin($request);

        abort_unless(DB::table('venues_events')->where('id', $venue)->exists(), 404);

        $data = $request->validate([
            'city_id'       => ['required', 'integer', 'exists:cities,id'],
            'type'          => ['required', Rule::in(['event', 'venue'])],
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:5000'],
            'address'       => ['nullable', 'string', 'max:255'],
            'start_date'    => ['nullable', 'required_if:type,event', 'date_format:Y-m-d'],
            'end_date'      => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'image_url'     => ['nullable', 'url:http,https', 'max:255'],
            'schedule_note' => ['nullable', 'string', 'max:255'],
        ]);

        // Dates only make sense for events.
        if ($data['type'] === 'venue') {
            $data['start_date'] = $data['end_date'] = null;
        }

        DB::table('venues_events')->where('id', $venue)->update($data + [
            'is_featured' => $request->boolean('is_featured'),
            'updated_at'  => now(),
        ]);

        AuditLog::record($admin, 'venue.update', 'venue_event', $venue, ['name' => $data['name']]);

        return $this->done('venues', 'Listing updated.');
    }

    public function destroyVenue(Request $request, int $venue): RedirectResponse
    {
        $admin = $this->admin($request);

        abort_unless(DB::table('venues_events')->where('id', $venue)->exists(), 404);

        $linked = DB::table('tours')->where('venue_event_id', $venue)->exists()
            || DB::table('bookings')->where('venue_event_id', $venue)->exists();

        if ($linked) {
            return $this->fail('venues', 'This listing is linked to tours or bookings and cannot be deleted.');
        }

        $name = DB::table('venues_events')->where('id', $venue)->value('name');
        DB::table('venues_events')->where('id', $venue)->delete();
        AuditLog::record($admin, 'venue.delete', 'venue_event', $venue, ['name' => $name]);

        return $this->done('venues', 'Listing deleted.');
    }

    /* ---------- Helpers ---------- */

    private function admin(Request $request): User
    {
        $user = $request->user();
        abort_unless((int) $request->user()->role === \App\Models\User::ROLE_ADMIN, 403);
        // Catalog changes: super admins and moderators (same rule as adding a city or venue).
        abort_unless(in_array($user->admin_role, ['super_admin', 'moderator'], true), 403, 'Your admin role is not allowed to do this.');

        return $user;
    }

    private function done(string $tab, string $message, array $params = []): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => $tab] + $params)->with('status', $message);
    }

    private function fail(string $tab, string $message): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => $tab])->withErrors(['action' => $message]);
    }
}
