@php
    $prefix = $prefix ?? 'new';
@endphp
<label class="module-toggle">Status
    <span class="zone-switch zone-row-switch">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked($active)>
    </span>
</label>
<p class="zone-section-note">Turn this off to keep the tax out of setup.</p>
<span class="module-label">Tax</span>
<div class="choice">
    <label><input type="radio" name="regime" value="gst" @checked($regime === 'gst')> GST</label>
    <label><input type="radio" name="regime" value="vat" @checked($regime === 'vat')> VAT</label>
</div>
<span class="module-label">Coverage</span>
<div class="choice">
    <label><input type="radio" name="coverage" value="national" @checked($coverage === 'national')> National</label>
    <label><input type="radio" name="coverage" value="international" @checked($coverage === 'international')> International</label>
</div>
<label for="{{ $prefix }}-rate">Tax rate
    <input id="{{ $prefix }}-rate" name="rate_percent" type="number" min="0" max="100" step="0.001" required value="{{ $rate }}" placeholder="12.5">
</label>
