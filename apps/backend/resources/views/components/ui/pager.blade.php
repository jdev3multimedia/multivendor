@props(['rows' => null])

@if ($rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
    @php
        $perPage = (int) request('per_page', $rows->perPage());
        $icon = fn (string $path) => '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="'.$path.'" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    @endphp
    <nav class="pager" aria-label="Pagination">
        <span>{{ $rows->total() === 0 ? '0 results' : $rows->firstItem().'–'.$rows->lastItem().' of '.$rows->total() }}</span>
        <div class="pager-controls">
            <label>
                Rows per page
                <select aria-label="Rows per page" onchange="const url = new URL(window.location.href); url.searchParams.set('per_page', this.value); url.searchParams.delete('page'); window.location = url">
                    @foreach ([10, 20, 50] as $size)
                        <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </label>
            <span>Page {{ $rows->currentPage() }} of {{ $rows->lastPage() }}</span>
            <div class="pager-nav">
                @foreach ([
                    ['url' => $rows->onFirstPage() ? null : $rows->url(1), 'label' => 'First page', 'path' => 'M11 3.5 7 8l4 4.5M6 3.5 2 8l4 4.5'],
                    ['url' => $rows->previousPageUrl(), 'label' => 'Previous page', 'path' => 'M10 3.5 6 8l4 4.5'],
                    ['url' => $rows->nextPageUrl(), 'label' => 'Next page', 'path' => 'M6 3.5 10 8l-4 4.5'],
                    ['url' => $rows->hasMorePages() ? $rows->url($rows->lastPage()) : null, 'label' => 'Last page', 'path' => 'M5 3.5 9 8l-4 4.5M10 3.5 14 8l-4 4.5'],
                ] as $control)
                    @if ($control['url'])
                        <a class="pager-btn" href="{{ $control['url'] }}" aria-label="{{ $control['label'] }}">{!! $icon($control['path']) !!}</a>
                    @else
                        <span class="pager-btn is-disabled" aria-label="{{ $control['label'] }}">{!! $icon($control['path']) !!}</span>
                    @endif
                @endforeach
            </div>
        </div>
    </nav>
@endif
