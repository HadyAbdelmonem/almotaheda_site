<div class="mt-6 rounded-sm border border-wire bg-white p-5">
    @guest
        <p class="text-body">{{ __('store.login_to_review') }}
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-link">{{ __('store.login') }}</a>
        </p>
    @else
        @if($notice === 'pending')
            {{-- The confirmation replaces the form, so it has to be big enough
                 that nobody wonders whether the submit went through. --}}
            <div role="status" class="rounded-sm border border-wire bg-white p-4 text-start">
                <p class="text-lg font-extrabold text-success">{{ __('store.review_sent_title') }}</p>
                <p class="mt-1 text-sm text-body">{{ __('store.review_sent_body') }}</p>
            </div>
        @elseif($notice === 'exists')
            <p class="font-bold text-danger">{{ __('store.review_already_exists') }}</p>
        @else
            @if($notice === 'error')
                <p role="alert" class="mb-3 rounded-sm border border-wire bg-white p-3 text-sm font-bold text-danger">{{ __('store.review_error') }}</p>
            @endif
            <form wire:submit="submit" class="grid gap-3">
                <h3 class="font-extrabold text-ink">{{ __('store.write_review') }}</h3>
                <div>
                    <label for="rating-{{ $productId }}" class="mb-1 block font-semibold text-ink">{{ __('store.rating') }}</label>
                    <select id="rating-{{ $productId }}" wire:model="rating" class="ui-select min-h-11 w-auto max-w-full rounded-lg border border-wire px-3">
                        @for($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} ★</option>@endfor
                    </select>
                    @error('rating') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="comment-{{ $productId }}" class="mb-1 block font-semibold text-ink">{{ __('store.review_comment') }}</label>
                    <textarea id="comment-{{ $productId }}" wire:model="comment" rows="3" class="w-full rounded-lg border border-wire px-3 py-2"></textarea>
                    @error('comment') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
                </div>
                <x-btn type="submit" class="w-fit">{{ __('store.submit_review') }}</x-btn>
            </form>
        @endif
    @endguest
</div>
