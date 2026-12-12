@if ($canTrade)
    <form method="POST"
          action="{{ $watching ? route('watchlist.destroy', $stock) : route('watchlist.store') }}"
          class="d-inline ts-watch-form"
          data-no-lock
          data-watch-toggle
          data-store-url="{{ route('watchlist.store') }}"
          data-destroy-url="{{ route('watchlist.destroy', $stock) }}"
          data-stock-id="{{ $stock->id }}"
          data-watching="{{ $watching ? '1' : '0' }}">
        @csrf
        @if ($watching)
            @method('DELETE')
        @endif
        <input type="hidden" name="stock_id" value="{{ $stock->id }}">
        <button type="submit"
                class="ts-star-btn {{ $watching ? 'is-watching' : '' }}"
                title="{{ $watching ? 'Bỏ theo dõi' : 'Thêm vào theo dõi' }}"
                aria-label="{{ $watching ? 'Bỏ theo dõi '.$stock->symbol : 'Thêm '.$stock->symbol.' vào theo dõi' }}"
                aria-pressed="{{ $watching ? 'true' : 'false' }}">
            <i class="bi {{ $watching ? 'bi-star-fill' : 'bi-star' }}"></i>
        </button>
    </form>
@elseif (! auth()->check())
    <a href="{{ route('login') }}"
       class="ts-star-btn"
       title="Đăng nhập để theo dõi"
       aria-label="Đăng nhập để theo dõi {{ $stock->symbol }}">
        <i class="bi bi-star"></i>
    </a>
@endif
