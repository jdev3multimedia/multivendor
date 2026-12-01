@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Packages" icon="plans" :count="$rows->total()">
        <x-slot:actions>
            @if ($currentTenant)
                <button class="btn btn-secondary" type="button" onclick="document.getElementById('assign-plan').showModal()">Assign plan</button>
            @endif
            <button class="btn btn-primary" type="button" onclick="document.getElementById('new-plan').showModal()">Add package</button>
        </x-slot:actions>
    </x-ui.page-header>
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <div class="zone-metrics">
        @forelse ($packageCards as $card)
            <article>
                <div>
                    <p>{{ $card->name }}</p>
                    <strong>{{ \App\Support\Money::format((int) $card->price_minor, $card->currency_code) }}</strong>
                </div>
            </article>
        @empty
            <article><div><p>Packages</p><strong>0</strong></div></article>
        @endforelse
    </div>
    <section class="card module-list">
        <div class="module-bar">
            <strong>Package list</strong>
            <form method="get" action="{{ route('admin.page', 'plans') }}">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name">
            </form>
        </div>
        <table class="module-table">
            <thead>
                <tr>
                    <th>Package name</th>
                    <th>Pricing</th>
                    <th>Duration</th>
                    <th>Subscribers</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($plans as $plan)
                    <tr>
                        <td>{{ $plan->name }}</td>
                        <td>{{ \App\Support\Money::format((int) $plan->price_minor, $plan->currency_code) }}</td>
                        <td>{{ $plan->duration_days }} days</td>
                        <td>{{ $plan->subscriptions_count }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.plans.status', $plan) }}">
                                @csrf
                                <label class="zone-switch zone-row-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($plan->is_active) onchange="this.form.requestSubmit()">
                                </label>
                            </form>
                        </td>
                        <td class="zone-row-actions">
                            <button class="zone-icon-btn" type="button" title="Edit"
                                data-plan-edit
                                data-action="{{ route('admin.plans.update', $plan) }}"
                                data-name="{{ $plan->name }}"
                                data-price="{{ number_format($plan->price_minor / 100, 2, '.', '') }}"
                                data-days="{{ $plan->duration_days }}"
                                data-active="{{ $plan->is_active ? '1' : '0' }}">
                                <svg viewBox="0 0 24 24"><path d="M4 20l4-1 10-10-3-3L5 16z"/><path d="M13 6l3 3"/></svg>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No packages yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <dialog id="new-plan">
        <div class="dialog-head">
            <h2>Add package</h2>
            <form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form>
        </div>
        <form method="post" action="{{ route('admin.plans.store') }}">
            @csrf
            <label for="plan-name">Package name</label>
            <input id="plan-name" name="name" required maxlength="80">
            <label for="plan-price">Price</label>
            <input id="plan-price" name="price" required placeholder="100.00">
            <label for="plan-days">Duration (days)</label>
            <input id="plan-days" name="duration_days" type="number" min="1" value="30" required>
            <label class="module-toggle">Status
                <span class="zone-switch zone-row-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked>
                </span>
            </label>
            <div class="dialog-actions">
                <button class="btn btn-secondary" type="button" onclick="document.getElementById('new-plan').close()">Cancel</button>
                <button class="btn btn-primary" type="submit">Save</button>
            </div>
        </form>
    </dialog>
    <dialog id="edit-plan">
        <div class="dialog-head">
            <h2>Edit package</h2>
            <form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form>
        </div>
        <form method="post" id="edit-plan-form" action="">
            @csrf
            <label for="edit-plan-name">Package name</label>
            <input id="edit-plan-name" name="name" required maxlength="80">
            <label for="edit-plan-price">Price</label>
            <input id="edit-plan-price" name="price" required>
            <label for="edit-plan-days">Duration (days)</label>
            <input id="edit-plan-days" name="duration_days" type="number" min="1" required>
            <label class="module-toggle">Status
                <span class="zone-switch zone-row-switch">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1">
                </span>
            </label>
            <div class="dialog-actions">
                <button class="btn btn-secondary" type="reset">Reset</button>
                <button class="btn btn-primary" type="submit">Update</button>
            </div>
        </form>
    </dialog>
    @if ($currentTenant)
        <dialog id="assign-plan">
            <div class="dialog-head">
                <h2>Assign to {{ $currentTenant->name }}</h2>
                <form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form>
            </div>
            <form method="post" action="{{ route('admin.subscriptions.store') }}">
                @csrf
                <label for="plan-id">Package</label>
                <select id="plan-id" name="subscription_plan_id">
                    @foreach ($planOptions as $plan)<option value="{{ $plan->id }}">{{ $plan->name }}</option>@endforeach
                </select>
                <div class="dialog-actions">
                    <button class="btn btn-primary" type="submit">Subscribe</button>
                </div>
            </form>
        </dialog>
    @endif
    <script>
        document.querySelectorAll('[data-plan-edit]').forEach(function (button) {
            button.addEventListener('click', function () {
                var form = document.getElementById('edit-plan-form')
                form.action = button.getAttribute('data-action')
                form.querySelector('[name="name"]').value = button.getAttribute('data-name')
                form.querySelector('[name="price"]').value = button.getAttribute('data-price')
                form.querySelector('[name="duration_days"]').value = button.getAttribute('data-days')
                form.querySelector('[name="is_active"][type="checkbox"]').checked = button.getAttribute('data-active') === '1'
                document.getElementById('edit-plan').showModal()
            })
        })
    </script>
@endsection
