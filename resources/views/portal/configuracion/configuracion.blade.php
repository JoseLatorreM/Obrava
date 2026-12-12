@component('layouts.portal', [
    'title' => 'Configuración',
    'company' => $company,
    'membership' => $membership,
    'pageHeading' => 'Configuración de empresa y accesos',
    'pageSubheading' => 'Ficha tributaria, condición de pago, departamentos y control de miembros.',
])
    @php
        $canManage = $membership->role->canManageCompany();
    @endphp

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Datos empresariales --}}
        <section class="lg:col-span-2 rounded-lg border border-[#CBD5E1] bg-white p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#CBD5E1] pb-3">
                <div>
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Ficha empresarial</h2>
                    <p class="text-xs text-[#64748B]">{{ $company->business_name }} · RUT <span class="font-mono font-semibold text-[#0B1F3B]">{{ $company->rut_display }}</span></p>
                </div>
                <span class="rounded bg-[#F8FAFC] border border-[#CBD5E1] px-2.5 py-1 text-xs font-bold text-[#0B1F3B]">
                    Condición: {{ $company->hasApprovedCredit() ? 'Crédito aprobado ($'.number_format($company->credit_limit, 0, ',', '.').')' : 'Contado (crédito no habilitado)' }}
                </span>
            </div>

            <form method="POST" action="{{ route('portal.configuracion.company') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="business_activity" class="block text-xs font-bold text-[#0B1F3B] mb-1">Giro comercial</label>
                        <input id="business_activity" type="text" name="business_activity" value="{{ old('business_activity', $company->business_activity) }}" @disabled(! $canManage) required aria-invalid="{{ $errors->has('business_activity') ? 'true' : 'false' }}" aria-describedby="business_activity_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm disabled:opacity-60">
                        <x-field-error name="business_activity" />
                    </div>
                    <div>
                        <label for="contact_phone" class="block text-xs font-bold text-[#0B1F3B] mb-1">Teléfono contacto</label>
                        <input id="contact_phone" type="text" name="contact_phone" value="{{ old('contact_phone', $company->contact_phone) }}" @disabled(! $canManage) required aria-invalid="{{ $errors->has('contact_phone') ? 'true' : 'false' }}" aria-describedby="contact_phone_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm disabled:opacity-60">
                        <x-field-error name="contact_phone" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="billing_address" class="block text-xs font-bold text-[#0B1F3B] mb-1">Dirección de facturación</label>
                        <input id="billing_address" type="text" name="billing_address" value="{{ old('billing_address', $company->billing_address) }}" @disabled(! $canManage) required aria-invalid="{{ $errors->has('billing_address') ? 'true' : 'false' }}" aria-describedby="billing_address_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm disabled:opacity-60">
                        <x-field-error name="billing_address" />
                    </div>
                    <div>
                        <label for="dispatch_address" class="block text-xs font-bold text-[#0B1F3B] mb-1">Dirección principal de despacho</label>
                        <input id="dispatch_address" type="text" name="dispatch_address" value="{{ old('dispatch_address', $company->dispatch_address) }}" @disabled(! $canManage) required aria-invalid="{{ $errors->has('dispatch_address') ? 'true' : 'false' }}" aria-describedby="dispatch_address_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm disabled:opacity-60">
                        <x-field-error name="dispatch_address" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="region" class="block text-xs font-bold text-[#0B1F3B] mb-1">Región</label>
                        <input id="region" type="text" name="region" value="{{ old('region', $company->region) }}" @disabled(! $canManage) required aria-invalid="{{ $errors->has('region') ? 'true' : 'false' }}" aria-describedby="region_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm disabled:opacity-60">
                        <x-field-error name="region" />
                    </div>
                    <div>
                        <label for="commune" class="block text-xs font-bold text-[#0B1F3B] mb-1">Comuna</label>
                        <input id="commune" type="text" name="commune" value="{{ old('commune', $company->commune) }}" @disabled(! $canManage) required aria-invalid="{{ $errors->has('commune') ? 'true' : 'false' }}" aria-describedby="commune_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-sm disabled:opacity-60">
                        <x-field-error name="commune" />
                    </div>
                </div>

                @if ($canManage)
                    <div class="flex justify-end">
                        <button type="submit" class="cursor-pointer rounded-lg bg-[#0B1F3B] px-5 py-2 text-xs font-bold text-white hover:bg-slate-800">
                            Guardar datos de empresa
                        </button>
                    </div>
                @endif
            </form>
        </section>

        {{-- Departamentos / Obras --}}
        <section class="rounded-lg border border-[#CBD5E1] bg-white p-6 space-y-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Departamentos / Obras</h2>

            <ul class="divide-y divide-[#CBD5E1] text-xs">
                @forelse ($departments as $dept)
                    <li class="flex items-center justify-between py-2">
                        <span class="font-semibold text-[#0B1F3B]">{{ $dept->name }}</span>
                        <span class="font-mono text-[#64748B]">{{ $dept->code ?: '—' }}</span>
                    </li>
                @empty
                    <li class="py-2 text-[#64748B]">Sin departamentos creados.</li>
                @endforelse
            </ul>

            @if ($canManage)
                <form method="POST" action="{{ route('portal.configuracion.departments') }}" class="space-y-2.5 border-t border-[#CBD5E1] pt-4">
                    @csrf
                    <div>
                        <label for="department_name" class="block text-xs font-bold text-[#0B1F3B] mb-1">Nuevo departamento u obra</label>
                        <input id="department_name" type="text" name="name" placeholder="Ej. Adquisiciones / Obra Norte" required aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" aria-describedby="department_name_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 text-xs">
                        <x-field-error name="name" />
                    </div>
                    <div>
                        <label for="department_code" class="sr-only">Código centro de costo (opcional)</label>
                        <input id="department_code" type="text" name="code" placeholder="Código centro costo (opcional)"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-[#F8FAFC] px-3 py-2 font-mono text-xs">
                    </div>
                    <button type="submit" class="cursor-pointer w-full rounded-lg bg-[#F4C542] px-3 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                        + Agregar departamento
                    </button>
                </form>
            @endif
        </section>
    </div>

    {{-- Miembros e invitaciones --}}
    <section class="mt-6 rounded-lg border border-[#CBD5E1] bg-white overflow-hidden">
        <div class="border-b border-[#CBD5E1] px-6 py-4">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-[#0B1F3B]">Usuarios y permisos por departamento</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#CBD5E1] text-sm">
                <thead class="bg-[#F8FAFC] text-left text-xs font-bold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-5 py-3">Usuario / Correo</th>
                        <th class="px-5 py-3">Departamento</th>
                        <th class="px-5 py-3">Rol</th>
                        <th class="px-5 py-3">Ve precios B2B</th>
                        <th class="px-5 py-3">Ve facturas</th>
                        <th class="px-5 py-3">Tope aprobación</th>
                        <th class="px-5 py-3">Estado</th>
                        @if ($canManage)
                            <th class="px-5 py-3 text-right">Acción</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#CBD5E1]">
                    @foreach ($members as $m)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-[#0B1F3B]">{{ $m->user?->name ?? 'Invitación pendiente' }}</p>
                                <p class="text-xs text-[#64748B]">{{ $m->user?->email ?? $m->invited_email }}</p>
                            </td>
                            <td class="px-5 py-3 text-xs text-[#64748B]">{{ $m->department?->name ?? 'General' }}</td>
                            <td class="px-5 py-3 text-xs font-bold text-[#0B1F3B]">{{ $m->role->label() }}</td>
                            <td class="px-5 py-3 text-xs">{{ $m->can_view_prices ? 'Sí' : 'No' }}</td>
                            <td class="px-5 py-3 text-xs">{{ $m->can_view_invoices ? 'Sí' : 'No' }}</td>
                            <td class="px-5 py-3 font-mono text-xs">
                                {{ $m->approval_limit !== null ? '$'.number_format($m->approval_limit, 0, ',', '.') : 'Sin tope' }}
                            </td>
                            <td class="px-5 py-3 text-xs font-semibold">{{ ucfirst($m->status) }}</td>
                            @if ($canManage)
                                <td class="px-5 py-3 text-right">
                                    @if ($m->id !== $membership->id && $m->status !== 'revocada')
                                        <form method="POST" action="{{ route('portal.configuracion.revoke', $m) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cursor-pointer text-xs font-bold text-red-700 hover:underline">
                                                Revocar acceso
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($canManage)
            <form method="POST" action="{{ route('portal.configuracion.invite') }}" class="border-t border-[#CBD5E1] bg-[#F8FAFC] p-6">
                @csrf
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3B] mb-3">Invitar colaborador (vigencia enlace: 7 días)</h3>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                    <div>
                        <label for="invited_email" class="block text-[11px] font-bold text-[#0B1F3B] mb-1">Correo electrónico *</label>
                        <input id="invited_email" type="email" name="invited_email" required placeholder="compras@empresa.cl" aria-invalid="{{ $errors->has('invited_email') ? 'true' : 'false' }}" aria-describedby="invited_email_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-xs">
                        <x-field-error name="invited_email" />
                    </div>
                    <div>
                        <label for="invite_department" class="block text-[11px] font-bold text-[#0B1F3B] mb-1">Departamento</label>
                        <select id="invite_department" name="department_id" class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-xs">
                            <option value="">General</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="invite_role" class="block text-[11px] font-bold text-[#0B1F3B] mb-1">Rol *</label>
                        <select id="invite_role" name="role" class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 text-xs">
                            @foreach (\App\Enums\CompanyMemberRole::cases() as $roleCase)
                                <option value="{{ $roleCase->value }}">{{ $roleCase->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="approval_limit" class="block text-[11px] font-bold text-[#0B1F3B] mb-1">Tope aprobación ($)</label>
                        <input id="approval_limit" type="number" name="approval_limit" min="0" placeholder="Opcional" aria-invalid="{{ $errors->has('approval_limit') ? 'true' : 'false' }}" aria-describedby="approval_limit_error"
                               class="w-full rounded-lg border border-[#CBD5E1] bg-white px-3 py-2 font-mono text-xs">
                        <x-field-error name="approval_limit" />
                    </div>
                    <div class="flex flex-col justify-between">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#0B1F3B] pt-1">
                            <input type="checkbox" name="can_view_prices" value="1" checked class="rounded border-[#CBD5E1]">
                            <span>Puede ver precios B2B</span>
                        </label>
                        <label class="mt-1 inline-flex items-center gap-2 text-xs font-semibold text-[#0B1F3B]">
                            <input type="checkbox" name="can_view_invoices" value="1" class="rounded border-[#CBD5E1]">
                            <span>Puede ver y descargar facturas</span>
                        </label>
                        <button type="submit" class="cursor-pointer mt-2 rounded-lg bg-[#F4C542] px-4 py-2 text-xs font-extrabold text-[#0B1F3B] hover:bg-[#E9B834]">
                            Generar invitación
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </section>
@endcomponent
