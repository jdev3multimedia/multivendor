@extends('panels.layout')

@section('content')
    <x-ui.page-header title="Setup taxes" icon="create-taxes" />
    @if ($errors->any())<p class="zone-note">{{ $errors->first() }}</p>@endif
    <form method="post" action="{{ route('admin.taxes.setup') }}">
        @csrf
        <section class="card">
            <label class="module-toggle">Allow tax calculation for vendors
                <span class="zone-switch zone-row-switch">
                    <input type="hidden" name="vendor_calculation_enabled" value="0">
                    <input type="checkbox" name="vendor_calculation_enabled" value="1" @checked(old('vendor_calculation_enabled', $taxSetup->vendor_calculation_enabled))>
                </span>
            </label>
            <p class="zone-section-note">Turn this on to use the tax selected below.</p>
        </section>
        <section class="card">
            <h2>Tax calculation based on product price</h2>
            <div class="choice">
                <label><input type="radio" name="price_mode" value="inclusive" @checked(old('price_mode', $taxSetup->price_mode ?: 'exclusive') === 'inclusive')> Calculate tax inside the product price</label>
                <label><input type="radio" name="price_mode" value="exclusive" @checked(old('price_mode', $taxSetup->price_mode ?: 'exclusive') === 'exclusive')> Calculate tax outside the product price</label>
            </div>
        </section>
        <section class="card zone-fields">
            <h2>Basic setup</h2>
            <label for="order-tax">Order tax
                <select id="order-tax" name="order_tax_template_id">
                    <option value="">None</option>
                    @foreach ($taxChoices as $tax)
                        <option value="{{ $tax->id }}" @selected((string) old('order_tax_template_id', $taxSetup->order_tax_template_id) === (string) $tax->id)>{{ $tax->displayName() }} ({{ $tax->rateLabel() }})</option>
                    @endforeach
                </select>
            </label>
        </section>
        <section class="card zone-fields">
            <h2>Pharmacy prescription orders</h2>
            <p class="zone-section-note">Used only for the pharmacy module.</p>
            <label for="prescription-tax">Prescription tax
                <select id="prescription-tax" name="prescription_tax_template_id">
                    <option value="">None</option>
                    @foreach ($taxChoices as $tax)
                        <option value="{{ $tax->id }}" @selected((string) old('prescription_tax_template_id', $taxSetup->prescription_tax_template_id) === (string) $tax->id)>{{ $tax->displayName() }} ({{ $tax->rateLabel() }})</option>
                    @endforeach
                </select>
            </label>
        </section>
        <section class="card zone-fields">
            <h2>Additional setup</h2>
            <label class="module-toggle">Tax on packaging charge
                <span class="zone-switch zone-row-switch">
                    <input type="hidden" name="packaging_enabled" value="0">
                    <input type="checkbox" name="packaging_enabled" value="1" @checked(old('packaging_enabled', $taxSetup->packaging_enabled))>
                </span>
            </label>
            <label for="packaging-tax">Packaging tax
                <select id="packaging-tax" name="packaging_tax_template_id">
                    <option value="">None</option>
                    @foreach ($taxChoices as $tax)
                        <option value="{{ $tax->id }}" @selected((string) old('packaging_tax_template_id', $taxSetup->packaging_tax_template_id) === (string) $tax->id)>{{ $tax->displayName() }} ({{ $tax->rateLabel() }})</option>
                    @endforeach
                </select>
            </label>
        </section>
        <div class="zone-actions">
            <a class="btn btn-secondary" href="{{ route('admin.page', 'setup-taxes') }}">Reset</a>
            <button class="btn btn-primary" type="submit">Save information</button>
        </div>
    </form>
@endsection
