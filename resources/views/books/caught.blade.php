{{--
    Libro capturado (#130). Diseño: docs/diseno/v0.4.0 (libro capturado).
    Solo justo después de capturarlo: el matasellos, su viaje hasta now y qué hacer.
    Si ya lo ha dejado en otro sitio, no hay «léelo»: su viaje ya sigue. Un invitado (#131)
    ve además la invitación a crear una account-invite.
--}}
@php
    use App\Enums\LocationKind;

    $work = $book->work;
    $zbid = $book->code()->formatted();
    $city = $entry->location_kind === LocationKind::City ? $entry->place_name : null;
    $postmark = mb_strtoupper(mb_substr($city ?? '', 0, 14));
@endphp

<x-layouts::app :title="__('Book caught')">
    <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-7 sm:px-6 lg:py-12">
        <div class="flex items-center gap-5 lg:gap-7">
            <svg class="size-28 shrink-0 -rotate-[8deg] lg:size-36" viewBox="0 0 120 120" role="img" aria-label="{{ $city ? __('Postmark: caught in :place', ['place' => $city]) : __('Postmark: caught') }}">
                <circle cx="60" cy="60" r="54" fill="none" stroke="#4c3ba0" stroke-width="3"/>
                <circle cx="60" cy="60" r="44" fill="none" stroke="#4c3ba0" stroke-width="1.5"/>
                <text x="60" y="{{ $postmark !== '' ? 54 : 64 }}" text-anchor="middle" font-family="IBM Plex Mono, monospace" font-size="13" font-weight="600" fill="#4c3ba0">{{ mb_strtoupper(__('Caught')) }}</text>
                @if ($postmark !== '')
                    <line x1="22" y1="62" x2="98" y2="62" stroke="#4c3ba0" stroke-width="1.5"/>
                    <text x="60" y="78" text-anchor="middle" font-family="IBM Plex Mono, monospace" font-size="11" fill="#4c3ba0">{{ $postmark }}</text>
                @endif
            </svg>
            <div>
                <h1 class="text-[1.75rem] font-extrabold leading-tight lg:text-[2.625rem]">{{ $kept && ! $guest ? __('It is on your shelf now') : __('Thank you: its journey goes on') }}</h1>
                <p class="mt-1.5 text-ink-soft lg:text-lg"><em>{{ $work->title }}</em> · <span class="font-mono font-semibold">{{ $zbid }}</span></p>
            </div>
        </div>

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start lg:gap-10">
            <section aria-labelledby="journey" class="overflow-hidden rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc] lg:min-w-0 lg:flex-1">
                <h2 id="journey" class="border-b-2 border-catalog-rule px-4 pb-2.5 pt-3.5 text-lg font-extrabold lg:px-5 lg:text-xl">{{ __('Its journey so far') }}</h2>
                <ol>
                    @foreach ($entries as $journalEntry)
                        <li @class(['flex flex-wrap items-baseline gap-x-4 gap-y-1 border-b border-[#e3dcc6] px-4 py-3 last:border-b-0 lg:px-5', 'bg-[#f6f4fd]' => $journalEntry->id >= $entry->id])>
                            <span class="-rotate-2 whitespace-nowrap rounded border-2 border-stamp px-2 py-0.5 font-mono text-xs font-semibold text-stamp">{{ $journalEntry->moment()->label() }}</span>
                            <span class="order-last min-w-0 basis-full sm:order-none sm:basis-0 sm:flex-1">
                                {{ $journalEntry->type->label() }}@if ($journalEntry->place_name) <span class="text-ink-soft">· {{ $journalEntry->place_name }}</span>@endif
                                @if ($journalEntry->id === $entry->id && $journalEntry->body)
                                    <em class="block text-ink-soft">«{{ $journalEntry->body }}»</em>
                                @endif
                                @if ($journalEntry->type === App\Enums\JournalEntryType::Archived)
                                    <span class="block text-[0.9375rem] text-ink-soft">{{ __('Out of circulation: end of the journey.') }}</span>
                                @endif
                            </span>
                            {{-- La marca «Retirado» (#224) va sin autor: diría quién lo registró (ADR-0010) --}}
                            @unless ($journalEntry->type === App\Enums\JournalEntryType::Archived)
                                <span class="ml-auto text-ink-soft sm:ml-0">{{ $journalEntry->authorFor(auth()->user()) }}</span>
                            @endunless
                        </li>
                    @endforeach
                </ol>
            </section>

            <section aria-labelledby="now" class="flex flex-col gap-4 lg:w-[22rem] lg:shrink-0">
                <h2 id="now" class="text-xl font-extrabold lg:text-[1.375rem]">{{ __('And now') }}</h2>
                @if ($kept && $guest)
                    <p class="lg:text-lg">{{ __('Read it calmly. When you finish it, leave it in a public place and come back to tell it here, with its code.') }}</p>
                @elseif ($kept)
                    <ol class="list-decimal space-y-1.5 pl-5 lg:text-lg">
                        <li>{{ __('Read it calmly: there is no hurry.') }}</li>
                        <li>{{ __('When you finish it, leave it in a public place.') }}</li>
                        <li>{{ __('Mark it as released from its page, with the spot where you leave it.') }}</li>
                    </ol>
                @else
                    <p class="lg:text-lg">{{ __('Its page already says where you left it, so the next reader can go and find it.') }}</p>
                @endif
                @if ($guest && session('claim_sent'))
                    <p role="status" class="flex gap-2.5 rounded-lg bg-paper-deep px-4 py-3 text-[0.95rem] leading-normal">
                        <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="#1e7a6e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                        <span>{{ __('We have sent you a link to keep this catch if you create an account. It works once and expires in :days days. Your email has not been kept.', ['days' => App\Books\ClaimLinks::DAYS]) }}</span>
                    </p>
                @endif
                @if ($guest)
                    <section aria-labelledby="account-invite" class="flex flex-col gap-3 rounded-[10px] border-2 border-dashed border-cardstock-border bg-[#fbf6e8] p-5">
                        <h3 id="account-invite" class="text-xl font-extrabold">{{ __('Fancy releasing yours?') }}</h3>
                        <p>{{ __('With an account, your catches are yours and you can register your books and follow their journey.') }}</p>
                        <a href="{{ route('register') }}" class="inline-flex min-h-[3.25rem] items-center justify-center rounded-lg bg-stamp px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-stamp-dark">{{ __('Create an account') }}</a>
                    </section>
                    <a href="{{ route('books.show', $zbid) }}" class="self-start font-display font-semibold text-stamp underline">{{ __('See its page') }}</a>
                @else
                    <div class="flex flex-col gap-2.5 sm:flex-row">
                        <a href="{{ route('books.show', $zbid) }}" class="inline-flex min-h-[3.25rem] items-center justify-center rounded-lg bg-stamp px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-stamp-dark">{{ __('See its page') }}</a>
                        <a href="{{ route('books.index') }}" class="inline-flex min-h-[3.25rem] items-center justify-center rounded-lg border-2 border-ink px-5 font-display text-[1.0625rem] font-bold hover:bg-white">{{ __('Go to My books') }}</a>
                    </div>
                    <p class="flex items-start gap-2.5 text-[0.95rem] text-ink-soft">
                        <svg class="mt-0.5 size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <span>{{ __('On its public page you appear as «a member»; «You» is only for you.') }}</span>
                    </p>
                @endif
            </section>
        </div>
    </div>
</x-layouts::app>
