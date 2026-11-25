<x-public-layout
    description="Chef-made, high protein meals delivered to your door. Ready in 3 minutes."
    :cart="true">

    <!-- Hero -->
    <section class="hero text-white">
        <div class="container py-5">
            <div class="row align-items-center g-5 py-lg-4">
                <div class="col-lg-6">
                    <p class="eyebrow">High protein &middot; Chef made</p>
                    <h1 class="display-4 fw-bold">Healthy, high protein meals. Ready in 3 minutes.</h1>
                    <p class="lead my-4">40-50g protein per meal, delivered to your door. No shopping, no cooking, no washing up.</p>
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <a href="#menu" class="btn btn-brand btn-lg">Claim 50% off</a>
                        <span class="from-price">From <strong>£3.47</strong>/meal</span>
                    </div>
                    <ul class="list-inline hero-stats mt-4 mb-0">
                        <li class="list-inline-item"><i class="bi bi-star-fill"></i> 4.5/5 Trustpilot</li>
                        <li class="list-inline-item"><i class="bi bi-box-seam"></i> 11M+ meals sold</li>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <div class="hero-visual ratio ratio-4x3" role="img" aria-label="Illustration of a meal tray">
                        <div class="d-flex align-items-center justify-content-center">
                            <div class="tray">
                                <span class="tray-cell c1"></span><span class="tray-cell c2"></span><span class="tray-cell c3"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- USP strip -->
    <section class="usp py-4" aria-label="Benefits">
        <div class="container">
            <div class="row g-3 text-center">
                <div class="col-6 col-md-3"><i class="bi bi-lightning-charge"></i><span>Ready in 3 min</span></div>
                <div class="col-6 col-md-3"><i class="bi bi-egg-fried"></i><span>Chef-made</span></div>
                <div class="col-6 col-md-3"><i class="bi bi-truck"></i><span>UK-wide delivery</span></div>
                <div class="col-6 col-md-3"><i class="bi bi-pause-circle"></i><span>Pause or cancel anytime</span></div>
            </div>
        </div>
    </section>

    <!-- Menu (rendered by theme/js/main.js) -->
    <section id="menu" class="py-5">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="section-title">Choose your meals</h2>
                <p class="text-muted mb-0">Around 20-30 mains at any time, plus starters and desserts.</p>
            </div>

            <div class="menu-controls">
                <div class="d-flex flex-column flex-lg-row gap-3 justify-content-between align-items-lg-center">
                    <ul class="nav nav-pills category-tabs flex-nowrap overflow-auto" id="categoryTabs" role="tablist" aria-label="Categories"></ul>
                    <div class="btn-group portion-toggle" role="group" aria-label="Portion size">
                        <input type="radio" class="btn-check" name="portion" id="portReg" value="regular" checked>
                        <label class="btn" for="portReg">Regular</label>
                        <input type="radio" class="btn-check" name="portion" id="portLarge" value="large">
                        <label class="btn" for="portLarge">Large <small>+35% cals</small></label>
                    </div>
                </div>

                <div class="row g-2 mt-2 align-items-center">
                    <div class="col-12 col-md-5 col-lg-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-search"></i></span>
                            <input type="search" id="searchInput" class="form-control" placeholder="Search meals" aria-label="Search meals">
                        </div>
                    </div>
                    <div class="col-12 col-md-4 col-lg-3">
                        <select id="sortSelect" class="form-select" aria-label="Sort meals">
                            <option value="featured">Sort: Featured</option>
                            <option value="protein">Highest protein</option>
                            <option value="cals">Lowest calories</option>
                            <option value="price">Lowest price</option>
                        </select>
                    </div>
                    <div class="col-12 col-lg-5">
                        <div class="d-flex flex-wrap gap-2 justify-content-lg-end" id="dietChips" role="group" aria-label="Dietary filters"></div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center my-3">
                <span id="resultCount" class="text-muted small" aria-live="polite"></span>
                <button id="clearFilters" class="btn btn-link btn-sm p-0 d-none">Clear filters</button>
            </div>

            <div id="mealGrid" class="row g-3 g-lg-4"></div>
            <div id="emptyState" class="text-center py-5 d-none">
                <i class="bi bi-emoji-neutral display-4 text-muted"></i>
                <p class="mt-2">No meals match those filters.</p>
            </div>
        </div>
    </section>

    <!-- Plans (rendered by theme/js/main.js) -->
    <section id="plans" class="py-5 bg-soft">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="section-title">Meal plans for every goal</h2>
                <p class="text-muted">Pick a box size. Savings apply automatically.</p>
            </div>
            <div class="row g-4 justify-content-center" id="planGrid"></div>
        </div>
    </section>

    <!-- How -->
    <section id="how" class="py-5">
        <div class="container">
            <h2 class="section-title text-center mb-5">How it works</h2>
            <div class="row g-4 text-center">
                <div class="col-md-4"><div class="step"><span class="step-num">1</span><h3 class="h5">Choose your meals</h3><p class="text-muted">Pick from our rotating menu of high protein dishes.</p></div></div>
                <div class="col-md-4"><div class="step"><span class="step-num">2</span><h3 class="h5">We deliver</h3><p class="text-muted">Fresh meals arrive at your door on your chosen day.</p></div></div>
                <div class="col-md-4"><div class="step"><span class="step-num">3</span><h3 class="h5">Heat and eat</h3><p class="text-muted">Three minutes in the microwave. No washing up.</p></div></div>
            </div>
        </div>
    </section>

    <!-- Reviews -->
    <section id="reviews" class="py-5 bg-teal text-white">
        <div class="container">
            <h2 class="section-title text-center mb-4 text-white">Loved by people who train seriously</h2>
            <div class="row g-4">
                <div class="col-md-4"><figure class="review"><div class="stars" aria-label="5 stars">★★★★★</div><blockquote>Saves me hours every week and I always hit my macros.</blockquote><figcaption>Sample reviewer, London</figcaption></figure></div>
                <div class="col-md-4"><figure class="review"><div class="stars" aria-label="5 stars">★★★★★</div><blockquote>Tastes like proper food, not diet food. Portions are generous.</blockquote><figcaption>Sample reviewer, Leeds</figcaption></figure></div>
                <div class="col-md-4"><figure class="review"><div class="stars" aria-label="4 stars">★★★★☆</div><blockquote>Easy to pause when I travel. Delivery has been reliable.</blockquote><figcaption>Sample reviewer, Bristol</figcaption></figure></div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="py-5">
        <div class="container" style="max-width:800px">
            <h2 class="section-title text-center mb-4">Frequently asked questions</h2>
            <div class="accordion" id="faqAcc">
                <x-public.faq-item id="f1" parent="faqAcc" question="How do I heat the meals?" :open="true">
                    Microwave for around 3 minutes. Instructions are on every pack.
                </x-public.faq-item>
                <x-public.faq-item id="f2" parent="faqAcc" question="What is the difference between Regular and Large?">
                    Large portions have roughly 35% more calories, suited to muscle gain.
                </x-public.faq-item>
                <x-public.faq-item id="f3" parent="faqAcc" question="Can I pause or cancel?">
                    Yes. Skip a week, pause or cancel at any time from your account.
                </x-public.faq-item>
            </div>
        </div>
    </section>

    <x-public.cta
        title="Fill your fridge from £3.47/meal"
        text="Use code GOALS50 for 50% off your first box."
        label="Login"
        :href="route('login')" />

    <x-slot name="after">
        <!-- Basket -->
        <div class="offcanvas offcanvas-end" tabindex="-1" id="cartPanel" aria-labelledby="cartTitle">
            <div class="offcanvas-header">
                <h2 class="h5 mb-0" id="cartTitle">Your box</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column">
                <div id="cartItems" class="flex-grow-1"></div>
                <div class="cart-footer pt-3">
                    <div class="progress mb-2" style="height:8px"><div id="cartProgress" class="progress-bar" role="progressbar"></div></div>
                    <p id="cartHint" class="small text-muted"></p>
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span id="cartSub">£0.00</span></div>
                    <div class="d-flex justify-content-between text-success"><span>Discount</span><span id="cartDisc">-£0.00</span></div>
                    <div class="d-flex justify-content-between fw-bold fs-5 mb-3"><span>Total</span><span id="cartTotal">£0.00</span></div>
                    <button class="btn btn-brand w-100" id="checkoutBtn" disabled>Checkout</button>
                </div>
            </div>
        </div>

        <div class="toast-container position-fixed bottom-0 end-0 p-3">
            <div id="appToast" class="toast text-bg-dark" role="status" aria-live="polite"><div class="toast-body" id="toastBody"></div></div>
        </div>
    </x-slot>

    <x-slot name="scripts">
        <script src="{{ asset('theme/js/main.js') }}"></script>
    </x-slot>
</x-public-layout>
