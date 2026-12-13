{{-- Props: $q, optional $filterName + $filterOptions (value => label) + $filterValue, $placeholder --}}
<form method="GET" class="adm-toolbar" role="search">
    <input type="search" name="q" value="{{ $q }}" placeholder="{{ $placeholder ?? 'Search' }}" aria-label="Search" maxlength="100">
    @isset($filterName)
        <select name="{{ $filterName }}" aria-label="Filter">
            <option value="">All</option>
            @foreach ($filterOptions as $value => $label)
                <option value="{{ $value }}" @selected($filterValue === $value)>{{ $label }}</option>
            @endforeach
        </select>
    @endisset
    <button type="submit" class="adm-btn"><x-icon name="search" /> Search</button>
    @if ($q !== '' || ($filterValue ?? null))
        <a href="{{ url()->current() }}" class="adm-btn outline">Clear</a>
    @endif
</form>
