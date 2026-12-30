{{--
    Help and guides. Images live in public/images/help, videos, posters and
    caption files in public/media/help. To swap one, replace the file in place,
    keep its name, and update the alt text, captions and transcript to match.
--}}
<x-layouts.app title="Help">
    <div class="space-y-12">

        {{-- Introduction --}}
        <header class="grid gap-6 border-b border-border pb-8 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <p class="font-mono text-xs uppercase tracking-[0.18em] text-muted">Guides</p>
                <h2 class="mt-2 max-w-[20ch] font-display text-[clamp(2.25rem,5vw,4rem)] font-semibold leading-[1] tracking-[-0.035em] text-fg">
                    How AXCESS works
                </h2>
            </div>
            <p class="max-w-[60ch] text-base leading-relaxed text-fg-soft lg:col-span-5 lg:self-end">
                Short guides to the roster, leave and standby duties. Each section has a picture of
                the screen. Both videos have captions and a transcript.
            </p>
        </header>

        {{-- Video: requesting leave --}}
        <section aria-labelledby="video-heading" class="grid gap-6 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <video controls preload="metadata" playsinline
                       width="1280" height="720"
                       poster="{{ asset('media/help/leave-walkthrough-poster.png') }}"
                       aria-describedby="video-transcript"
                       class="block h-auto w-full border border-border bg-card">
                    <source src="{{ asset('media/help/leave-walkthrough.mp4') }}" type="video/mp4">
                    <track kind="captions" srclang="en" label="English" default
                           src="{{ asset('media/help/leave-walkthrough.en.vtt') }}">
                    <p class="p-4 text-sm">
                        Your browser cannot play this video.
                        <a href="{{ asset('media/help/leave-walkthrough.mp4') }}" class="text-primary underline underline-offset-4">Download it</a> instead.
                    </p>
                </video>
            </div>

            <div class="lg:col-span-5">
                <h3 id="video-heading" class="font-display text-2xl font-semibold leading-tight tracking-[-0.03em] text-fg">Requesting leave</h3>
                <p class="mt-2 font-mono text-xs uppercase tracking-[0.14em] text-muted">Video · <span class="tabular">0:24</span> · Captions on</p>

                <div id="video-transcript" class="mt-4 border-t border-border pt-4">
                    <h4 class="text-sm font-semibold text-fg">Transcript</h4>
                    <ol class="mt-2 space-y-2 text-base leading-relaxed text-fg-soft">
                        <li><span class="font-mono text-sm text-muted">01</span> Open Leave from the side rail.</li>
                        <li><span class="font-mono text-sm text-muted">02</span> Choose the leave type, then the start and end dates.</li>
                        <li><span class="font-mono text-sm text-muted">03</span> Add a short reason and submit the request.</li>
                        <li><span class="font-mono text-sm text-muted">04</span> Your manager approves or rejects it. You will see the result on the Leave page.</li>
                    </ol>
                </div>
            </div>
        </section>

        {{-- Leave screens --}}
        <section aria-labelledby="leave-heading" class="border-t border-border pt-6">
            <h3 id="leave-heading" class="font-display text-2xl font-semibold leading-tight tracking-[-0.03em] text-fg">Leave, step by step</h3>

            <div class="mt-6 grid gap-6 md:grid-cols-12">
                <figure class="md:col-span-6">
                    <img src="{{ asset('images/help/leave-form.png') }}" width="1280" height="720" loading="lazy"
                         alt="The new leave request form: fields for leave type, start date, end date and reason, a Submit request button, and a panel showing 14 of 18 leave days remaining."
                         class="block h-auto w-full border border-border">
                    <figcaption class="mt-2 max-w-[60ch] text-sm leading-relaxed text-muted">
                        Staff fill in the request. Your remaining balance is shown beside the form.
                    </figcaption>
                </figure>

                <figure class="md:col-span-6">
                    <img src="{{ asset('images/help/leave-approval.png') }}" width="1280" height="720" loading="lazy"
                         alt="A manager's list of pending leave requests, each row with Approve and Reject buttons."
                         class="block h-auto w-full border border-border">
                    <figcaption class="mt-2 max-w-[60ch] text-sm leading-relaxed text-muted">
                        Managers and admins see pending requests and approve or reject each one.
                    </figcaption>
                </figure>
            </div>
        </section>

        {{-- Roster --}}
        <section aria-labelledby="roster-heading" class="grid gap-6 border-t border-border pt-6 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <h3 id="roster-heading" class="font-display text-2xl font-semibold leading-tight tracking-[-0.03em] text-fg">Reading the roster</h3>
                <p class="mt-3 max-w-[60ch] text-base leading-relaxed text-fg-soft">
                    Schedule shows one row per person and one column per day. Each block is a shift;
                    open it to see times and breaks. Switch between day, week and month from the toolbar.
                </p>
            </div>
            <figure class="lg:col-span-8">
                <img src="{{ asset('images/help/roster-week.png') }}" width="1280" height="720" loading="lazy"
                     alt="The weekly roster: staff names down the left, Monday to Sunday across the top, and shift blocks in the cells."
                     class="block h-auto w-full border border-border">
                <figcaption class="mt-2 max-w-[60ch] text-sm leading-relaxed text-muted">Week view of the schedule.</figcaption>
            </figure>
        </section>

        {{-- Coverage --}}
        <section aria-labelledby="coverage-heading" class="grid gap-6 border-t border-border pt-6 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <h3 id="coverage-heading" class="font-display text-2xl font-semibold leading-tight tracking-[-0.03em] text-fg">How coverage is counted</h3>
                <p class="mt-3 max-w-[60ch] text-base leading-relaxed text-fg-soft">
                    Each role has a required headcount. The bar fills as people are rostered.
                    A role marked <strong class="font-semibold">Short</strong> needs more people before the shift starts.
                </p>
            </div>

            <figure class="lg:col-span-7">
                <img src="{{ asset('images/help/today-coverage.png') }}" width="1280" height="720" loading="lazy"
                     alt="The Today board: coverage bars for Doctors 3 of 3, Nurses 4 of 5, Pharmacy 2 of 2 and Reception 1 of 2."
                     class="block h-auto w-full border border-border">
                <figcaption class="mt-2 max-w-[60ch] text-sm leading-relaxed text-muted">Coverage on the Today board, staffed against required.</figcaption>
            </figure>
        </section>

        {{-- Standby + handover video --}}
        <section aria-labelledby="standby-heading" class="grid gap-6 border-t border-border pt-6 lg:grid-cols-12">
            <figure class="lg:col-span-7">
                <img src="{{ asset('images/help/standby-list.png') }}" width="1280" height="720" loading="lazy"
                     alt="The standby list: one row per date with the person on call for that day."
                     class="block h-auto w-full border border-border">
                <figcaption class="mt-2 max-w-[60ch] text-sm leading-relaxed text-muted">Standby duties for the coming days.</figcaption>
            </figure>

            <div class="lg:col-span-5">
                <h3 id="standby-heading" class="font-display text-2xl font-semibold leading-tight tracking-[-0.03em] text-fg">Standby and shift handover</h3>
                <p class="mt-3 max-w-[60ch] text-base leading-relaxed text-fg-soft">
                    Managers assign one person on call for each day. Watch the handover briefing
                    before your first standby duty.
                </p>

                <div class="mt-5 border-t border-border pt-4">
                    <p id="handover-label" class="text-sm font-semibold text-fg">
                        Video · Handover briefing · <span class="tabular">0:18</span> · Captions on
                    </p>
                    <video controls preload="metadata" playsinline
                           width="1280" height="720"
                           poster="{{ asset('media/help/handover-briefing-poster.png') }}"
                           aria-labelledby="handover-label" aria-describedby="handover-transcript"
                           class="mt-2 block h-auto w-full border border-border bg-card">
                        <source src="{{ asset('media/help/handover-briefing.mp4') }}" type="video/mp4">
                        <track kind="captions" srclang="en" label="English" default
                               src="{{ asset('media/help/handover-briefing.en.vtt') }}">
                        <p class="p-4 text-sm">
                            Your browser cannot play this video.
                            <a href="{{ asset('media/help/handover-briefing.mp4') }}" class="text-primary underline underline-offset-4">Download it</a> instead.
                        </p>
                    </video>

                    <details class="mt-3">
                        <summary class="cursor-pointer py-2 text-sm font-medium text-fg underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">Read the transcript</summary>
                        <div id="handover-transcript" class="mt-2 max-w-[60ch] space-y-2 text-base leading-relaxed text-fg-soft">
                            <p>Before you hand over, check the Today board for any role marked Short.</p>
                            <p>Tell the incoming team about open tasks and patients who need follow-up.</p>
                            <p>If you are on standby, keep your phone on and reach the branch within the agreed time.</p>
                        </div>
                    </details>
                </div>
            </div>
        </section>

    </div>
</x-layouts.app>
