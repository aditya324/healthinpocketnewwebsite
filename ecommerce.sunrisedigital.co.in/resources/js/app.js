import lottie from 'lottie-web';
import searchAnimation from '../lottie/search.json';
import whatsappAnimation from '../lottie/whatsapp.json';

document.querySelectorAll('[data-lottie="search"]').forEach((element) => {
    const animation = lottie.loadAnimation({
        container: element,
        renderer: 'svg',
        loop: false,
        autoplay: true,
        animationData: searchAnimation,
    });

    element.closest('button')?.addEventListener('mouseenter', () => {
        animation.goToAndPlay(0, true);
    });
});

document.querySelectorAll('[data-lottie="whatsapp"]').forEach((element) => {
    lottie.loadAnimation({
        container: element,
        renderer: 'svg',
        loop: true,
        autoplay: true,
        animationData: whatsappAnimation,
    });
});

document.querySelectorAll('[data-header-search]').forEach((form) => {
    const input = form.querySelector('[data-search-input]');
    const panel = form.querySelector('[data-search-panel]');
    let timer = 0;

    const close = () => {
        panel.hidden = true;
        panel.replaceChildren();
    };

    const show = (services) => {
        panel.replaceChildren();

        if (services.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'px-4 py-3 text-[#6f6a64]';
            empty.textContent = 'No matching services.';
            panel.append(empty);
            panel.hidden = false;

            return;
        }

        services.forEach((service) => {
            const link = document.createElement('a');
            link.href = service.url;
            link.className = 'block px-4 py-3 hover:bg-[#f7f4ef]';

            const name = document.createElement('span');
            name.className = 'block font-medium';
            name.textContent = service.name;

            const category = document.createElement('span');
            category.className = 'block text-xs text-[#8a8680]';
            category.textContent = service.category ?? '';

            link.append(name, category);
            panel.append(link);
        });

        panel.hidden = false;
    };

    input.addEventListener('input', () => {
        window.clearTimeout(timer);

        const term = input.value.trim();

        if (term.length < 2) {
            close();

            return;
        }

        timer = window.setTimeout(async () => {
            const response = await fetch(`${form.action}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok || input.value.trim() !== term) {
                return;
            }

            const data = await response.json();
            show(data.services ?? []);
        }, 200);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            close();
            event.stopPropagation();
        }
    });

    document.addEventListener('click', (event) => {
        if (!form.contains(event.target)) {
            close();
        }
    });
});

document.querySelectorAll('[data-store-menu]').forEach((menu) => {
    const openButton = document.querySelector('[data-store-menu-open]');

    const setOpen = (open) => {
        menu.hidden = !open;
        openButton?.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.classList.toggle('overflow-hidden', open);
    };

    openButton?.addEventListener('click', () => setOpen(true));

    menu.querySelectorAll('[data-store-menu-close]').forEach((button) => {
        button.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !menu.hidden) {
            setOpen(false);
        }
    });

    window.matchMedia('(min-width: 1024px)').addEventListener('change', (event) => {
        if (event.matches) {
            setOpen(false);
        }
    });
});

document.querySelectorAll('[data-menu]').forEach((menu) => {
    document.addEventListener('click', (event) => {
        if (!menu.open || menu.contains(event.target)) {
            return;
        }

        menu.open = false;
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            menu.open = false;
        }
    });
});

document.querySelectorAll('[data-banner]').forEach((banner) => {
    const track = banner.querySelector('[data-banner-track]');
    const dots = [...banner.querySelectorAll('[data-banner-dot]')];

    const setActive = () => {
        const index = Math.round(track.scrollLeft / track.clientWidth);

        dots.forEach((dot, dotIndex) => {
            dot.toggleAttribute('data-active', dotIndex === index);
        });
    };

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            track.scrollTo({ left: track.clientWidth * index, behavior: 'smooth' });
        });
    });

    track.addEventListener('scroll', setActive, { passive: true });

    let dragStartX = 0;
    let dragStartScroll = 0;
    let dragging = false;

    track.addEventListener('pointerdown', (event) => {
        if (event.target.closest('a, button')) {
            return;
        }

        dragging = true;
        dragStartX = event.clientX;
        dragStartScroll = track.scrollLeft;
        track.setPointerCapture(event.pointerId);
    });

    track.addEventListener('pointermove', (event) => {
        if (!dragging) {
            return;
        }

        track.scrollLeft = dragStartScroll - (event.clientX - dragStartX);
    });

    const endDrag = () => {
        dragging = false;
    };

    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let timer = null;
    let paused = false;

    const advance = () => {
        const width = track.clientWidth;

        if (!width || dots.length < 2) {
            return;
        }

        const index = Math.round(track.scrollLeft / width);
        const nextIndex = (index + 1) % dots.length;

        track.scrollTo({ left: width * nextIndex, behavior: 'smooth' });
    };

    const stop = () => {
        window.clearInterval(timer);
        timer = null;
    };

    const start = () => {
        stop();

        if (paused || reduceMotion) {
            return;
        }

        timer = window.setInterval(advance, 5000);
    };

    const pause = () => {
        paused = true;
        stop();
    };

    const resume = () => {
        paused = false;
        start();
    };

    banner.addEventListener('mouseenter', pause);
    banner.addEventListener('mouseleave', resume);
    banner.addEventListener('focusin', pause);
    banner.addEventListener('focusout', (event) => {
        if (!banner.contains(event.relatedTarget)) {
            resume();
        }
    });
    track.addEventListener('pointerdown', pause);
    track.addEventListener('pointerup', (event) => {
        if (event.pointerType === 'mouse' && banner.matches(':hover')) {
            return;
        }

        resume();
    });
    track.addEventListener('pointercancel', resume);

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
            return;
        }

        if (!paused) {
            start();
        }
    });

    start();
});

document.querySelectorAll('[data-sellers]').forEach((section) => {
    const track = section.querySelector('[data-sellers-track]');
    const previous = section.querySelector('[data-sellers-prev]');
    const next = section.querySelector('[data-sellers-next]');

    const step = () => {
        const card = track.querySelector('article');

        if (!card) {
            return track.clientWidth;
        }

        const gap = Number.parseFloat(getComputedStyle(track).columnGap) || 0;

        return card.getBoundingClientRect().width + gap;
    };

    const update = () => {
        const maxScroll = track.scrollWidth - track.clientWidth;

        previous.disabled = track.scrollLeft <= 2;
        next.disabled = track.scrollLeft >= maxScroll - 2;
    };

    previous.addEventListener('click', () => {
        track.scrollBy({ left: -step(), behavior: 'smooth' });
    });

    next.addEventListener('click', () => {
        track.scrollBy({ left: step(), behavior: 'smooth' });
    });

    track.addEventListener('scroll', update, { passive: true });
    update();
});

document.querySelectorAll('[data-pricing]').forEach((section) => {
    const toggles = [...section.querySelectorAll('[data-plan-toggle]')];
    const prices = [...section.querySelectorAll('[data-plan-price]')];
    const format = new Intl.NumberFormat('en-IN');

    const render = (yearly) => {
        toggles.forEach((toggle) => {
            toggle.checked = yearly;
        });

        prices.forEach((price) => {
            const amount = Number(yearly ? price.dataset.yearly : price.dataset.monthly);

            price.textContent = `₹${format.format(amount)}`;
        });

        section.querySelectorAll('[data-plan-interval]').forEach((input) => {
            input.value = yearly ? 'yearly' : 'monthly';
        });
    };

    toggles.forEach((toggle) => {
        toggle.addEventListener('change', () => render(toggle.checked));
    });
});

document.querySelectorAll('[data-catalog-filters]').forEach((form) => {
    const minNumber = form.querySelector('[data-price-min]');
    const maxNumber = form.querySelector('[data-price-max]');
    const minRange = form.querySelector('[data-range-min]');
    const maxRange = form.querySelector('[data-range-max]');
    const fill = form.querySelector('[data-range-fill]');

    const paint = () => {
        if (!minRange || !maxRange || !fill) {
            return;
        }

        const limit = Number(maxRange.max);
        let min = Number(minRange.value);
        let max = Number(maxRange.value);

        if (min > max) {
            [min, max] = [max, min];
        }

        fill.style.left = `${(min / limit) * 100}%`;
        fill.style.width = `${((max - min) / limit) * 100}%`;
    };

    const commitRange = () => {
        if (!minRange || !maxRange) {
            return;
        }

        let min = Number(minRange.value);
        let max = Number(maxRange.value);

        if (min > max) {
            [min, max] = [max, min];
            minRange.value = String(min);
            maxRange.value = String(max);
        }

        if (minNumber) {
            minNumber.value = min === 0 ? '' : String(min);
        }

        if (maxNumber) {
            maxNumber.value = max === Number(maxRange.max) ? '' : String(max);
        }

        form.querySelectorAll('[data-price-min], [data-price-max]').forEach((input) => {
            input.disabled = input.value === '';
        });

        const sort = form.querySelector('[name="sort"]');

        if (sort instanceof HTMLSelectElement && sort.value === 'recommended') {
            sort.disabled = true;
        }

        paint();
        document.getElementById('catalog-filters')?.requestSubmit();
    };

    minRange?.addEventListener('input', paint);
    maxRange?.addEventListener('input', paint);
    minRange?.addEventListener('change', commitRange);
    maxRange?.addEventListener('change', commitRange);
    paint();

    const panel = form.querySelector('[data-catalog-panel]');
    const openButton = form.querySelector('[data-catalog-panel-open]');
    const desktop = window.matchMedia('(min-width: 1024px)');

    const setOpen = (open) => {
        panel?.classList.toggle('max-lg:hidden', !open);
        openButton?.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.classList.toggle('overflow-hidden', open && !desktop.matches);
    };

    openButton?.addEventListener('click', () => setOpen(true));

    panel?.querySelectorAll('[data-catalog-panel-close]').forEach((button) => {
        button.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && openButton?.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
        }
    });

    desktop.addEventListener('change', () => setOpen(false));
});

document.querySelectorAll('[data-point-list]').forEach((list) => {
    const rows = list.querySelector('[data-point-rows]');
    const add = list.querySelector('[data-point-add]');

    const reindex = () => {
        rows.querySelectorAll('[data-point-row]').forEach((row, index) => {
            const title = row.querySelector('[data-point-title]');
            const body = row.querySelector('[data-point-body]');

            if (title) {
                title.name = `points[${index}][title]`;
            }

            if (body) {
                body.name = `points[${index}][body]`;
            }
        });
    };

    const bind = (row) => {
        row.querySelector('[data-point-remove]')?.addEventListener('click', () => {
            const all = rows.querySelectorAll('[data-point-row]');

            if (all.length === 1) {
                row.querySelectorAll('input, textarea').forEach((field) => {
                    field.value = '';
                });
                row.querySelector('[data-point-title]')?.focus();

                return;
            }

            row.remove();
            reindex();
        });
    };

    rows.querySelectorAll('[data-point-row]').forEach(bind);

    add?.addEventListener('click', () => {
        const row = rows.querySelector('[data-point-row]')?.cloneNode(true);

        if (!(row instanceof HTMLElement)) {
            return;
        }

        row.querySelectorAll('input, textarea').forEach((field) => {
            field.value = '';
        });

        rows.append(row);
        bind(row);
        reindex();
        row.querySelector('[data-point-title]')?.focus();
    });
});

document.querySelectorAll('[data-question-list]').forEach((list) => {
    const rows = list.querySelector('[data-question-rows]');
    const add = list.querySelector('[data-question-add]');
    const template = list.querySelector('[data-question-template]');

    const reindex = () => {
        rows?.querySelectorAll('[data-question-row]').forEach((row, index) => {
            const prompt = row.querySelector('[data-question-prompt]');
            const help = row.querySelector('[data-question-help]');
            const required = row.querySelector('[data-question-required]');

            if (prompt) {
                prompt.name = `questions[${index}][prompt]`;
            }

            if (help) {
                help.name = `questions[${index}][help]`;
            }

            if (required) {
                required.name = `questions[${index}][required]`;
            }
        });
    };

    const bind = (row) => {
        row.querySelector('[data-question-remove]')?.addEventListener('click', () => {
            row.remove();
            reindex();
        });
    };

    rows?.querySelectorAll('[data-question-row]').forEach(bind);

    add?.addEventListener('click', () => {
        const row = template?.content?.firstElementChild?.cloneNode(true);

        if (!(row instanceof HTMLElement) || !rows) {
            return;
        }

        rows.append(row);
        bind(row);
        reindex();
        row.querySelector('[data-question-prompt]')?.focus();
    });
});

document.querySelectorAll('[data-package-services]').forEach((root) => {
    const rows = root.querySelector('[data-package-rows]');
    const picker = root.querySelector('[data-package-picker]');
    const empty = root.querySelector('[data-package-empty]');

    const paint = () => {
        empty?.classList.toggle('hidden', rows.querySelector('[data-package-row]') !== null);
    };

    const bind = (row) => {
        row.querySelector('[data-package-remove]')?.addEventListener('click', () => {
            const input = row.querySelector('input');
            const option = document.createElement('option');
            option.value = input.value;
            option.textContent = row.dataset.serviceName || 'Service';
            picker.append(option);
            row.remove();
            paint();
        });
    };

    rows.querySelectorAll('[data-package-row]').forEach(bind);

    root.querySelector('[data-package-add]')?.addEventListener('click', () => {
        const option = picker.selectedOptions[0];

        if (!option || option.value === '') {
            return;
        }

        const row = document.createElement('div');
        row.dataset.packageRow = '';
        row.dataset.serviceName = option.textContent;
        row.className = 'flex items-center justify-between gap-3 rounded-xl border border-[#e4e0da] px-3 py-2';

        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'services[]';
        input.value = option.value;

        const label = document.createElement('span');
        label.className = 'block text-sm text-[#1a1a1a]';
        label.textContent = option.textContent;

        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.packageRemove = '';
        button.className = 'inline-flex h-9 shrink-0 items-center rounded-full px-3 text-sm font-medium text-[#9b2c2c]';
        button.textContent = 'Delete';

        row.append(input, label, button);
        rows.append(row);
        bind(row);
        option.remove();
        picker.value = '';
        paint();
    });
});

document.querySelectorAll('[data-image-input]').forEach((input) => {
    const preview = input.parentElement?.querySelector('[data-image-preview]');

    if (!(input instanceof HTMLInputElement) || !(preview instanceof HTMLImageElement)) {
        return;
    }

    input.addEventListener('change', () => {
        const file = input.files?.[0];

        if (!file) {
            return;
        }

        preview.src = URL.createObjectURL(file);
        preview.classList.remove('hidden');
    });
});

const categoryName = document.querySelector('#name');
const categorySlug = document.querySelector('[data-slug-from="name"]');

if (categoryName instanceof HTMLInputElement && categorySlug instanceof HTMLInputElement) {
    const toSlug = (value) => value
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    let followName = categorySlug.value === '' || categorySlug.value === toSlug(categoryName.value);

    const fillSlug = () => {
        if (!followName) {
            return;
        }

        categorySlug.value = toSlug(categoryName.value);
    };

    categoryName.addEventListener('input', fillSlug);
    fillSlug();
}

const adminConfirm = document.querySelector('[data-admin-confirm]');

if (adminConfirm) {
    const title = adminConfirm.querySelector('[data-confirm-title]');
    const body = adminConfirm.querySelector('[data-confirm-body]');
    const accept = adminConfirm.querySelector('[data-confirm-accept]');
    let pendingForm = null;

    const closeConfirm = () => {
        adminConfirm.classList.add('hidden');
        adminConfirm.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        pendingForm = null;
    };

    const openConfirm = (form) => {
        pendingForm = form;
        title.textContent = form.dataset.confirmTitle || 'Are you sure?';
        body.textContent = form.dataset.confirmBody || '';
        accept.textContent = form.dataset.confirmAccept || 'Confirm';
        accept.className = form.dataset.confirmTone === 'danger'
            ? 'inline-flex h-11 items-center rounded-full bg-[#9b2c2c] px-5 text-sm font-semibold text-white'
            : 'inline-flex h-11 items-center rounded-full bg-[#f5b400] px-5 text-sm font-semibold text-[#1a1a1a]';
        adminConfirm.classList.remove('hidden');
        adminConfirm.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        accept.focus();
    };

    document.querySelectorAll('form[data-confirm-title]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === '1') {
                return;
            }

            event.preventDefault();
            openConfirm(form);
        });
    });

    accept?.addEventListener('click', () => {
        if (!pendingForm) {
            return;
        }

        const form = pendingForm;
        form.dataset.confirmed = '1';
        closeConfirm();
        form.requestSubmit();
    });

    adminConfirm.querySelectorAll('[data-confirm-dismiss]').forEach((button) => {
        button.addEventListener('click', closeConfirm);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !adminConfirm.classList.contains('hidden')) {
            closeConfirm();
        }
    });
}

document.querySelectorAll('[data-service-options]').forEach((root) => {
    const summary = root.querySelector('[data-duration-summary]');
    const recommended = root.querySelector('[data-duration-recommended]');

    const select = (button, group) => {
        root.querySelectorAll(`[${group}]`).forEach((item) => {
            const pressed = item === button;
            item.setAttribute('aria-pressed', pressed ? 'true' : 'false');
            item.classList.toggle('border-[#e07a2f]', pressed);
            item.classList.toggle('text-[#1a1a1a]', pressed);
            item.classList.toggle('border-[#ece7e0]', !pressed);
            item.classList.toggle('text-[#6f6a64]', !pressed);
        });
    };

    const formatMoney = (amount) => `₹${Math.round(Number(amount)).toLocaleString('en-US')}`;

    const applyDuration = (button) => {
        const months = Number(button.dataset.months || 1);
        const total = Number(button.dataset.price);
        const compare = Number(button.dataset.compare || 0);

        document.querySelectorAll('[data-service-price]').forEach((price) => {
            price.textContent = formatMoney(total);
        });

        document.querySelectorAll('[data-service-compare-row]').forEach((row) => {
            row.classList.toggle('hidden', !(compare > 0));
        });

        if (compare > 0) {
            document.querySelectorAll('[data-service-compare]').forEach((price) => {
                price.textContent = formatMoney(compare);
            });
        }

        document.querySelectorAll('[data-billing-suffix]').forEach((suffix) => {
            suffix.classList.toggle('hidden', months !== 1);
        });

        document.querySelectorAll('[data-cart-months]').forEach((input) => {
            input.value = String(months);
        });
    };

    root.querySelectorAll('[data-duration]').forEach((button) => {
        button.addEventListener('click', () => {
            select(button, 'data-duration');
            if (summary) {
                summary.textContent = button.dataset.summary;
            }
            recommended?.classList.toggle('hidden', button.dataset.recommended !== '1');
            applyDuration(button);
        });
    });

    root.querySelectorAll('[data-audience]').forEach((button) => {
        button.addEventListener('click', () => select(button, 'data-audience'));
    });
});

document.querySelectorAll('[data-razorpay-checkout]').forEach((form) => {
    const button = form.querySelector('[data-checkout-button]');
    const error = form.querySelector('[data-checkout-error]');
    const token = form.querySelector('[name="_token"]')?.value ?? '';

    const fail = (message) => {
        if (error) {
            error.textContent = message;
            error.hidden = false;
        }

        if (button) {
            button.disabled = false;
        }
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (button) {
            button.disabled = true;
        }

        if (error) {
            error.hidden = true;
        }

        let payload = {};
        let response;

        try {
            response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: new FormData(form),
            });
            payload = await response.json();
        } catch {
            fail('Payment could not be started. Please try again.');

            return;
        }

        if (!response.ok) {
            const errors = payload.errors ? Object.values(payload.errors).flat() : [];
            fail(errors[0] || payload.message || 'This order was not placed.');

            return;
        }

        if (typeof window.Razorpay !== 'function') {
            fail('Payment could not be opened.');

            return;
        }

        const steps = Array.isArray(payload.steps) ? payload.steps : [];

        const fieldsFor = (step, payment) => (step.type === 'subscription'
            ? {
                razorpay_subscription_id: step.subscription_id,
                razorpay_payment_id: payment.razorpay_payment_id,
                razorpay_signature: payment.razorpay_signature,
            }
            : {
                razorpay_order_id: step.order_id,
                razorpay_payment_id: payment.razorpay_payment_id,
                razorpay_signature: payment.razorpay_signature,
            });

        const submit = (step, payment) => {
            const confirm = document.createElement('form');
            confirm.method = 'POST';
            confirm.action = form.dataset.confirm;

            Object.entries({
                _token: token,
                ...fieldsFor(step, payment),
            }).forEach(([name, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                confirm.append(input);
            });

            document.body.append(confirm);
            confirm.submit();
        };

        const openAt = (index) => {
            const step = steps[index];

            if (!step) {
                fail('Payment could not be opened.');

                return;
            }

            const options = {
                key: payload.key,
                name: payload.name,
                description: step.description,
                prefill: payload.prefill,
                theme: { color: '#f5b400' },
                modal: {
                    ondismiss() {
                        if (index > 0 && form.dataset.cart) {
                            window.location = form.dataset.cart;

                            return;
                        }

                        if (button) {
                            button.disabled = false;
                        }
                    },
                },
                handler(payment) {
                    if (index < steps.length - 1) {
                        const body = new FormData();
                        body.append('_token', token);
                        Object.entries(fieldsFor(step, payment)).forEach(([name, value]) => body.append(name, value));

                        fetch(form.dataset.confirm, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body,
                        }).then((confirmed) => {
                            if (!confirmed.ok) {
                                fail('Payment could not be confirmed.');

                                return;
                            }

                            openAt(index + 1);
                        }).catch(() => fail('Payment could not be confirmed.'));

                        return;
                    }

                    submit(step, payment);
                },
            };

            if (step.type === 'subscription') {
                options.subscription_id = step.subscription_id;
            } else {
                options.order_id = step.order_id;
                options.amount = step.amount;
                options.currency = step.currency;
            }

            const checkout = new window.Razorpay(options);

            checkout.on('payment.failed', () => {
                fail('Payment was not completed.');
            });

            checkout.open();
        };

        openAt(0);
    });
});

document.querySelectorAll('[data-rating-picker]').forEach((picker) => {
    const label = picker.querySelector('[data-rating-label]');

    const paint = (value) => {
        picker.querySelectorAll('[data-star]').forEach((star) => {
            const on = Number(star.dataset.star) <= value;
            star.classList.toggle('text-[#f5b400]', on);
            star.classList.toggle('text-[#e4ddd4]', ! on);
        });

        if (label && value > 0) {
            label.textContent = `${value} of 5`;
        }
    };

    const selected = () => Number(picker.querySelector('input:checked')?.value || 0);

    paint(selected());
    picker.addEventListener('change', () => paint(selected()));

    picker.querySelectorAll('[data-star]').forEach((star) => {
        star.addEventListener('mouseenter', () => paint(Number(star.dataset.star)));
    });

    picker.addEventListener('mouseleave', () => paint(selected()));
});

document.querySelectorAll('[data-share]').forEach((button) => {
    button.addEventListener('click', async () => {
        const url = button.dataset.shareUrl;

        if (navigator.share) {
            try {
                await navigator.share({ title: document.title, url });
            } catch (error) {
                if (error?.name !== 'AbortError') {
                    window.prompt('Copy this link', url);
                }
            }

            return;
        }

        window.prompt('Copy this link', url);
    });
});

document.querySelectorAll('[data-deal-ends]').forEach((node) => {
    const ends = Date.parse(node.dataset.dealEnds);

    const label = () => {
        const seconds = Math.floor((ends - Date.now()) / 1000);

        if (Number.isNaN(ends) || seconds <= 0) {
            node.textContent = 'Deal ended';

            return;
        }

        const days = Math.floor(seconds / 86400);
        const hours = Math.floor((seconds % 86400) / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        const remain = seconds % 60;

        if (days > 0) {
            node.textContent = `Ends in ${days}d ${hours}h`;
        } else if (hours > 0) {
            node.textContent = `Ends in ${hours}h ${minutes}m`;
        } else {
            node.textContent = `Ends in ${minutes}m ${remain}s`;
        }
    };

    label();
    window.setInterval(label, 1000);
});

const voiceBeep = async (frequency, times) => {
    const context = new AudioContext();

    await context.resume();

    for (let index = 0; index < times; index += 1) {
        const start = context.currentTime + index * 0.18;
        const oscillator = context.createOscillator();
        const gain = context.createGain();

        oscillator.type = 'sine';
        oscillator.frequency.value = frequency;
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(0.08, start + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.12);
        oscillator.connect(gain);
        gain.connect(context.destination);
        oscillator.start(start);
        oscillator.stop(start + 0.13);
    }

    window.setTimeout(() => context.close(), times * 180 + 200);
};

document.querySelectorAll('[data-voice]').forEach((root) => {
    const button = root.querySelector('[data-voice-record]');
    const dot = root.querySelector('[data-voice-dot]');
    const status = root.querySelector('[data-voice-status]');
    const field = root.querySelector('textarea');
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    let recognition = null;
    let listening = false;
    let announced = false;
    let base = '';
    let stopTimer = null;
    let tick = null;
    let startedAt = 0;

    const setStatus = (message) => {
        if (!status) {
            return;
        }

        status.textContent = message;
        status.classList.toggle('hidden', message === '');
    };

    const clock = (milliseconds) => {
        const seconds = Math.floor(milliseconds / 1000);

        return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
    };

    const setListening = (active) => {
        dot?.classList.toggle('hidden', !active);
        button?.setAttribute('aria-pressed', active ? 'true' : 'false');
        button?.setAttribute('aria-label', active ? 'Stop speaking' : 'Speak into this answer');

        if (active) {
            if (tick === null) {
                startedAt = Date.now();
                tick = window.setInterval(() => setStatus(`Listening ${clock(Date.now() - startedAt)}`), 250);
            }

            setStatus(`Listening ${clock(Date.now() - startedAt)}`);

            return;
        }

        window.clearInterval(tick);
        tick = null;
    };

    const writeSpeech = (event) => {
        let spoken = '';

        for (let index = 0; index < event.results.length; index += 1) {
            spoken += event.results[index][0].transcript;
        }

        spoken = spoken.trim();
        const existing = base.trim();
        field.value = spoken === '' ? existing : `${existing}${existing === '' ? '' : ' '}${spoken}`;
        field.dispatchEvent(new Event('input', { bubbles: true }));
    };

    button?.addEventListener('click', async () => {
        if (!SpeechRecognition || !field) {
            setStatus('This browser cannot type what you say. Type the answer instead.');

            return;
        }

        if (listening && recognition) {
            listening = false;
            window.clearTimeout(stopTimer);
            recognition.stop();
            await voiceBeep(440, 1);
            setListening(false);
            setStatus('');

            return;
        }

        recognition = new SpeechRecognition();
        recognition.continuous = true;
        recognition.interimResults = true;
        recognition.lang = navigator.language?.toLowerCase().startsWith('en') ? navigator.language : 'en-IN';
        base = field.value;
        announced = false;
        listening = true;
        setStatus('The browser is asking for the microphone. Choose Allow.');

        recognition.onstart = () => {
            if (!announced) {
                announced = true;
                voiceBeep(880, 2);
            }

            setListening(true);
        };

        recognition.onresult = (event) => {
            writeSpeech(event);
        };

        recognition.onerror = (event) => {
            if (event.error === 'no-speech' || event.error === 'aborted') {
                return;
            }

            listening = false;
            setListening(false);

            if (event.error === 'not-allowed') {
                setStatus('The browser blocked the microphone. Allow it from the lock icon in the address bar, then try again.');

                return;
            }

            if (event.error === 'audio-capture') {
                setStatus('No microphone was found. Connect one and try again.');

                return;
            }

            setStatus('The words could not be heard. Try again.');
        };

        recognition.onend = () => {
            if (!listening) {
                setListening(false);

                return;
            }

            try {
                recognition.start();
            } catch (error) {
                listening = false;
                setListening(false);
            }
        };

        try {
            recognition.start();
        } catch (error) {
            listening = false;
            setStatus('The browser could not open the microphone. Try again.');

            return;
        }

        stopTimer = window.setTimeout(() => {
            if (listening) {
                listening = false;
                recognition.stop();
                setListening(false);
                setStatus('');
            }
        }, 120000);
    });
});

document.querySelectorAll('[data-onboarding]').forEach((form) => {
    const url = form.dataset.onboardingDraft;
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    if (!url || !token) {
        return;
    }

    let timer = null;

    const save = (keepalive) => {
        window.clearTimeout(timer);
        timer = null;

        window.fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                Accept: 'application/json',
            },
            body: new FormData(form),
            keepalive,
        }).catch(() => {});
    };

    form.addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => save(false), 400);
    });

    window.addEventListener('pagehide', () => save(true));

    const fields = [...form.querySelectorAll('textarea')];
    const hasAnswer = fields.some((field) => field.value.trim() !== '');
    const next = fields.find((field) => field.value.trim() === '');

    if (hasAnswer && next) {
        next.scrollIntoView({ block: 'center' });
    }
});

document.querySelectorAll('[data-process]').forEach((section) => {
    const rail = section.querySelector('[data-rail]');
    const bird = section.querySelector('[data-bird]');
    const steps = [...section.querySelectorAll('[data-step]')];
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let flight = 0;

    if (!rail || !bird || steps.length === 0) {
        return;
    }

    const flyTo = (step, animate) => {
        if (rail.offsetParent === null) {
            steps.forEach((item) => item.classList.remove('is-active'));

            return;
        }

        const railBox = rail.getBoundingClientRect();
        const box = step.getBoundingClientRect();
        const x = box.left + box.width / 2 - railBox.left;
        const previous = bird.dataset.x === undefined ? x : Number(bird.dataset.x);
        const distance = Math.abs(x - previous);

        if (x < previous - 8) {
            bird.classList.add('is-facing-left');
        } else if (x > previous + 8) {
            bird.classList.remove('is-facing-left');
        }

        bird.dataset.x = String(x);
        bird.style.setProperty('--flight', `${Math.min(1, Math.max(0.5, 0.36 + distance / 1400))}s`);
        bird.style.left = `${x}px`;

        steps.forEach((item) => {
            item.classList.toggle('is-active', item === step);
        });

        if (!animate || motion || distance < 2) {
            return;
        }

        const id = ++flight;
        bird.classList.remove('is-flying');
        void bird.offsetWidth;
        bird.classList.add('is-flying');

        bird.addEventListener('animationend', function land(event) {
            if (event.animationName !== 'bird-flight') {
                return;
            }

            bird.removeEventListener('animationend', land);

            if (id !== flight) {
                return;
            }

            bird.classList.remove('is-flying');
        });
    };

    steps.forEach((step) => {
        step.addEventListener('mouseenter', () => flyTo(step, true));
        step.addEventListener('focusin', () => flyTo(step, true));
    });

    const start = steps[0];
    flyTo(start, false);
    bird.classList.add('is-ready');

    window.addEventListener('resize', () => {
        const current = steps.find((step) => step.classList.contains('is-active')) ?? start;
        flyTo(current, false);
    });
});

document.querySelectorAll('[data-portfolio]').forEach((section) => {
    const buttons = [...section.querySelectorAll('[data-filter]')];
    const projects = [...section.querySelectorAll('[data-project]')];
    const counter = section.querySelector('[data-portfolio-count]');
    const animated = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const apply = (filter) => {
        let visible = 0;

        projects.forEach((project) => {
            const matches = filter === 'All' || project.dataset.categories.split('|').includes(filter);

            project.hidden = !matches;
            project.classList.remove('project-enter');

            if (!matches) {
                return;
            }

            visible += 1;

            const number = project.querySelector('[data-project-number]');

            if (number) {
                number.textContent = String(visible).padStart(2, '0');
            }

            if (animated) {
                void project.offsetWidth;
                project.classList.add('project-enter');
            }
        });

        buttons.forEach((button) => {
            const active = button.dataset.filter === filter;

            button.toggleAttribute('data-active', active);
            button.setAttribute('aria-pressed', String(active));
        });

        if (counter) {
            counter.textContent = `${visible} ${visible === 1 ? 'project' : 'projects'}`;
        }
    };

    buttons.forEach((button) => {
        button.addEventListener('click', () => apply(button.dataset.filter));
    });
});

document.querySelectorAll('[data-count]').forEach((element) => {
    const target = Number(element.dataset.count);

    if (!Number.isFinite(target)) {
        return;
    }

    const format = (value) => Math.round(value).toLocaleString('en-IN');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduced) {
        element.textContent = format(target);

        return;
    }

    const play = () => {
        const started = performance.now();
        const duration = 1600;

        const tick = (now) => {
            const progress = Math.min(1, (now - started) / duration);
            const eased = 1 - (1 - progress) ** 3;

            element.textContent = format(target * eased);

            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };

        requestAnimationFrame(tick);
    };

    const group = element.closest('[data-counters]');
    const delay = group ? [...group.querySelectorAll('[data-count]')].indexOf(element) * 70 : 0;

    if (!('IntersectionObserver' in window)) {
        window.setTimeout(play, delay);

        return;
    }

    const observer = new IntersectionObserver((entries) => {
        if (!entries.some((entry) => entry.isIntersecting)) {
            return;
        }

        observer.disconnect();
        window.setTimeout(play, delay);
    }, { threshold: 0.6 });

    observer.observe(element);
});

document.querySelectorAll('[data-onboarding-complete]').forEach((overlay) => {
    const close = () => {
        overlay.classList.add('pointer-events-none', 'opacity-0');
        window.setTimeout(() => overlay.remove(), 500);
    };

    overlay.querySelector('[data-onboarding-enter]')?.addEventListener('click', close);
    window.setTimeout(close, 4200);
});

const chatLinkHosts = [window.location.hostname, 'wa.me', 'sunrisedigital.co.in', 'www.sunrisedigital.co.in'];

const chatUrl = (href) => {
    try {
        const url = new URL(href, window.location.href);

        return ['http:', 'https:'].includes(url.protocol) && chatLinkHosts.includes(url.hostname) ? url : null;
    } catch {
        return null;
    }
};

const chatLinkLabel = (url) => {
    if (url.hostname === 'wa.me') {
        return 'Chat on WhatsApp';
    }

    return url.pathname.startsWith('/support') ? 'Open support form' : 'View details';
};

const chatLink = (url, label) => {
    const link = document.createElement('a');

    link.href = url.href;
    link.textContent = label;
    link.className = 'font-semibold text-[#8a6914] underline decoration-[#f5b400] decoration-2 underline-offset-2 hover:text-[#1a1a1a]';

    if (url.hostname !== window.location.hostname) {
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
    }

    return link;
};

const appendChatInline = (parent, text) => {
    const pattern = /\[([^\]]+)\]\((\S+?)\)|\*\*([^*]+)\*\*|(https?:\/\/[^\s<]*[^\s<.,;:!?)\]])/g;
    let last = 0;

    for (const match of text.matchAll(pattern)) {
        if (match.index > last) {
            parent.append(text.slice(last, match.index));
        }

        if (match[1] !== undefined) {
            const url = chatUrl(match[2]);
            const label = match[1].replace(/\*\*/g, '');

            parent.append(url ? chatLink(url, label) : label);
        } else if (match[3] !== undefined) {
            const strong = document.createElement('strong');

            strong.className = 'font-semibold';
            appendChatInline(strong, match[3]);
            parent.append(strong);
        } else {
            const url = chatUrl(match[4]);

            parent.append(url ? chatLink(url, chatLinkLabel(url)) : match[4]);
        }

        last = match.index + match[0].length;
    }

    if (last < text.length) {
        parent.append(text.slice(last));
    }
};

const renderChatText = (target, text) => {
    let list = null;
    let paragraph = null;

    target.replaceChildren();

    text.replace(/\r\n?/g, '\n').split('\n').forEach((raw) => {
        const line = raw.trim();

        if (line === '') {
            list = null;
            paragraph = null;

            return;
        }

        const bullet = line.match(/^[-*•]\s+(.*)$/);
        const numbered = line.match(/^\d+[.)]\s+(.*)$/);
        const item = bullet ?? numbered;

        if (item) {
            const tag = bullet ? 'ul' : 'ol';

            if (list === null || list.tagName.toLowerCase() !== tag) {
                list = document.createElement(tag);
                list.className = `${bullet ? 'list-disc' : 'list-decimal'} space-y-1 pl-5`;
                target.append(list);
            }

            paragraph = null;

            const entry = document.createElement('li');

            appendChatInline(entry, item[1]);
            list.append(entry);

            return;
        }

        list = null;

        const heading = line.match(/^#{1,4}\s+(.*)$/);

        if (heading) {
            const title = document.createElement('p');

            title.className = 'font-semibold';
            appendChatInline(title, heading[1]);
            target.append(title);
            paragraph = null;

            return;
        }

        if (paragraph === null) {
            paragraph = document.createElement('p');
            target.append(paragraph);
        } else {
            paragraph.append(document.createElement('br'));
        }

        appendChatInline(paragraph, line);
    });
};

document.querySelectorAll('[data-chatbot]').forEach((root) => {
    const openButton = root.querySelector('[data-chatbot-open]');
    const panel = root.querySelector('[data-chatbot-panel]');
    const dialog = root.querySelector('[data-chatbot-dialog]');
    const avatar = root.querySelector('[data-chatbot-avatar]');
    const resetButton = root.querySelector('[data-chatbot-reset]');
    const closeButton = root.querySelector('[data-chatbot-close]');
    const log = root.querySelector('[data-chatbot-log]');
    const starters = root.querySelector('[data-chatbot-starters]');
    const form = root.querySelector('[data-chatbot-form]');
    const input = root.querySelector('[data-chatbot-input]');
    const send = root.querySelector('[data-chatbot-send]');
    const endpoint = root.dataset.chatbotEndpoint;
    const token = form.querySelector('[name="_token"]')?.value ?? '';
    const storageKey = 'sunrise-chatbot-history';
    const failureText = 'I am sorry, I could not answer that just now. Please try again in a moment, or reach out through the support form.';
    const busyText = 'You are sending messages quite quickly. Please take a short pause and try again, and I will be right here.';
    const greetingText = root.dataset.chatbotGreeting || 'Hi there! I am the Sunrise assistant. I can help with our services, packages and pricing.';
    const parseList = (value) => {
        try {
            const list = JSON.parse(value ?? '[]');

            return Array.isArray(list) ? list.filter((item) => typeof item === 'string') : [];
        } catch {
            return [];
        }
    };
    const parseContext = (value) => {
        try {
            const parsed = JSON.parse(value ?? 'null');

            return parsed && typeof parsed.type === 'string' && typeof parsed.slug === 'string' ? parsed : null;
        } catch {
            return null;
        }
    };
    const starterPrompts = parseList(root.dataset.chatbotStarters);
    const followupPrompts = parseList(root.dataset.chatbotFollowups);
    const context = parseContext(root.dataset.chatbotContext);
    const whatsappUrl = root.dataset.chatbotWhatsapp || null;
    const supportUrl = root.dataset.chatbotSupport || '/support';
    const quoteUrl = root.dataset.chatbotQuote || null;
    const eventUrl = root.dataset.chatbotEvent;
    const leadUrl = root.dataset.chatbotLead;
    const guideUrl = root.dataset.chatbotGuide;
    const recommendUrl = root.dataset.chatbotRecommend;
    const compareUrl = root.dataset.chatbotCompare;
    const feedbackUrl = root.dataset.chatbotFeedback;
    const callUrl = root.dataset.chatbotCall;
    const cartUrl = root.dataset.chatbotCart || '/cart';
    const nudgeText = root.dataset.chatbotNudge || '';

    const logEvent = (type) => {
        fetch(eventUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ type }),
            keepalive: true,
        }).catch(() => {});
    };

    const conversationKey = 'sunrise-chatbot-conversation';
    const newConversationId = () => window.crypto?.randomUUID?.() ?? `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
    let conversationId = null;

    // The server counts messages per conversation, so a new chat starts a new count.
    const startNewConversation = () => {
        conversationId = newConversationId();

        try {
            window.sessionStorage.setItem(conversationKey, conversationId);
        } catch {}
    };

    try {
        conversationId = window.sessionStorage.getItem(conversationKey);
    } catch {}

    if (!conversationId) {
        startNewConversation();
    }

    const customerKey = 'sunrise-chatbot-customer';
    const customerId = root.dataset.chatbotCustomer ?? '';

    try {
        // A different customer, or a guest after signing out, must not see the earlier chat.
        if (window.sessionStorage.getItem(customerKey) !== customerId) {
            window.sessionStorage.removeItem(storageKey);
            window.sessionStorage.setItem(customerKey, customerId);
            startNewConversation();
        }
    } catch {}

    let history = [];

    try {
        const stored = JSON.parse(window.sessionStorage.getItem(storageKey) ?? '[]');
        history = Array.isArray(stored) ? stored : [];
    } catch {
        history = [];
    }

    const save = () => {
        history = history.slice(-20);
        window.sessionStorage.setItem(storageKey, JSON.stringify(history));
    };

    const typingIndicator = () => {
        const dots = document.createElement('span');

        dots.className = 'flex items-center gap-1 py-1';
        dots.setAttribute('aria-label', 'The assistant is typing');

        [0, 150, 300].forEach((delay) => {
            const dot = document.createElement('span');

            dot.className = 'chatbot-dot h-1.5 w-1.5 rounded-full bg-[#8a8680]';
            dot.style.animationDelay = `${delay}ms`;
            dots.append(dot);
        });

        return dots;
    };

    const addMessage = (role, text) => {
        const row = document.createElement('div');
        const bubble = document.createElement('div');

        row.className = role === 'user' ? 'chatbot-message flex justify-end' : 'chatbot-message flex items-end gap-2';
        bubble.className = role === 'user'
            ? 'max-w-[82%] rounded-2xl rounded-br-md bg-[#f5b400] px-4 py-2.5 leading-relaxed font-medium text-[#1a1a1a] [overflow-wrap:anywhere]'
            : 'max-w-[85%] space-y-2 rounded-2xl rounded-bl-md bg-white px-4 py-3 leading-relaxed text-[#1a1a1a] shadow-sm ring-1 ring-black/5 [overflow-wrap:anywhere]';

        if (role === 'user') {
            bubble.textContent = text;
        } else if (text === null) {
            bubble.append(typingIndicator());
        } else {
            renderChatText(bubble, text);
        }

        if (role === 'assistant') {
            row.append(avatar.content.cloneNode(true));
        }

        row.append(bubble);
        log.append(row);
        log.scrollTop = log.scrollHeight;

        return { row, bubble };
    };

    const chipButton = (label, onClick, accent = false) => {
        const button = document.createElement('button');

        button.type = 'button';
        button.textContent = label;
        button.className = accent
            ? 'rounded-full bg-[#161616] px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#2a2a2a]'
            : 'rounded-full border border-[#e4ddd0] bg-white px-3.5 py-2 text-xs font-medium text-[#1a1a1a] shadow-sm transition hover:border-[#f5b400] hover:bg-[#fffaf0]';
        button.addEventListener('click', onClick);

        return button;
    };

    const followups = () => {
        const asked = new Set(history.filter((turn) => turn.role === 'user').map((turn) => turn.content.toLowerCase()));

        return [...starterPrompts, ...followupPrompts].filter((prompt) => !asked.has(prompt.toLowerCase())).slice(0, 2);
    };

    const asActions = (prompts) => (Array.isArray(prompts) ? prompts : [])
        .map((prompt) => (typeof prompt === 'string' ? { label: prompt, action: 'ask' } : prompt))
        .filter((prompt) => prompt && typeof prompt.label === 'string' && prompt.label !== '');

    const runAction = (item) => {
        if (item.action === 'finder') {
            startFinder();

            return;
        }

        if (item.action === 'compare') {
            startCompare();

            return;
        }

        ask(item.label);
    };

    const renderChips = (prompts) => {
        if (!starters) {
            return;
        }

        const items = asActions(prompts);
        const asks = items.filter((item) => item.action === 'ask').slice(0, 2);
        const finder = items.find((item) => item.action === 'finder') ?? { label: 'Help me choose', action: 'finder' };
        const compare = items.find((item) => item.action === 'compare') ?? { label: 'Compare two packages', action: 'compare' };

        starters.replaceChildren(
            ...[...asks, finder, compare].map((item) => chipButton(item.label, () => runAction(item))),
            chipButton('Talk to the team', () => offerHandoff(), true),
        );
        starters.classList.remove('hidden');
    };

    const plainLink = (label, href) => {
        const link = document.createElement('a');

        link.href = href;
        link.textContent = label;
        link.className = 'inline-flex items-center rounded-full border border-[#e4ddd0] bg-white px-3.5 py-2 text-xs font-semibold text-[#1a1a1a] transition hover:border-[#f5b400]';

        return link;
    };

    const appendCards = (bubble, cards) => {
        if (!Array.isArray(cards) || cards.length === 0) {
            return;
        }

        const list = document.createElement('div');

        list.className = 'space-y-2 pt-1';

        cards.forEach((card) => {
            if (!card || typeof card.name !== 'string' || typeof card.url !== 'string') {
                return;
            }

            const item = document.createElement('div');
            const name = document.createElement('p');
            const price = document.createElement('p');
            const actions = document.createElement('div');

            item.className = 'rounded-2xl border border-[#e4ddd0] bg-[#fffaf0] px-3 py-3';
            name.className = 'font-semibold text-[#1a1a1a]';
            name.textContent = card.name;
            price.className = 'mt-0.5 text-xs text-[#6f6a64]';
            price.textContent = typeof card.price === 'string' ? card.price : '';
            actions.className = 'mt-2 flex flex-wrap gap-2';
            actions.append(plainLink('View', card.url));

            if (typeof card.cart_url === 'string' && card.cart_url !== '') {
                const button = chipButton('Add to cart', () => addToCart(button, card.cart_url, actions), true);

                actions.append(button);
            }

            item.append(name, price, actions);
            list.append(item);
        });

        bubble.append(list);
    };

    const addToCart = async (button, url, actions) => {
        button.disabled = true;

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({}),
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                button.disabled = false;
                button.textContent = typeof data.message === 'string' ? data.message : 'Could not add';

                return;
            }

            button.textContent = 'Added';
            actions.append(plainLink('View cart', cartUrl));
        } catch {
            button.disabled = false;
            button.textContent = 'Could not add';
        }
    };

    const appendFeedback = (bubble, question) => {
        const row = document.createElement('div');
        const label = document.createElement('p');

        row.className = 'flex flex-wrap items-center gap-2 pt-1';
        label.className = 'text-xs text-[#8a8680]';
        label.textContent = 'Was this helpful?';
        row.append(
            label,
            chipButton('Yes', () => sendFeedback(row, question, true)),
            chipButton('No', () => sendFeedback(row, question, false)),
        );
        bubble.append(row);
    };

    const sendFeedback = async (row, question, helpful) => {
        row.replaceChildren(document.createTextNode(helpful ? 'Glad that helped.' : 'Thanks, the team can teach a better answer.'));

        try {
            await fetch(feedbackUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ question, helpful }),
                keepalive: true,
            });
        } catch {
            // The thanks already replaced the buttons. A failed save can be tried on the next reply.
        }
    };

    const chatSummary = (extraQuestion = '') => {
        const questions = history.filter((turn) => turn.role === 'user').map((turn) => turn.content);

        if (extraQuestion !== '' && !questions.includes(extraQuestion)) {
            questions.push(extraQuestion);
        }

        const asked = questions.slice(-3).map((question) => `- ${question}`);

        return [
            'I was chatting with the Sunrise website assistant and would like to talk to the team.',
            asked.length > 0 ? `My questions:\n${asked.join('\n')}` : '',
            window.location.href,
        ].filter(Boolean).join('\n').slice(0, 900);
    };

    const handoffLink = (label, href, primary, external, eventType = 'handoff') => {
        const link = document.createElement('a');

        link.href = href;
        link.textContent = label;
        link.className = primary
            ? 'inline-flex items-center rounded-full bg-[#161616] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#2a2a2a]'
            : 'inline-flex items-center rounded-full border border-[#e4ddd0] bg-white px-3.5 py-2 text-xs font-semibold text-[#1a1a1a] transition hover:border-[#f5b400]';

        if (external) {
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
        }

        link.addEventListener('click', () => logEvent(eventType));

        return link;
    };

    const leadForm = () => {
        const form = document.createElement('form');
        const status = document.createElement('p');
        const submit = chipButton('Send to the team', () => {}, true);
        const nameInput = document.createElement('input');
        const emailInput = document.createElement('input');
        const consent = document.createElement('input');
        const consentLabel = document.createElement('label');
        const inputClass = 'w-full rounded-xl border border-[#e4e0da] bg-white px-3 py-2 text-sm outline-none focus:border-[#f5b400]';

        form.dataset.chatbotLeadForm = '';
        form.className = 'space-y-2 pt-2';

        nameInput.name = 'name';
        nameInput.type = 'text';
        nameInput.placeholder = 'Your name';
        nameInput.maxLength = 120;
        nameInput.required = true;
        nameInput.className = inputClass;

        emailInput.name = 'email';
        emailInput.type = 'email';
        emailInput.placeholder = 'Your email';
        emailInput.maxLength = 255;
        emailInput.required = true;
        emailInput.className = inputClass;

        consent.type = 'checkbox';
        consent.name = 'consent';
        consent.required = true;
        consentLabel.className = 'flex items-start gap-2 text-xs leading-snug text-[#6f6a64]';
        consentLabel.append(consent, document.createTextNode(' Share these details so the Sunrise team can reply to me by email.'));

        submit.type = 'submit';
        status.className = 'text-xs text-[#8a8680]';

        form.append(nameInput, emailInput, consentLabel, submit, status);

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            submit.disabled = true;
            status.textContent = 'Sending…';

            try {
                const response = await fetch(leadUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        name: nameInput.value,
                        email: emailInput.value,
                        consent: consent.checked,
                        summary: chatSummary(),
                    }),
                });

                if (!response.ok) {
                    throw new Error('Not saved');
                }

                form.replaceChildren(document.createTextNode('Thank you. The team has your details and will reply to you by email.'));
            } catch {
                submit.disabled = false;
                status.textContent = 'We could not send that just now. Please check your details, or use the support form.';
            }
        });

        return form;
    };

    const callForm = (extraQuestion = '') => {
        const form = document.createElement('form');
        const status = document.createElement('p');
        const submit = chipButton('Request the call', () => {}, true);
        const nameInput = document.createElement('input');
        const phoneInput = document.createElement('input');
        const emailInput = document.createElement('input');
        const timeInput = document.createElement('input');
        const consent = document.createElement('input');
        const consentLabel = document.createElement('label');
        const inputClass = 'w-full rounded-xl border border-[#e4e0da] bg-white px-3 py-2 text-sm outline-none focus:border-[#f5b400]';

        form.dataset.chatbotCallForm = '';
        form.className = 'space-y-2 pt-2';

        nameInput.name = 'name';
        nameInput.type = 'text';
        nameInput.placeholder = 'Your name';
        nameInput.maxLength = 120;
        nameInput.required = true;
        nameInput.className = inputClass;

        phoneInput.name = 'phone';
        phoneInput.type = 'tel';
        phoneInput.placeholder = 'Phone number';
        phoneInput.maxLength = 20;
        phoneInput.required = true;
        phoneInput.className = inputClass;

        emailInput.name = 'email';
        emailInput.type = 'email';
        emailInput.placeholder = 'Your email';
        emailInput.maxLength = 255;
        emailInput.required = true;
        emailInput.className = inputClass;

        timeInput.name = 'preferred_time';
        timeInput.type = 'text';
        timeInput.placeholder = 'When should we call? e.g. Tomorrow after 4pm';
        timeInput.maxLength = 80;
        timeInput.required = true;
        timeInput.className = inputClass;

        consent.type = 'checkbox';
        consent.name = 'consent';
        consent.required = true;
        consentLabel.className = 'flex items-start gap-2 text-xs leading-snug text-[#6f6a64]';
        consentLabel.append(consent, document.createTextNode(' Share these details so the Sunrise team can call me.'));

        submit.type = 'submit';
        status.className = 'text-xs text-[#8a8680]';
        form.append(nameInput, phoneInput, emailInput, timeInput, consentLabel, submit, status);

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            submit.disabled = true;
            status.textContent = 'Sending…';

            try {
                const response = await fetch(callUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({
                        name: nameInput.value,
                        phone: phoneInput.value,
                        email: emailInput.value,
                        preferred_time: timeInput.value,
                        consent: consent.checked,
                        summary: chatSummary(extraQuestion),
                    }),
                });

                if (!response.ok) {
                    throw new Error('Not saved');
                }

                form.replaceChildren(document.createTextNode('Thank you. The team has your number and will call at the time you asked for.'));
            } catch {
                submit.disabled = false;
                status.textContent = 'We could not send that just now. Please check your details, or use the support form.';
            }
        });

        return form;
    };

    const appendHandoffLinks = (bubble, extraQuestion = '') => {
        const actions = document.createElement('div');
        const summary = chatSummary(extraQuestion);

        actions.className = 'flex flex-wrap gap-2 pt-1';

        if (whatsappUrl) {
            actions.append(handoffLink('Chat on WhatsApp', `${whatsappUrl}?text=${encodeURIComponent(`Hi Sunrise, ${summary}`)}`, true, true));
        }

        actions.append(handoffLink('Write to the team', `${supportUrl}?message=${encodeURIComponent(summary)}`, !whatsappUrl, false));

        if (quoteUrl) {
            actions.append(handoffLink('Request a quote', `${quoteUrl}?message=${encodeURIComponent(summary)}`, false, false, 'quote'));
        }

        const detailsButton = chipButton('Leave my details', () => {
            if (!bubble.querySelector('[data-chatbot-lead-form]')) {
                bubble.append(leadForm());
            }

            detailsButton.remove();
        });

        const callButton = chipButton('Book a call', () => {
            if (!bubble.querySelector('[data-chatbot-call-form]')) {
                bubble.append(callForm(extraQuestion));
            }

            callButton.remove();
        });

        actions.append(detailsButton, callButton);
        bubble.append(actions);
        log.scrollTop = log.scrollHeight;
    };

    const offerHandoff = () => {
        if (send.disabled) {
            return;
        }

        starters?.classList.add('hidden');

        const { bubble } = addMessage('assistant', 'Of course, our team will be glad to help. Choose whichever is easiest. I have added a short summary of our chat, so you will not need to repeat yourself.');

        appendHandoffLinks(bubble);
        renderChips(followups());
    };

    const startConversation = () => {
        log.replaceChildren();
        addMessage('assistant', greetingText);
        history.forEach((turn) => addMessage(turn.role, turn.content));
        renderChips(history.length > 0 ? followups() : starterPrompts);
    };

    const streamSafeText = (text) => {
        let safe = text;
        const openLink = safe.lastIndexOf('[');

        if (openLink !== -1 && !/\]\([^)\s]*\)/.test(safe.slice(openLink))) {
            safe = safe.slice(0, openLink);
        }

        if (((safe.match(/\*\*/g) ?? []).length % 2) === 1) {
            safe = safe.slice(0, safe.lastIndexOf('**'));
        }

        return safe;
    };

    const setOpen = (open) => {
        panel.classList.toggle('hidden', !open);
        openButton.setAttribute('aria-expanded', open ? 'true' : 'false');

        if (open) {
            dialog.classList.remove('chatbot-enter');
            void dialog.offsetWidth;
            dialog.classList.add('chatbot-enter');
            log.scrollTop = log.scrollHeight;
            input.focus();
        }
    };

    let guideCatalog = null;
    let compareLeft = null;
    let replyExtras = { cards: [], followups: [], limited: false };

    const loadGuide = async () => {
        if (guideCatalog) {
            return guideCatalog;
        }

        const response = await fetch(guideUrl, { headers: { Accept: 'application/json' } });

        if (!response.ok) {
            throw new Error('Guide unavailable');
        }

        guideCatalog = await response.json();

        return guideCatalog;
    };

    const showAssistantResult = (userText, data) => {
        addMessage('user', userText);
        history.push({ role: 'user', content: userText });

        const reply = typeof data.reply === 'string' ? data.reply : '';
        const { bubble } = addMessage('assistant', reply || failureText);

        if (reply !== '') {
            appendCards(bubble, data.cards);
            appendFeedback(bubble, userText);
            history.push({ role: 'assistant', content: reply });
        }

        renderChips(data.followups || followups());
        save();
        log.scrollTop = log.scrollHeight;
    };

    const postGuide = async (url, payload, userText) => {
        if (send.disabled) {
            return;
        }

        starters?.classList.add('hidden');
        send.disabled = true;

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ ...payload, conversation: conversationId }),
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok || typeof data.reply !== 'string') {
                throw new Error('Not answered');
            }

            showAssistantResult(userText, data);
        } catch {
            const { bubble } = addMessage('assistant', failureText);

            appendHandoffLinks(bubble);
            renderChips(followups());
        }

        send.disabled = false;
        input.focus();
    };

    const budgets = [
        { id: 'under-10', label: 'Under ₹10,000' },
        { id: '10-25', label: '₹10,000–₹25,000' },
        { id: '25-50', label: '₹25,000–₹50,000' },
        { id: 'over-50', label: 'Above ₹50,000' },
    ];

    const renderChoiceChips = (choices) => {
        if (!starters) {
            return;
        }

        starters.replaceChildren(...choices.map((choice) => chipButton(choice.label, choice.onClick)));
        starters.classList.remove('hidden');
    };

    const startFinder = async () => {
        if (send.disabled) {
            return;
        }

        starters?.classList.add('hidden');

        try {
            const data = await loadGuide();
            const goals = [{ slug: '', name: 'Anything' }, ...(Array.isArray(data.goals) ? data.goals : [])];

            addMessage('assistant', 'I can narrow this down. What kind of work do you need?');
            renderChoiceChips(goals.map((goal) => ({
                label: goal.name,
                onClick: () => askBilling(goal),
            })));
        } catch {
            addMessage('assistant', failureText);
            renderChips(followups());
        }
    };

    const askBilling = (goal) => {
        addMessage('assistant', 'Do you want a one-time project or a monthly package?');
        renderChoiceChips([
            { label: 'One-time', onClick: () => askBudget(goal, { id: 'one-time', label: 'one-time' }) },
            { label: 'Monthly', onClick: () => askBudget(goal, { id: 'monthly', label: 'monthly' }) },
        ].map((choice) => ({
            label: choice.label,
            onClick: choice.onClick,
        })));
    };

    const askBudget = (goal, billing) => {
        addMessage('assistant', 'What budget should I stay inside?');
        renderChoiceChips(budgets.map((budget) => ({
            label: budget.label,
            onClick: () => {
                const where = goal.slug ? ` in ${goal.name}` : '';
                const userText = `I'm looking for a ${billing.label} package${where}, budget ${budget.label}.`;

                starters?.classList.add('hidden');
                postGuide(recommendUrl, {
                    category: goal.slug || null,
                    billing: billing.id,
                    budget: budget.id,
                }, userText);
            },
        })));
    };

    const startCompare = async () => {
        if (send.disabled) {
            return;
        }

        compareLeft = null;
        starters?.classList.add('hidden');

        try {
            const data = await loadGuide();
            const options = Array.isArray(data.options) ? data.options : [];

            if (options.length < 2) {
                addMessage('assistant', 'There are not two packages to compare just now. Ask me about pricing, or talk to the team.');
                renderChips(followups());

                return;
            }

            addMessage('assistant', 'Pick the first package.');
            renderChoiceChips(options.map((option) => ({
                label: `${option.name} · ${option.price}`,
                onClick: () => chooseCompare(option, options),
            })));
        } catch {
            addMessage('assistant', failureText);
            renderChips(followups());
        }
    };

    const chooseCompare = (option, options) => {
        if (compareLeft === null) {
            compareLeft = option;
            addMessage('assistant', `Comparing ${option.name}. Pick the second package.`);
            renderChoiceChips(options
                .filter((item) => item.kind !== option.kind || item.slug !== option.slug)
                .map((item) => ({
                    label: `${item.name} · ${item.price}`,
                    onClick: () => chooseCompare(item, options),
                })));

            return;
        }

        const left = compareLeft;

        compareLeft = null;
        starters?.classList.add('hidden');
        postGuide(compareUrl, {
            left: `${left.kind}:${left.slug}`,
            right: `${option.kind}:${option.slug}`,
        }, `Compare ${left.name} with ${option.name}`);
    };

    const ask = async (message) => {
        if (send.disabled) {
            return;
        }

        const previous = history.slice(-10);
        let status = 0;
        let reply = '';

        replyExtras = { cards: [], followups: [], limited: false };
        starters?.classList.add('hidden');
        addMessage('user', message);
        history.push({ role: 'user', content: message });
        const pending = addMessage('assistant', null);
        send.disabled = true;

        const readLine = (line) => {
            let data;

            try {
                data = JSON.parse(line);
            } catch {
                return;
            }

            if (data.limit === true && typeof data.reply === 'string') {
                reply = data.reply;
                replyExtras.limited = true;
                renderChatText(pending.bubble, reply);

                return;
            }

            if (data.done === true) {
                replyExtras.cards = Array.isArray(data.cards) ? data.cards : [];
                replyExtras.followups = Array.isArray(data.followups) ? data.followups : [];
            }

            if (typeof data.delta === 'string') {
                reply += data.delta;
                renderChatText(pending.bubble, streamSafeText(reply.trim()));
                log.scrollTop = Math.max(0, pending.row.offsetTop - 16);
            }
        };

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json, application/x-ndjson',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify({ message, history: previous, context, conversation: conversationId }),
            });
            status = response.status;

            if (response.ok && response.body) {
                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';

                for (;;) {
                    const { done, value } = await reader.read();

                    if (done) {
                        break;
                    }

                    buffer += decoder.decode(value, { stream: true });
                    const lines = buffer.split('\n');
                    buffer = lines.pop() ?? '';
                    lines.forEach(readLine);
                }

                readLine(buffer + decoder.decode());
            }
        } catch {
            // A broken connection keeps whatever has been received so far.
        }

        reply = reply.trim();

        if (reply === '') {
            renderChatText(pending.bubble, status === 429 ? busyText : failureText);

            if (status !== 429) {
                appendHandoffLinks(pending.bubble, message);
            }

            history.pop();
        } else {
            renderChatText(pending.bubble, reply);
            history.push({ role: 'assistant', content: reply });

            if (!replyExtras.limited) {
                appendCards(pending.bubble, replyExtras.cards);
                appendFeedback(pending.bubble, message);
            }
        }

        log.scrollTop = Math.max(0, pending.row.offsetTop - 16);
        renderChips(replyExtras.followups.length > 0 ? replyExtras.followups : followups());
        save();
        send.disabled = false;
        input.focus();
    };

    openButton.addEventListener('click', () => setOpen(panel.classList.contains('hidden')));
    closeButton.addEventListener('click', () => {
        setOpen(false);
        openButton.focus();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
            setOpen(false);
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();

        const message = input.value.trim();

        if (message === '' || send.disabled) {
            return;
        }

        input.value = '';
        ask(message);
    });

    resetButton.addEventListener('click', () => {
        if (send.disabled) {
            return;
        }

        history = [];
        save();
        startNewConversation();
        startConversation();
        input.focus();
    });

    startConversation();

    if (nudgeText !== '' && history.length === 0) {
        const nudgeKey = 'sunrise-chatbot-nudge';
        let seen = '';

        try {
            seen = window.sessionStorage.getItem(nudgeKey) || '';
        } catch {
            seen = nudgeText;
        }

        if (seen !== nudgeText) {
            window.setTimeout(() => {
                if (history.length > 0 || !panel.classList.contains('hidden')) {
                    return;
                }

                try {
                    window.sessionStorage.setItem(nudgeKey, nudgeText);
                } catch {}

                setOpen(true);
                addMessage('assistant', nudgeText);
                renderChips(['Yes, what is included?']);
            }, 8000);
        }
    }
});
