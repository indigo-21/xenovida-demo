<x-public-layout
    title="Athletes"
    description="High protein, chef-made meals for people who train seriously. Hit your macros without touching a pan.">

    @php($menuUrl = route('home').'#menu')
    @php($plansUrl = route('home').'#plans')

    <!-- Hero -->
    <section class="hero-athletes text-white">
        <div class="container py-5">
            <div class="row align-items-center g-5 py-lg-4">
                <div class="col-lg-7">
                    <p class="eyebrow">Trusted by elite athletes</p>
                    <h1 class="display-4 fw-bold">Fuel built for people who train seriously.</h1>
                    <p class="lead my-4">High protein, chef-made meals delivered across the UK. Hit your macros without touching a pan, fresh and ready in 3 minutes.</p>
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <a href="{{ $menuUrl }}" class="btn btn-brand btn-lg">Claim your 50% off</a>
                        <span class="from-price">From <strong>₱6.95</strong>/meal</span>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block">
                    <div class="hero-visual ratio ratio-1x1" role="img" aria-label="Illustration of an athlete icon">
                        <div class="d-flex align-items-center justify-content-center"><i class="bi bi-trophy-fill" style="font-size:7rem;color:var(--pk-green)"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Trust strip -->
    <section class="trust-strip py-3" aria-label="Key figures">
        <div class="container">
            <div class="row text-center g-3">
                <div class="col-4 stat"><b>4.5/5</b><span>Trustpilot</span></div>
                <div class="col-4 stat"><b>3.4K</b><span>Reviews</span></div>
                <div class="col-4 stat"><b>11M+</b><span>Meals sold</span></div>
            </div>
        </div>
    </section>

    <!-- Sports -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-4 reveal">
                <h2 class="section-title">From Olympians to weekend warriors</h2>
                <p class="text-muted mb-0">Whatever you train for, the plan adapts.</p>
            </div>
            <div class="row g-3">
                <div class="col-6 col-md-3 reveal"><div class="card sport-card"><i class="bi bi-lightning-charge-fill"></i><h3 class="h6 mt-2 mb-0">CrossFit</h3></div></div>
                <div class="col-6 col-md-3 reveal"><div class="card sport-card"><i class="bi bi-bicycle"></i><h3 class="h6 mt-2 mb-0">Endurance</h3></div></div>
                <div class="col-6 col-md-3 reveal"><div class="card sport-card"><i class="bi bi-person-arms-up"></i><h3 class="h6 mt-2 mb-0">Strength</h3></div></div>
                <div class="col-6 col-md-3 reveal"><div class="card sport-card"><i class="bi bi-trophy"></i><h3 class="h6 mt-2 mb-0">Team sports</h3></div></div>
            </div>
        </div>
    </section>

    <!-- Benefits -->
    <section class="py-5 bg-soft">
        <div class="container">
            <div class="text-center mb-5 reveal">
                <h2 class="section-title">Performance and nutrition benefits</h2>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4 reveal"><div class="d-flex gap-3"><span class="benefit-icon"><i class="bi bi-activity"></i></span><div><h3 class="h5">40-50g protein per meal</h3><p class="text-muted mb-0">Support recovery and lean muscle with every plate.</p></div></div></div>
                <div class="col-md-6 col-lg-4 reveal"><div class="d-flex gap-3"><span class="benefit-icon"><i class="bi bi-bullseye"></i></span><div><h3 class="h5">Macros on the label</h3><p class="text-muted mb-0">Calories, protein, carbs and fat on every pack. No guesswork.</p></div></div></div>
                <div class="col-md-6 col-lg-4 reveal"><div class="d-flex gap-3"><span class="benefit-icon"><i class="bi bi-clock-history"></i></span><div><h3 class="h5">Ready in 3 minutes</h3><p class="text-muted mb-0">Refuel straight after training, with no cooking.</p></div></div></div>
                <div class="col-md-6 col-lg-4 reveal"><div class="d-flex gap-3"><span class="benefit-icon"><i class="bi bi-arrows-expand"></i></span><div><h3 class="h5">Regular or Large</h3><p class="text-muted mb-0">Large portions add about 35% more calories for bulking phases.</p></div></div></div>
                <div class="col-md-6 col-lg-4 reveal"><div class="d-flex gap-3"><span class="benefit-icon"><i class="bi bi-egg-fried"></i></span><div><h3 class="h5">Chef-made variety</h3><p class="text-muted mb-0">A rotating menu keeps training weeks from getting dull.</p></div></div></div>
                <div class="col-md-6 col-lg-4 reveal"><div class="d-flex gap-3"><span class="benefit-icon"><i class="bi bi-truck"></i></span><div><h3 class="h5">Flexible delivery</h3><p class="text-muted mb-0">Skip, pause or cancel around competition schedules.</p></div></div></div>
            </div>
        </div>
    </section>

    <!-- Protein calculator (theme/js/athletes.js) -->
    <section class="py-5" id="calculator">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5 reveal">
                    <h2 class="section-title">Work out your daily protein</h2>
                    <p class="text-muted">A common guide for active people is 1.6 to 2.2g per kg of bodyweight. This is a general estimate, not medical advice.</p>
                </div>
                <div class="col-lg-7 reveal">
                    <form id="proteinForm" class="card border-0 shadow-sm p-4" novalidate>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="weight" class="form-label fw-semibold">Bodyweight (kg)</label>
                                <input type="number" class="form-control" id="weight" min="30" max="250" value="80" required>
                                <div class="invalid-feedback">Enter a weight between 30 and 250.</div>
                            </div>
                            <div class="col-sm-6">
                                <label for="goal" class="form-label fw-semibold">Goal</label>
                                <select id="goal" class="form-select">
                                    <option value="1.6">Maintain / fat loss</option>
                                    <option value="1.9" selected>Performance</option>
                                    <option value="2.2">Muscle gain</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-4" aria-live="polite">
                            <div class="d-flex justify-content-between"><span>Daily target</span><strong id="protTarget">152g</strong></div>
                            <div class="macro-bar my-2"><span id="protBar" style="width:60%"></span></div>
                            <p class="mb-0 small text-muted" id="protHint"></p>
                        </div>
                        <a href="{{ $menuUrl }}" class="btn btn-brand mt-3 align-self-start">Pick your meals</a>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Day in the life -->
    <section class="py-5 bg-soft">
        <div class="container" style="max-width:820px">
            <div class="text-center mb-4 reveal">
                <h2 class="section-title">A day on a plan</h2>
                <p class="text-muted">An example schedule. Adjust meals to your training.</p>
            </div>
            <ul class="nav nav-pills day-tabs justify-content-center mb-3" role="tablist">
                <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#dayTrain" type="button" role="tab" aria-selected="true">Training day</button></li>
                <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#dayRest" type="button" role="tab" aria-selected="false">Rest day</button></li>
            </ul>
            <div class="tab-content card border-0 shadow-sm px-4 py-2">
                <div class="tab-pane fade show active" id="dayTrain" role="tabpanel">
                    <div class="day-row"><time>07:00</time><div><strong>Breakfast</strong><br><span class="text-muted">High protein breakfast pot</span></div></div>
                    <div class="day-row"><time>12:30</time><div><strong>Lunch</strong><br><span class="text-muted">Chicken tikka with basmati rice</span></div></div>
                    <div class="day-row"><time>18:30</time><div><strong>Post-training</strong><br><span class="text-muted">Large steak and peppercorn mash</span></div></div>
                    <div class="day-row border-0"><time>21:00</time><div><strong>Dessert</strong><br><span class="text-muted">Vanilla protein pot</span></div></div>
                </div>
                <div class="tab-pane fade" id="dayRest" role="tabpanel">
                    <div class="day-row"><time>08:30</time><div><strong>Brunch</strong><br><span class="text-muted">Mini protein wraps</span></div></div>
                    <div class="day-row"><time>13:00</time><div><strong>Lunch</strong><br><span class="text-muted">Lemon herb chicken and greens</span></div></div>
                    <div class="day-row border-0"><time>19:00</time><div><strong>Dinner</strong><br><span class="text-muted">Chickpea and spinach dhal</span></div></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Plans -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-4 reveal">
                <h2 class="section-title">Meal plan highlights</h2>
                <p class="text-muted">Pick the plan that matches your training load.</p>
            </div>
            <div class="row g-4 justify-content-center">
                <div class="col-md-6 col-lg-4 reveal"><div class="card plan-card text-center p-4"><i class="bi bi-lightning-charge fs-1 text-info"></i><h3 class="h5 fw-bold mt-2">Performance</h3><p class="text-muted">Balanced Regular portions for steady training weeks.</p><ul class="list-unstyled small text-start mx-auto"><li>&#10003; 40-50g protein per meal</li><li>&#10003; Mixed menu</li><li>&#10003; 7 to 21 meals</li></ul><a href="{{ $plansUrl }}" class="btn btn-brand mt-auto">View plans</a></div></div>
                <div class="col-md-6 col-lg-4 reveal"><div class="card plan-card featured text-center p-4"><span class="plan-ribbon">Most popular</span><i class="bi bi-person-arms-up fs-1 text-info"></i><h3 class="h5 fw-bold mt-2">Muscle gain</h3><p class="text-muted">Large portions with about 35% more calories.</p><ul class="list-unstyled small text-start mx-auto"><li>&#10003; Large portions</li><li>&#10003; Highest protein meals</li><li>&#10003; 14 to 21 meals</li></ul><a href="{{ $plansUrl }}" class="btn btn-brand mt-auto">View plans</a></div></div>
                <div class="col-md-6 col-lg-4 reveal"><div class="card plan-card text-center p-4"><i class="bi bi-heart-pulse fs-1 text-info"></i><h3 class="h5 fw-bold mt-2">Lean and cut</h3><p class="text-muted">Lower calorie, high protein meals to protect muscle.</p><ul class="list-unstyled small text-start mx-auto"><li>&#10003; Lower calorie picks</li><li>&#10003; Low carb options</li><li>&#10003; 7 to 14 meals</li></ul><a href="{{ $plansUrl }}" class="btn btn-brand mt-auto">View plans</a></div></div>
            </div>
        </div>
    </section>

    <!-- Athletes -->
    <section class="py-5 bg-soft">
        <div class="container">
            <div class="text-center mb-4 reveal">
                <h2 class="section-title">Meet the squad</h2>
                <p class="text-muted">Placeholder profiles. Replace with real athlete names, photos and approved quotes.</p>
            </div>
            <div class="row g-4">
                @foreach ([
                    ['Sample Athlete A', 'Track and field', 'linear-gradient(135deg,#025b73,#28b4ab)'],
                    ['Sample Athlete B', 'CrossFit', 'linear-gradient(135deg,#28b4ab,#b6cd00)'],
                    ['Sample Athlete C', 'Boxing', 'linear-gradient(135deg,#b6cd00,#025b73)'],
                    ['Sample Athlete D', 'Swimming', 'linear-gradient(135deg,#022f3b,#28b4ab)'],
                ] as [$name, $sport, $gradient])
                    <div class="col-sm-6 col-lg-3 reveal">
                        <article class="card athlete-card">
                            <div class="athlete-photo" style="background:{{ $gradient }}"><i class="bi bi-person-fill"></i></div>
                            <div class="card-body">
                                <h3 class="h6 fw-bold mb-0">{{ $name }}</h3>
                                <small class="text-muted">{{ $sport }}</small>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center mb-4 reveal">What athletes say</h2>
            <div class="row g-4">
                <div class="col-md-4 reveal"><figure class="quote-card"><div class="stars" aria-label="5 stars">★★★★★</div><blockquote class="mt-2">Sample quote: hitting my protein target is no longer a chore.</blockquote><figcaption>Sample athlete, Strength</figcaption></figure></div>
                <div class="col-md-4 reveal"><figure class="quote-card"><div class="stars" aria-label="5 stars">★★★★★</div><blockquote class="mt-2">Sample quote: ready in minutes after a long session.</blockquote><figcaption>Sample athlete, Endurance</figcaption></figure></div>
                <div class="col-md-4 reveal"><figure class="quote-card"><div class="stars" aria-label="5 stars">★★★★★</div><blockquote class="mt-2">Sample quote: the Large portions suit my bulk perfectly.</blockquote><figcaption>Sample athlete, CrossFit</figcaption></figure></div>
            </div>
        </div>
    </section>

    <!-- Comparison -->
    <section class="py-5 bg-soft">
        <div class="container" style="max-width:820px">
            <h2 class="section-title text-center mb-4 reveal">Why athletes switch</h2>
            <div class="table-responsive reveal">
                <table class="table compare-table bg-white shadow-sm rounded">
                    <thead>
                        <tr>
                            <th scope="col"></th>
                            <th scope="col" class="text-center">{{ config('app.name') }}</th>
                            <th scope="col" class="text-center">Cooking yourself</th>
                            <th scope="col" class="text-center">Takeaway</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><th scope="row">Time to eat</th><td class="text-center yes">3 min</td><td class="text-center">45+ min</td><td class="text-center">Varies</td></tr>
                        <tr><th scope="row">Macros listed</th><td class="text-center yes"><i class="bi bi-check-lg"></i></td><td class="text-center">Manual</td><td class="text-center"><i class="bi bi-x-lg"></i></td></tr>
                        <tr><th scope="row">No washing up</th><td class="text-center yes"><i class="bi bi-check-lg"></i></td><td class="text-center"><i class="bi bi-x-lg"></i></td><td class="text-center"><i class="bi bi-check-lg"></i></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="py-5">
        <div class="container" style="max-width:800px">
            <h2 class="section-title text-center mb-4">Athlete FAQs</h2>
            <div class="accordion" id="athFaq">
                <x-public.faq-item id="a1" parent="athFaq" question="How much protein is in each meal?" :open="true">
                    Most mains have 40-50g. Exact macros are on each meal card.
                </x-public.faq-item>
                <x-public.faq-item id="a2" parent="athFaq" question="Can I fit meals around competition?">
                    Yes. Skip or pause deliveries whenever your schedule changes.
                </x-public.faq-item>
            </div>
        </div>
    </section>

    <x-public.cta
        title="Train hard. Eat well. Skip the cooking."
        text="Use code GOALS50 for 50% off your first box."
        label="Build your box"
        :href="$menuUrl" />

    <x-slot name="scripts">
        <script src="{{ asset('theme/js/athletes.js') }}"></script>
    </x-slot>
</x-public-layout>
