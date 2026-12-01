@extends('panels.layout')

@section('content')
    @include('panels.partials.index-open', [
        'listTitle' => 'Create taxes',
        'rows' => $rows,
        'primary' => auth()->user()->is_platform_admin
            ? '<button class="btn btn-primary" type="button" onclick="document.getElementById(\'new-tax\').showModal()">Create tax</button>'
            : null,
    ])
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <x-ui.table>
        <thead>
            <tr>
                <th>Tax name</th>
                <th>Tax rate</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $template)
                <tr>
                    <td><span class="order-id">{{ $template->displayName() }}</span></td>
                    <td>{{ $template->rateLabel() }}</td>
                    <td>
                        @if (auth()->user()->is_platform_admin)
                            <form method="post" action="{{ route('admin.taxes.status', $template) }}">
                                @csrf
                                <label class="zone-switch zone-row-switch">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" title="Status" @checked($template->is_active) onchange="this.form.requestSubmit()">
                                </label>
                            </form>
                        @endif
                    </td>
                    <td class="zone-row-actions">
                        @if (auth()->user()->is_platform_admin)
                            <button class="zone-icon-btn" type="button" title="Edit"
                                data-tax-edit
                                data-action="{{ route('admin.taxes.update', $template) }}"
                                data-regime="{{ $template->regime }}"
                                data-coverage="{{ $template->coverage }}"
                                data-rate="{{ $template->rate_percent }}"
                                data-active="{{ $template->is_active ? '1' : '0' }}">
                                <svg viewBox="0 0 24 24"><path d="M4 20l4-1 10-10-3-3L5 16z"/><path d="M13 6l3 3"/></svg>
                            </button>
                            <form method="post" action="{{ route('admin.taxes.destroy', $template) }}">
                                @csrf
                                <button class="btn btn-secondary" type="submit">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">No taxes yet.</td></tr>
            @endforelse
        </tbody>
    </x-ui.table>
    @include('panels.partials.index-close', ['rows' => $rows])
    @if (auth()->user()->is_platform_admin)
        <dialog id="new-tax">
            <div class="dialog-head">
                <h2>Create tax</h2>
                <form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form>
            </div>
            <form method="post" action="{{ route('admin.taxes.store') }}">
                @csrf
                @include('panels.pages.partials.tax-fields', ['active' => true, 'regime' => old('regime', 'gst'), 'coverage' => old('coverage', 'national'), 'rate' => old('rate_percent')])
                <div class="dialog-actions">
                    <button class="btn btn-secondary" type="button" onclick="document.getElementById('new-tax').close()">Cancel</button>
                    <button class="btn btn-primary" type="submit">Save</button>
                </div>
            </form>
        </dialog>
        <dialog id="edit-tax">
            <div class="dialog-head">
                <h2>Edit tax</h2>
                <form method="dialog"><button class="btn btn-secondary" type="submit">Close</button></form>
            </div>
            <form method="post" id="edit-tax-form" action="">
                @csrf
                @include('panels.pages.partials.tax-fields', ['prefix' => 'edit', 'active' => true, 'regime' => 'gst', 'coverage' => 'national', 'rate' => ''])
                <p class="zone-note">Recheck the rate before you update. A change here is what Setup taxes can select.</p>
                <div class="dialog-actions">
                    <button class="btn btn-secondary" type="reset">Reset</button>
                    <button class="btn btn-primary" type="submit">Update</button>
                </div>
            </form>
        </dialog>
        <script>
            document.querySelectorAll('[data-tax-edit]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var form = document.getElementById('edit-tax-form')
                    form.action = button.getAttribute('data-action')
                    form.querySelectorAll('input[name="regime"]').forEach(function (input) {
                        input.checked = input.value === button.getAttribute('data-regime')
                    })
                    form.querySelectorAll('input[name="coverage"]').forEach(function (input) {
                        input.checked = input.value === button.getAttribute('data-coverage')
                    })
                    form.querySelector('[name="rate_percent"]').value = button.getAttribute('data-rate') || ''
                    form.querySelector('[name="is_active"][type="checkbox"]').checked = button.getAttribute('data-active') === '1'
                    document.getElementById('edit-tax').showModal()
                })
            })
        </script>
    @endif
@endsection
