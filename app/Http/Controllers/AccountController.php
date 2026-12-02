<?php

namespace App\Http\Controllers;

use App\Enums\CustomerType;
use App\Models\Address;
use App\Rules\ValidRut;
use App\Support\Rut;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->activeMembership()) {
            return redirect()->route('portal.resumen');
        }

        return view('cuenta.cuenta', [
            'user' => $user,
            'orders' => $user->orders()->latest()->limit(20)->get(),
            'quotes' => $user->quotes()->latest()->limit(20)->get(),
            'addresses' => $user->addresses()->latest()->get(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isCompany = $request->input('customer_type') === CustomerType::Empresa->value;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'customer_type' => ['required', Rule::enum(CustomerType::class)],
            'rut' => [$isCompany ? 'required' : 'nullable', 'string', 'max:12', new ValidRut],
            'business_name' => [$isCompany ? 'required' : 'nullable', 'string', 'max:255'],
            'business_activity' => [$isCompany ? 'required' : 'nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['rut'])) {
            $validated['rut'] = Rut::format($validated['rut']);
        }

        $user->update($validated);

        return redirect()->route('cuenta.index')
            ->with('status', 'Tus datos de perfil y empresa fueron actualizados.');
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:60'],
            'recipient' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'region' => ['required', 'string', 'max:120'],
            'commune' => ['required', 'string', 'max:120'],
            'street' => ['required', 'string', 'max:255'],
            'number' => ['required', 'string', 'max:20'],
            'apartment' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $request->user()->addresses()->create($validated);

        return redirect()->route('cuenta.index')
            ->with('status', 'Dirección guardada correctamente.');
    }

    public function deleteAddress(Request $request, Address $address): RedirectResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $address->delete();

        return redirect()->route('cuenta.index')
            ->with('status', 'Dirección eliminada.');
    }
}
